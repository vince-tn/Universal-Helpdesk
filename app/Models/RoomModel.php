<?php

namespace App\Models;

use CodeIgniter\Model;

class RoomModel extends Model
{
    protected $table         = 'rooms';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = ['name', 'company', 'location', 'capacity', 'equipment', 'layout', 'needs_approval', 'is_active'];

    public const LAYOUTS = [
        'huddle'   => 'Huddle, round table',
        'meeting'  => 'Meeting room',
        'board'    => 'Boardroom, long table',
        'training' => 'Training, rows of desks',
        'booth'    => 'Phone booth',
    ];

    public function active(): array
    {
        return $this->where('is_active', 1)->orderBy('name', 'ASC')->findAll();
    }

    public function allOrdered(): array
    {
        return $this->orderBy('is_active', 'DESC')->orderBy('name', 'ASC')->findAll();
    }

    public static function forCompany(array $rooms, string $company): array
    {
        if ($company === '') {
            return $rooms;
        }

        return array_values(array_filter($rooms, static fn (array $r): bool => in_array(trim((string) ($r['company'] ?? '')), ['', $company], true)));
    }

    public static function companiesIn(array $rooms): array
    {
        $list = array_values(array_unique(array_filter(array_map(static fn (array $r): string => trim((string) ($r['company'] ?? '')), $rooms))));
        sort($list);

        return $list;
    }

    public function findByName(string $name): ?array
    {
        return $this->where('name', trim($name))->first();
    }

    // equipment text split into a clean list
    public static function equipmentList(?string $equipment): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $equipment))));
    }
}
