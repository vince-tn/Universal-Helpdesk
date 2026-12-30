<?php

namespace App\Models;

use CodeIgniter\Model;

class KnowledgeFileModel extends Model
{
    protected $table         = 'knowledge_files';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'department_id', 'article_id', 'token', 'stored_name', 'original_name', 'title', 'send_when',
        'extension', 'size', 'ai_use', 'shareable', 'read_status', 'read_note', 'text_chars', 'uploaded_by',
        'audience', 'company',
    ];

    public const USE_NONE  = 'none';
    public const USE_LEARN = 'learn';
    public const USE_RULES = 'rules';

    public const USES = [self::USE_NONE, self::USE_LEARN, self::USE_RULES];

    public const STATUS_NONE   = 'none';
    public const STATUS_READ   = 'read';
    public const STATUS_FAILED = 'failed';

    public function forDepartment(?int $departmentId): array
    {
        return $this->where('department_id', $departmentId)->orderBy('title', 'ASC')->findAll();
    }

    public function byToken(string $token): ?array
    {
        return preg_match('/^[a-f0-9]{32}$/', $token) === 1 ? $this->where('token', $token)->first() : null;
    }
}
