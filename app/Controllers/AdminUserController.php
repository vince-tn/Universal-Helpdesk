<?php

namespace App\Controllers;

use App\Libraries\PasswordPolicy;
use App\Models\UserModel;

class AdminUserController extends BaseController
{
    protected UserModel $userModel;

    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    public function index()
    {
        $leads = db_connect()->table('departments')
            ->select('team_leader_id, name')
            ->where('team_leader_id IS NOT NULL')
            ->get()->getResultArray();

        $leadsOf = [];
        foreach ($leads as $l) {
            $leadsOf[(int) $l['team_leader_id']] = $l['name'];
        }

        return view('admin/users/index', [
            'users'     => $this->userModel->orderBy('role', 'ASC')->orderBy('name', 'ASC')->findAll(),
            'leadsOf'   => $leadsOf,
            'leaderIds' => array_keys($leadsOf),
        ]);
    }

    public function create()
    {
        return view('admin/users/create');
    }

    public function store()
    {
        $name       = trim((string) $this->request->getPost('name'));
        $email      = trim((string) $this->request->getPost('email'));
        $password   = (string) $this->request->getPost('password');
        $role       = (string) $this->request->getPost('role');
        $managed    = $this->pickedDepartments();
        $department = $role === UserModel::ROLE_SUPERVISOR ? ($managed[0] ?? null) : ($this->request->getPost('department') ?: null);

        $allowedRoles = UserModel::ROLES;

        if ($name === '' || $email === '' || ! in_array($role, $allowedRoles, true)) {
            return redirect()->back()->withInput()->with('error', 'Please fill in all fields correctly.');
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 190 || mb_strlen($name) > 150) {
            return redirect()->back()->withInput()->with('error', 'Enter a real email address and a name under 150 characters.');
        }

        $pwError = PasswordPolicy::check($password, $password, $email);

        if ($pwError !== null) {
            return redirect()->back()->withInput()->with('error', $pwError);
        }

        if (in_array($role, [UserModel::ROLE_AGENT, UserModel::ROLE_TEAM_LEADER, UserModel::ROLE_SUPERVISOR], true) && ! in_array($department, departments(), true)) {
            return redirect()->back()->withInput()->with('error', $role === UserModel::ROLE_SUPERVISOR ? 'Please pick at least one department.' : 'Please choose a department for this role.');
        }

        if ($this->userModel->findByEmail($email) !== null) {
            return redirect()->back()->withInput()->with('error', 'An account with that email already exists.');
        }

        $scoped = in_array($role, [UserModel::ROLE_AGENT, UserModel::ROLE_TEAM_LEADER, UserModel::ROLE_SUPERVISOR], true);

        $this->userModel->insert([
            'name'               => $name,
            'email'              => strtolower($email),
            'company'            => $this->pickedCompany(),
            'password_hash'      => password_hash($password, PASSWORD_DEFAULT),
            'role'               => $role,
            'department'         => $scoped ? $department : null,
            'can_edit_knowledge' => $this->knowledgeFlag($role),
            'is_active'          => 1,
            'must_change_password' => 1,
        ]);

        if ($role === UserModel::ROLE_SUPERVISOR) {
            $this->syncManaged((int) $this->userModel->getInsertID(), $managed);
        }

        return redirect()->to('/admin/users')->with('success', "Account for {$name} created.");
    }

    public function edit(int $id)
    {
        $user = $this->userModel->find($id);

        if ($user === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $roles = db_connect()->table('department_roles r')
            ->select('r.id, r.name, d.name AS dept')
            ->join('departments d', 'd.id = r.department_id')
            ->orderBy('r.name', 'ASC')->get()->getResultArray();

        $byDept = [];
        foreach ($roles as $r) {
            $byDept[$r['dept']][] = ['id' => (int) $r['id'], 'name' => $r['name']];
        }

        $managed = array_column(db_connect()->table('departments')->select('name')->where('supervisor_id', $id)->get()->getResultArray(), 'name');

        if ((string) ($user['department'] ?? '') !== '' && ! in_array($user['department'], $managed, true)) {
            array_unshift($managed, $user['department']);
        }

        return view('admin/users/edit', [
            'managed'     => old('departments') ?? $managed,
            'editUser'    => $user,
            'deptRoles'   => $byDept,
            'mfaEnabled'  => (new \App\Libraries\Mfa())->isEnabled($user),
            'mfaRequired' => \App\Libraries\Mfa::requiredFor((string) $user['role'], (string) ($user['email'] ?? '')),
        ]);
    }

    public function update(int $id)
    {
        $user = $this->userModel->find($id);

        if ($user === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $name       = trim((string) $this->request->getPost('name'));
        $role       = (string) $this->request->getPost('role');
        $managed    = $this->pickedDepartments();
        $department = $role === UserModel::ROLE_SUPERVISOR ? ($managed[0] ?? null) : ($this->request->getPost('department') ?: null);
        $isActive   = $this->request->getPost('is_active') ? 1 : 0;
        $password   = (string) $this->request->getPost('password');
        $endsOn     = trim((string) $this->request->getPost('expires_on'));
        $expiresAt  = null;

        if ($endsOn !== '') {
            $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $endsOn);

            if ($day === false) {
                return redirect()->back()->withInput()->with('error', 'Please pick a valid end date.');
            }
            $expiresAt = $day->setTime(23, 59, 59)->format('Y-m-d H:i:s');

            if ($isActive === 1 && strtotime($expiresAt) <= time()) {
                return redirect()->back()->withInput()->with('error', 'That end date has already passed. Clear it or pick a later one.');
            }
        }

        $allowedRoles = UserModel::ROLES;

        if ($name === '' || mb_strlen($name) > 150 || ! in_array($role, $allowedRoles, true)) {
            return redirect()->back()->withInput()->with('error', 'Please fill in all fields correctly.');
        }

        if (in_array($role, [UserModel::ROLE_AGENT, UserModel::ROLE_TEAM_LEADER, UserModel::ROLE_SUPERVISOR], true) && ! in_array($department, departments(), true)) {
            return redirect()->back()->withInput()->with('error', $role === UserModel::ROLE_SUPERVISOR ? 'Please pick at least one department.' : 'Please choose a department for this person.');
        }

        $losesSuperadmin = $user['role'] === UserModel::ROLE_SUPERADMIN
            && (int) $user['is_active'] === 1
            && ($role !== UserModel::ROLE_SUPERADMIN || $isActive === 0);

        if ($losesSuperadmin && (int) current_user()['id'] === $id) {
            return redirect()->back()->withInput()->with('error', 'You cannot remove your own super admin access or deactivate yourself. Ask another super admin.');
        }

        if ($losesSuperadmin
            && $this->userModel->where('role', UserModel::ROLE_SUPERADMIN)->where('is_active', 1)->countAllResults() <= 1) {
            return redirect()->back()->withInput()->with('error', 'That is the last active super admin. Promote somebody else first.');
        }

        $data = [
            'name'               => $name,
            'role'               => $role,
            'department'         => in_array($role, [UserModel::ROLE_AGENT, UserModel::ROLE_TEAM_LEADER, UserModel::ROLE_SUPERVISOR], true) ? $department : null,
            'company'            => $this->pickedCompany(),
            'can_edit_knowledge' => $this->knowledgeFlag($role),
            'is_active'          => $isActive,
            'expires_at'         => $expiresAt,
        ];

        $self = (int) current_user()['id'] === $id;

        if ($password !== '') {
            $error = PasswordPolicy::check($password, $password, (string) $user['email']);

            if ($error !== null) {
                return redirect()->back()->withInput()->with('error', $error);
            }
            $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);

            // someone else's password set by an admin is temporary
            if (! $self) {
                $data['must_change_password'] = 1;
            }
        }

        $data['department_role_id'] = in_array($role, [UserModel::ROLE_AGENT, UserModel::ROLE_TEAM_LEADER], true)
            ? $this->departmentRoleIn((int) $this->request->getPost('department_role_id'), (string) $department)
            : null;

        $this->userModel->update($id, $data);
        $this->syncManaged($id, $role === UserModel::ROLE_SUPERVISOR ? $managed : []);

        if ($password !== '') {
            \App\Libraries\Activity::audit('password_set', $self ? 'set own password' : 'set a temporary password for ' . $user['email']);
        }

        return redirect()->to('/admin/users')->with('success', "Account for {$name} updated." . ($password !== '' && ! $self ? ' They must choose a new password at their next sign in.' : ''));
    }

    private function pickedDepartments(): array
    {
        $valid = departments();

        return array_values(array_unique(array_filter(
            array_map(static fn ($d) => trim((string) $d), (array) $this->request->getPost('departments')),
            static fn ($d) => in_array($d, $valid, true)
        )));
    }

    private function syncManaged(int $userId, array $names): void
    {
        if ($userId <= 0) {
            return;
        }

        $table = db_connect()->table('departments');
        $clear = $table->where('supervisor_id', $userId);

        if ($names !== []) {
            $clear->whereNotIn('name', $names);
        }
        $clear->update(['supervisor_id' => null]);

        if ($names !== []) {
            db_connect()->table('departments')->whereIn('name', $names)->update(['supervisor_id' => $userId]);
        }
    }

    private function pickedCompany(): ?string
    {
        $company = trim((string) $this->request->getPost('company'));

        return in_array($company, companies(), true) ? $company : null;
    }

    private function knowledgeFlag(string $role): int
    {
        return $role === UserModel::ROLE_AGENT && $this->request->getPost('can_edit_knowledge') !== null ? 1 : 0;
    }

    private function departmentRoleIn(int $roleId, string $department): ?int
    {
        if ($roleId <= 0 || $department === '') {
            return null;
        }

        $match = db_connect()->table('department_roles r')
            ->select('r.id')
            ->join('departments d', 'd.id = r.department_id')
            ->where('r.id', $roleId)
            ->where('d.name', $department)
            ->get()
            ->getRowArray();

        return $match === null ? null : $roleId;
    }

    public function delete(int $id)
    {
        $user = $this->userModel->find($id);

        if ($user === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $me = current_user();

        if ((int) $me['id'] === $id) {
            return redirect()->to('/admin/users')->with('error', 'You cannot delete your own account.');
        }

        if ($user['role'] === UserModel::ROLE_SUPERADMIN
            && $this->userModel->where('role', UserModel::ROLE_SUPERADMIN)->where('is_active', 1)->countAllResults() <= 1) {
            return redirect()->to('/admin/users')->with('error', 'That is the last active super admin. Promote somebody else first.');
        }

        $history = db_connect()->table('ticket_messages')->where('user_id', $id)->countAllResults()
            + db_connect()->table('tickets')->where('requester_email', $user['email'])->countAllResults();

        // people with ticket history are disabled, not deleted, so the audit trail stays whole
        if ($history > 0) {
            $this->userModel->update($id, ['is_active' => 0]);
            \App\Libraries\Activity::audit('user_disabled', 'disabled ' . $user['email'] . ' instead of deleting, has ticket history');

            return redirect()->to('/admin/users')->with('success', "{$user['name']} has ticket history, so the account was disabled instead of deleted.");
        }

        $openTickets = db_connect()->table('ticket_meta')
            ->where('assigned_to', $id)
            ->countAllResults();

        if ($openTickets > 0) {
            db_connect()->table('ticket_meta')->where('assigned_to', $id)->update(['assigned_to' => null]);
        }

        $db = db_connect();
        foreach (['supervisor_id', 'team_leader_id', 'default_assignee_id'] as $col) {
            if ($db->fieldExists($col, 'departments')) {
                $db->table('departments')->where($col, $id)->update([$col => null]);
            }
        }

        $name = (string) $user['name'];
        $this->userModel->delete($id);
        \App\Libraries\Activity::audit('user_deleted', 'deleted ' . $user['email']);

        $note = $openTickets > 0
            ? ($openTickets === 1 ? ' 1 ticket was unassigned.' : " {$openTickets} tickets were unassigned.")
            : '';

        return redirect()->to('/admin/users')->with('success', "Account for {$name} deleted." . $note);
    }

    // clears two-step sign-in and the microsoft link so the person can set both up again
    public function resetMfa(int $id)
    {
        $user = $this->userModel->find($id);

        if ($user === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        (new \App\Libraries\Mfa())->disable($id);
        $this->userModel->update($id, ['sso_subject' => null]);
        \App\Libraries\Activity::audit('mfa_reset', 'reset two-step sign-in for ' . $user['email']);

        return redirect()->to('/admin/users/' . $id . '/edit')->with('success', "Two-step sign-in reset for {$user['name']}. They set it up again at their next sign in.");
    }

    public function deactivate(int $id)
    {
        $user = $this->userModel->find($id);

        if ($user === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $me = current_user();

        if ((int) $me['id'] === $id) {
            return redirect()->to('/admin/users')->with('error', 'You cannot deactivate your own account.');
        }

        $enabling = (int) $user['is_active'] !== 1 || UserModel::isExpired($user);
        $this->userModel->update($id, $enabling ? ['is_active' => 1] + (UserModel::isExpired($user) ? ['expires_at' => null] : []) : ['is_active' => 0]);
        \App\Libraries\Activity::audit($enabling ? 'user_enabled' : 'user_disabled', $user['email']);

        return redirect()->to('/admin/users')->with(
            'success',
            $enabling ? "{$user['name']} reactivated." : "{$user['name']} deactivated."
        );
    }
}
