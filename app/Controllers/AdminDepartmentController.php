<?php

namespace App\Controllers;

use App\Libraries\Org;
use App\Models\DepartmentModel;
use App\Models\DepartmentRoleModel;
use App\Models\GuardrailModel;
use App\Models\KnowledgeArticleModel;
use App\Models\UserModel;

class AdminDepartmentController extends BaseController
{
    protected DepartmentModel $departments;
    protected DepartmentRoleModel $roles;

    public function __construct()
    {
        $this->departments = new DepartmentModel();
        $this->roles       = new DepartmentRoleModel();
    }

    public function index()
    {
        $me          = current_user();
        $departments = Org::manageableDepartments($me);
        $users       = new UserModel();
        $articles    = (new KnowledgeArticleModel())->countsByDepartment();
        $rules       = (new GuardrailModel())->countsByDepartment();

        foreach ($departments as &$department) {
            $department['staff_count']     = $this->departments->staffCount((string) $department['name']);
            $department['leads']           = $users->leadCandidates((string) $department['name']);
            $department['assignees']       = $this->assignees($department);
            $department['article_count']   = $articles[(int) $department['id']] ?? 0;
            $department['guardrail_count'] = $rules[(int) $department['id']] ?? 0;
        }
        unset($department);

        return view('admin/departments/index', [
            'departments'      => $departments,
            'supervisors'      => $users->supervisors(),
            'canCreate'        => Org::isSuperadmin($me),
            'isSuper'          => Org::isSuperadmin($me),
            'globalArticles'   => $articles['all'] ?? 0,
            'globalGuardrails' => $rules['all'] ?? 0,
        ]);
    }

    public function bulk()
    {
        $me      = current_user();
        $isSuper = Org::isSuperadmin($me);
        $rows    = (array) $this->request->getPost('dept');
        $saved   = 0;
        $noPerson = [];

        foreach ($rows as $id => $fields) {
            $id = (int) $id;

            if (! is_array($fields) || ! Org::canManageDepartment($me, $id)) {
                continue;
            }

            $name = trim((string) ($fields['name'] ?? ''));

            if ($name === '' || mb_strlen($name) > 80) {
                continue;
            }

            $current = $this->departments->find($id);

            if ($current === null) {
                continue;
            }

            $clash = $this->departments->findByName($name);

            if ($clash !== null && (int) $clash['id'] !== $id) {
                return redirect()->back()->with('error', 'A department called "' . $name . '" already exists.');
            }

            $data = [
                'name'           => $name,
                'is_active'      => (int) ($fields['is_active'] ?? 1) === 1 ? 1 : 0,
                'allow_cloud_ai' => (int) ($fields['allow_cloud_ai'] ?? 1) === 1 ? 1 : 0,
                'team_leader_id' => $this->leaderFor((int) ($fields['team_leader_id'] ?? 0), $current),
            ];

            if ($isSuper) {
                $data['supervisor_id'] = (int) ($fields['supervisor_id'] ?? 0) ?: null;
            }

            if (array_key_exists('handles', $fields)) {
                $data['handles'] = $this->handles($fields['handles']);
            }

            if (array_key_exists('assignment_mode', $fields)) {
                $mode     = (string) $fields['assignment_mode'];
                $personId = (int) ($fields['default_assignee_id'] ?? 0);
                $allowed  = array_map('intval', array_column($this->assignees($current), 'id'));

                $data['assignment_mode']     = in_array($mode, DepartmentModel::ASSIGNMENT_MODES, true) ? $mode : 'none';
                $data['default_assignee_id'] = in_array($personId, $allowed, true) ? $personId : null;

                if ($data['assignment_mode'] === 'default_person' && $data['default_assignee_id'] === null) {
                    $data['assignment_mode'] = 'none';
                    $noPerson[]              = $name;
                }
            }

            $this->departments->update($id, $data);

            if ($data['team_leader_id'] !== null) {
                db_connect()->table('users')
                    ->where('id', $data['team_leader_id'])
                    ->where('role', UserModel::ROLE_AGENT)
                    ->update(['role' => UserModel::ROLE_TEAM_LEADER]);
            }

            $previous = (string) $current['name'];

            if ($previous !== $name) {
                $this->renameEverywhere($previous, $name);
            }

            $saved++;
        }

        foreach ((array) $this->request->getPost('role') as $roleId => $input) {
            $input    = is_array($input) ? $input : ['name' => $input];
            $role     = $this->roles->find((int) $roleId);
            $roleName = trim((string) ($input['name'] ?? ''));

            if ($role === null || $roleName === '' || mb_strlen($roleName) > 80) {
                continue;
            }

            if (! Org::canManageDepartment($me, (int) $role['department_id'])) {
                continue;
            }

            $update = [];

            if (! $this->roles->exists((int) $role['department_id'], $roleName, (int) $roleId)) {
                $update['name'] = $roleName;
            }

            if (array_key_exists('handles', $input)) {
                $update['handles'] = $this->handles($input['handles']);
            }

            if ($update !== []) {
                $this->roles->update((int) $roleId, $update);
            }
        }

        foreach ((array) $this->request->getPost('newrole') as $deptId => $input) {
            $input    = is_array($input) ? $input : ['name' => $input];
            $deptId   = (int) $deptId;
            $roleName = trim((string) ($input['name'] ?? ''));

            if ($roleName === '' || mb_strlen($roleName) > 80) {
                continue;
            }

            if (! Org::canManageDepartment($me, $deptId) || $this->roles->exists($deptId, $roleName)) {
                continue;
            }

            $this->roles->insert([
                'department_id' => $deptId,
                'name'          => $roleName,
                'handles'       => $this->handles($input['handles'] ?? ''),
            ]);
        }

        $redirect = redirect()->to('/admin/departments')
            ->with('success', $saved === 0 ? 'Nothing to save.' : $saved . ($saved === 1 ? ' department' : ' departments') . ' saved.');

        if ($noPerson !== []) {
            $redirect = $redirect->with('error', 'No default person picked, so auto-assign is off for: ' . implode(', ', $noPerson) . '.');
        }

        return $redirect;
    }

    // active staff of the department plus its leads, who can take tickets by default
    private function assignees(array $department): array
    {
        $leads = array_filter([(int) ($department['team_leader_id'] ?? 0), (int) ($department['supervisor_id'] ?? 0)]);

        return array_values(array_filter(
            (new UserModel())->whereIn('role', [UserModel::ROLE_AGENT, UserModel::ROLE_TEAM_LEADER, UserModel::ROLE_SUPERVISOR])
                ->where('is_active', 1)->orderBy('name', 'ASC')->findAll(),
            static fn ($u) => strcasecmp(trim((string) $u['department']), (string) $department['name']) === 0
                || in_array((int) $u['id'], $leads, true)
        ));
    }

    private function handles($raw): ?string
    {
        $value = trim(preg_replace('/\s+/u', ' ', (string) $raw) ?? '');

        return $value === '' ? null : mb_substr($value, 0, DepartmentModel::HANDLES_MAX);
    }

    private function leaderFor(int $leaderId, array $department): ?int
    {
        if ($leaderId <= 0) {
            return null;
        }

        foreach ((new UserModel())->leadCandidates((string) $department['name']) as $candidate) {
            if ((int) $candidate['id'] === $leaderId) {
                return $leaderId;
            }
        }

        $current = (int) ($department['team_leader_id'] ?? 0);

        return $current > 0 ? $current : null;
    }

    private function guard(int $id): void
    {
        if (! Org::canManageDepartment(current_user(), $id)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    private function superOnly(): void
    {
        if (! Org::isSuperadmin(current_user())) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
    }

    public function store()
    {
        $this->superOnly();

        $name = trim((string) $this->request->getPost('name'));

        if ($name === '' || mb_strlen($name) > 80) {
            return redirect()->back()->with('error', 'Enter a department name of 1 to 80 characters.');
        }

        if ($this->departments->findByName($name) !== null) {
            return redirect()->back()->with('error', 'A department called "' . $name . '" already exists.');
        }

        $this->departments->insert([
            'name'       => $name,
            'is_active'  => 1,
            'sort_order' => count($this->departments->allOrdered()),
        ]);

        return redirect()->to('/admin/departments')->with('success', 'Department "' . $name . '" added.');
    }

    public function update(int $id)
    {
        $this->guard($id);

        $department = $this->departments->find($id);

        if ($department === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $name = trim((string) $this->request->getPost('name'));

        if ($name === '' || mb_strlen($name) > 80) {
            return redirect()->back()->with('error', 'Enter a department name of 1 to 80 characters.');
        }

        $clash = $this->departments->findByName($name);

        if ($clash !== null && (int) $clash['id'] !== $id) {
            return redirect()->back()->with('error', 'A department called "' . $name . '" already exists.');
        }

        $previous = (string) $department['name'];

        $this->departments->update($id, [
            'name'      => $name,
            'is_active' => $this->request->getPost('is_active') !== null ? 1 : 0,
        ]);

        if (Org::isSuperadmin(current_user())) {
            $supervisorId = (int) $this->request->getPost('supervisor_id');
            $this->departments->update($id, ['supervisor_id' => $supervisorId > 0 ? $supervisorId : null]);
        }

        $leaderId = $this->leaderFor((int) $this->request->getPost('team_leader_id'), $department);
        $this->departments->update($id, ['team_leader_id' => $leaderId]);

        if ($leaderId !== null) {
            db_connect()->table('users')
                ->where('id', $leaderId)
                ->where('role', UserModel::ROLE_AGENT)
                ->update(['role' => UserModel::ROLE_TEAM_LEADER]);
        }

        if ($previous !== $name) {
            $this->renameEverywhere($previous, $name);
        }

        return redirect()->to('/admin/departments')->with('success', 'Department updated.');
    }

    private function renameEverywhere(string $previous, string $name): void
    {
        $db = db_connect();

        $db->table('users')->where('department', $previous)->update(['department' => $name]);

        if ($db->tableExists('services')) {
            $db->table('services')->where('department', $previous)->update(['department' => $name]);
        }

        $longer = array_values(array_filter(
            array_column($this->departments->allOrdered(), 'name'),
            static fn ($d) => mb_strlen((string) $d) > mb_strlen($previous)
                && strcasecmp((string) $d, $name) !== 0
                && stripos((string) $d, $previous) === 0
        ));

        foreach (['responsible_department', 'submitting_department'] as $column) {
            $values = array_column($db->table('tickets')->select($column . ' AS v')->distinct()
                ->groupStart()
                    ->where($column, $previous)
                    ->orLike($column, $previous . ' ', 'after')
                    ->orLike($column, $previous . '-', 'after')
                    ->orLike($column, $previous . '/', 'after')
                ->groupEnd()
                ->get()->getResultArray(), 'v');

            foreach ($values as $value) {
                foreach ($longer as $other) {
                    if (stripos((string) $value, (string) $other) === 0) {
                        continue 2;
                    }
                }

                $db->table('tickets')->where($column, $value)->update([$column => $name]);
            }
        }
    }

    private function ticketsOwnedBy(string $name): int
    {
        $named = static fn ($builder, string $column) => $builder
            ->groupStart()
                ->where($column, $name)
                ->orLike($column, $name . ' ', 'after')
                ->orLike($column, $name . '-', 'after')
                ->orLike($column, $name . '/', 'after')
            ->groupEnd();

        $builder = db_connect()->table('tickets')->groupStart();
        $named($builder, 'responsible_department');
        $builder->orGroupStart()->where('responsible_department IS NULL', null, false);
        $named($builder, 'submitting_department');

        return $builder->groupEnd()->groupEnd()->countAllResults();
    }

    public function delete(int $id)
    {
        $this->superOnly();

        $department = $this->departments->find($id);

        if ($department === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $name = (string) $department['name'];

        if ($this->departments->staffCount($name) > 0) {
            return redirect()->back()->with(
                'error',
                'Move the staff out of "' . $name . '" before deleting it, or deactivate it instead.'
            );
        }

        $tickets = $this->ticketsOwnedBy($name);

        if ($tickets > 0) {
            return redirect()->back()->with(
                'error',
                $tickets . ' ticket' . ($tickets === 1 ? '' : 's') . ' still belong to "' . $name
                    . '". Deactivate the department instead to keep them, or move them to another team first.'
            );
        }

        (new \App\Libraries\KnowledgeFiles())->removeForDepartment($id);
        (new KnowledgeArticleModel())->where('department_id', $id)->delete();
        (new GuardrailModel())->where('department_id', $id)->delete();

        $roleIds = array_column($this->roles->forDepartment($id), 'id');

        if ($roleIds !== []) {
            db_connect()->table('users')->whereIn('department_role_id', $roleIds)->update(['department_role_id' => null]);
            $this->roles->whereIn('id', $roleIds)->delete();
        }

        $this->departments->delete($id);

        return redirect()->to('/admin/departments')->with('success', 'Department "' . $name . '" deleted.');
    }

    public function storeRole(int $departmentId)
    {
        $this->guard($departmentId);

        if ($this->departments->find($departmentId) === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $name = trim((string) $this->request->getPost('name'));

        if ($name === '' || mb_strlen($name) > 80) {
            return redirect()->back()->with('error', 'Enter a role name of 1 to 80 characters.');
        }

        if ($this->roles->exists($departmentId, $name)) {
            return redirect()->back()->with('error', 'That department already has a "' . $name . '" role.');
        }

        $this->roles->insert(['department_id' => $departmentId, 'name' => $name]);

        return redirect()->to('/admin/departments')->with('success', 'Role "' . $name . '" added.');
    }

    public function updateRole(int $id)
    {
        $role = $this->roles->find($id);

        if ($role !== null) {
            $this->guard((int) $role['department_id']);
        }

        if ($role === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $name = trim((string) $this->request->getPost('name'));

        if ($name === '' || mb_strlen($name) > 80) {
            return redirect()->back()->with('error', 'Enter a role name of 1 to 80 characters.');
        }

        if ($this->roles->exists((int) $role['department_id'], $name, $id)) {
            return redirect()->back()->with('error', 'That department already has a "' . $name . '" role.');
        }

        $this->roles->update($id, ['name' => $name]);

        if ($name !== (string) $role['name']) {
            $this->renameRoleEverywhere((int) $role['department_id'], (string) $role['name'], $name);
        }

        return redirect()->to('/admin/departments')->with('success', 'Role updated.');
    }

    private function renameRoleEverywhere(int $departmentId, string $previous, string $name): void
    {
        $department = $this->departments->find($departmentId);

        if ($department === null) {
            return;
        }

        $db   = db_connect();
        $dept = (string) $department['name'];

        foreach (['submitting' => 'submitting_department', 'responsible' => 'responsible_department'] as $prefix => $column) {
            $db->table('tickets')->where($column, $dept)->where($prefix . '_role', $previous)->update([$prefix . '_role' => $name]);
        }

        if ($db->tableExists('services')) {
            $db->table('services')->where('department', $dept)->where('role', $previous)->update(['role' => $name]);
        }
    }

    public function deleteRole(int $id)
    {
        $role = $this->roles->find($id);

        if ($role !== null) {
            $this->guard((int) $role['department_id']);
        }

        if ($role === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        db_connect()->table('users')->where('department_role_id', $id)->update(['department_role_id' => null]);
        $this->roles->delete($id);

        return redirect()->to('/admin/departments')->with('success', 'Role "' . $role['name'] . '" deleted.');
    }
}
