<?php

namespace App\Libraries;

use App\Models\DepartmentModel;
use App\Models\GuardrailModel;
use App\Models\KnowledgeArticleModel;
use App\Models\KnowledgeFileModel;
use CodeIgniter\HTTP\Files\UploadedFile;

class KnowledgeFiles
{
    public const MAX_BYTES = 10_485_760;

    public const CHUNK_CHARS = 850;

    public const MAX_CHUNKS = 60;

    public const MAX_RULES = 40;

    public const TYPES = [
        'pdf'  => ['%PDF', 'application/pdf', 'PDF'],
        'docx' => ["PK\x03\x04", 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'Word'],
        'xlsx' => ["PK\x03\x04", 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Excel'],
        'doc'  => ["\xD0\xCF\x11\xE0", 'application/msword', 'Word'],
        'xls'  => ["\xD0\xCF\x11\xE0", 'application/vnd.ms-excel', 'Excel'],
        'pptx' => ["PK\x03\x04", 'application/vnd.openxmlformats-officedocument.presentationml.presentation', 'PowerPoint'],
        'txt'  => ['', 'text/plain; charset=utf-8', 'Text'],
        'md'   => ['', 'text/plain; charset=utf-8', 'Text'],
        'csv'  => ['', 'text/csv; charset=utf-8', 'CSV'],
        'jpg'  => [IMAGETYPE_JPEG, 'image/jpeg', 'Image'],
        'jpeg' => [IMAGETYPE_JPEG, 'image/jpeg', 'Image'],
        'png'  => [IMAGETYPE_PNG, 'image/png', 'Image'],
        'webp' => [IMAGETYPE_WEBP, 'image/webp', 'Image'],
    ];

    public const READABLE = ['pdf', 'docx', 'xlsx', 'txt', 'md', 'csv', 'jpg', 'jpeg', 'png', 'webp'];

    public const IMAGES = ['jpg', 'jpeg', 'png', 'webp'];

    protected KnowledgeFileModel $files;

    public function __construct()
    {
        $this->files = new KnowledgeFileModel();
    }

    public static function directory(): string
    {
        return WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'knowledge' . DIRECTORY_SEPARATOR;
    }

    public static function path(array $file): string
    {
        return self::directory() . basename((string) $file['stored_name']);
    }

    public static function url(array $file): string
    {
        return '/knowledge-files/' . $file['token'];
    }

    public static function isImage(array $file): bool
    {
        return in_array((string) $file['extension'], self::IMAGES, true);
    }

    public static function typeLabel(string $extension): string
    {
        return self::TYPES[$extension][2] ?? strtoupper($extension);
    }

    public static function sizeLabel(int $bytes): string
    {
        return $bytes >= 1_048_576 ? number_format($bytes / 1_048_576, 1) . ' MB' : max(1, (int) round($bytes / 1024)) . ' KB';
    }

    public static function looksValid(string $extension, string $tempPath): ?string
    {
        if (! isset(self::TYPES[$extension])) {
            return 'Upload a PDF, Word, Excel, PowerPoint, text or CSV file, or a JPG, PNG or WebP image.';
        }

        $magic = self::TYPES[$extension][0];

        if (is_int($magic)) {
            $info = @getimagesize($tempPath);

            return $info !== false && ($info[2] ?? null) === $magic ? null : 'That file is not a real image.';
        }

        $head = (string) @file_get_contents($tempPath, false, null, 0, 4096);

        $ok = $magic === '' ? ! str_contains($head, "\0") : str_starts_with($head, $magic);

        return $ok ? null : 'That file does not look like a real .' . $extension . ' file.';
    }

    public static function canDownload(array $file, ?array $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ((int) $file['shareable'] === 1 && ($file['audience'] ?? 'everyone') !== 'staff') {
            return true;
        }

        if (($file['audience'] ?? 'everyone') === 'staff' && ($user['role'] ?? 'requester') !== 'requester') {
            return true;
        }

        return Org::canEditKnowledge($user, $file['department_id'] === null ? null : (int) $file['department_id']);
    }

    public static function chunks(string $text, int $size = self::CHUNK_CHARS, int $max = self::MAX_CHUNKS): array
    {
        $paragraphs = preg_split('/\n\s*\n/u', trim($text)) ?: [];
        $pieces     = [];

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);

            if ($paragraph === '') {
                continue;
            }

            if (mb_strlen($paragraph) <= $size) {
                $pieces[] = $paragraph;

                continue;
            }

            foreach (preg_split('/(?<=[.!?])\s+|\n/u', $paragraph) ?: [] as $sentence) {
                $sentence = trim($sentence);

                while (mb_strlen($sentence) > $size) {
                    $pieces[] = mb_substr($sentence, 0, $size);
                    $sentence = trim(mb_substr($sentence, $size));
                }

                if ($sentence !== '') {
                    $pieces[] = $sentence;
                }
            }
        }

        $chunks  = [];
        $current = '';

        foreach ($pieces as $piece) {
            $joined = $current === '' ? $piece : $current . "\n\n" . $piece;

            if (mb_strlen($joined) <= $size) {
                $current = $joined;

                continue;
            }

            $chunks[] = $current;
            $current  = $piece;

            if (count($chunks) >= $max) {
                return $chunks;
            }
        }

        if ($current !== '' && count($chunks) < $max) {
            $chunks[] = $current;
        }

        return $chunks;
    }

    public static function ruleLines(string $text, int $max = self::MAX_RULES): array
    {
        $limit = GuardrailModel::VALUE_MAX[GuardrailModel::KIND_INSTRUCTION];
        $rules = [];

        foreach (preg_split('/\n/u', $text) ?: [] as $line) {
            $line = trim((string) preg_replace('/^\s*(?:[-*\x{2022}\x{25CF}\x{25AA}\x{2013}]+|\(?\d{1,3}[.)]|\(?[a-z][.)])\s+/u', '', $line));
            $line = trim((string) preg_replace('/\s+/u', ' ', $line));

            if (mb_strlen($line) < 8 || preg_match('/[\p{L}]/u', $line) !== 1) {
                continue;
            }

            if (mb_strlen($line) <= $limit) {
                $rules[] = $line;
            } else {
                $part = '';

                foreach (preg_split('/(?<=[.!?;])\s+/u', $line) ?: [] as $sentence) {
                    $next = $part === '' ? $sentence : $part . ' ' . $sentence;

                    if (mb_strlen($next) <= $limit) {
                        $part = $next;

                        continue;
                    }

                    if ($part !== '') {
                        $rules[] = $part;
                    }

                    $part = mb_substr($sentence, 0, $limit);
                }

                if ($part !== '') {
                    $rules[] = $part;
                }
            }

            if (count($rules) >= $max) {
                break;
            }
        }

        return array_slice(array_values(array_unique($rules)), 0, $max);
    }

    public function store(UploadedFile $upload, ?int $departmentId, array $input, ?array $user): array|string
    {
        if (! $upload->isValid()) {
            return $upload->getErrorString() ?: 'No file was received.';
        }

        if ($upload->getSize() > self::MAX_BYTES) {
            return 'That file is larger than 10 MB.';
        }

        $extension = strtolower((string) $upload->getClientExtension());
        $problem   = self::looksValid($extension, $upload->getTempName());

        if ($problem !== null) {
            return $problem;
        }

        $directory = self::directory();

        if (! is_dir($directory) && ! @mkdir($directory, 0777, true) && ! is_dir($directory)) {
            log_message('error', 'Could not create the knowledge upload directory at {dir}', ['dir' => $directory]);

            return 'File uploads are not set up on the server. Tell IT.';
        }

        $original = mb_substr(trim((string) $upload->getClientName()), 0, 200);
        $title    = trim((string) ($input['title'] ?? ''));
        $title    = mb_substr($title !== '' ? $title : (string) pathinfo($original, PATHINFO_FILENAME), 0, KnowledgeArticleModel::TITLE_MAX);
        $stored   = bin2hex(random_bytes(16)) . '.' . $extension;

        try {
            $upload->move($directory, $stored);
        } catch (\Throwable $e) {
            log_message('error', 'Knowledge file upload failed: {message}', ['message' => $e->getMessage()]);

            return 'The file could not be saved. Please try again.';
        }

        $row = [
            'department_id' => $departmentId,
            'article_id'    => $input['article_id'] ?? null,
            'token'         => bin2hex(random_bytes(16)),
            'stored_name'   => $stored,
            'original_name' => $original === '' ? $stored : $original,
            'title'         => $title === '' ? 'Document' : $title,
            'send_when'     => $input['send_when'] ?? null,
            'extension'     => $extension,
            'size'          => (int) filesize($directory . $stored),
            'ai_use'        => $input['ai_use'] ?? KnowledgeFileModel::USE_NONE,
            'audience'      => $input['audience'] ?? 'everyone',
            'company'       => $input['company'] ?? null,
            'shareable'     => ! empty($input['shareable']) ? 1 : 0,
            'read_status'   => KnowledgeFileModel::STATUS_NONE,
            'uploaded_by'   => $user['id'] ?? null,
        ];

        $id = $this->files->insert($row, true);

        if ($id === false) {
            @unlink($directory . $stored);

            return 'The file could not be saved. Please try again.';
        }

        log_message('info', 'Knowledge file {name} uploaded by {email}', ['name' => $stored, 'email' => $user['email'] ?? '?']);

        return $this->process((int) $id);
    }

    public function process(int $id): array
    {
        $file = $this->files->find($id);

        if ($file === null) {
            return [];
        }

        $this->clearDerived($id);

        $use   = (string) $file['ai_use'];
        $text  = '';
        $note  = '';
        $state = KnowledgeFileModel::STATUS_NONE;

        if ($use !== KnowledgeFileModel::USE_NONE) {
            if (! in_array((string) $file['extension'], self::READABLE, true)) {
                $state = KnowledgeFileModel::STATUS_FAILED;
                $note  = in_array((string) $file['extension'], ['doc', 'xls'], true)
                    ? 'Old .' . $file['extension'] . ' files cannot be read. Save it as .' . $file['extension'] . 'x or PDF and upload it again.'
                    : 'This file type cannot be read. Save it as a PDF and upload that.';
            } else {
                [$text, $note] = (new DocumentText())->fromFile(self::path($file), (string) $file['extension'], $this->cloudAllowed($file['department_id']));
                $state = $text === '' ? KnowledgeFileModel::STATUS_FAILED : KnowledgeFileModel::STATUS_READ;
            }
        }

        $now = date('Y-m-d H:i:s');

        if ($text !== '' && $use === KnowledgeFileModel::USE_LEARN) {
            $parts = self::chunks($text);
            $count = count($parts);

            foreach ($parts as $i => $part) {
                $this->insertArticle($file, $count > 1 ? $file['title'] . ' (part ' . ($i + 1) . ' of ' . $count . ')' : $file['title'], $part, $now);
            }

            $note = $count . ' part' . ($count === 1 ? '' : 's') . ' the assistant can search'
                . (mb_strlen($text) >= DocumentText::MAX_CHARS || $count >= self::MAX_CHUNKS ? ' (the rest of the file was too long to use)' : '');
        }

        if ($text !== '' && $use === KnowledgeFileModel::USE_RULES) {
            $rules = self::ruleLines($text);

            foreach ($rules as $rule) {
                db_connect()->table('guardrails')->insert([
                    'department_id'  => $file['department_id'],
                    'kind'           => GuardrailModel::KIND_INSTRUCTION,
                    'value'          => $rule,
                    'source_file_id' => $id,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }

            $note = count($rules) . ' rule' . (count($rules) === 1 ? '' : 's') . ' for the assistant'
                . (array_sum(array_map(static fn ($r) => mb_strlen($r) + 3, $rules)) > 1400 ? ' (only the first rules fit in what is sent with each ticket)' : '');

            if ($rules === []) {
                $state = KnowledgeFileModel::STATUS_FAILED;
                $note  = 'No rules found. Put one rule per line.';
            }
        }

        if ((int) $file['shareable'] === 1 && $file['article_id'] === null && ! ($use === KnowledgeFileModel::USE_LEARN && $text !== '')) {
            $when = trim((string) ($file['send_when'] ?? ''));
            $body = 'The "' . $file['title'] . '" document is attached below.' . ($when === '' ? '' : "\nIt covers: " . $when . '.');
            $this->insertArticle($file, (string) $file['title'], $body, $now, $when);
        }

        $this->files->update($id, [
            'read_status' => $state,
            'read_note'   => $note === '' ? null : mb_substr($note, 0, 255),
            'text_chars'  => mb_strlen($text),
        ]);

        return $this->files->find($id) ?? [];
    }

    public function remove(array $file): void
    {
        $id = (int) $file['id'];

        $this->clearDerived($id);
        db_connect()->table('ticket_message_files')->where('file_id', $id)->delete();
        $this->files->delete($id);

        $path = self::path($file);

        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function removeForDepartment(int $departmentId): void
    {
        try {
            foreach ($this->files->where('department_id', $departmentId)->findAll() as $file) {
                $this->remove($file);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Could not remove the knowledge files of department {id}: {message}', ['id' => $departmentId, 'message' => $e->getMessage()]);
        }
    }

    public function forArticle(array $article): array
    {
        $ids = [];

        if (! empty($article['source_file_id'])) {
            $ids[] = (int) $article['source_file_id'];
        }

        try {
            $builder = $this->files->where('shareable', 1)->where('audience', 'everyone')->groupStart()->where('article_id', (int) ($article['id'] ?? 0));

            if ($ids !== []) {
                $builder->orWhereIn('id', $ids);
            }

            return $builder->groupEnd()->orderBy('title', 'ASC')->findAll();
        } catch (\Throwable $e) {
            log_message('error', 'Could not look up the files of guide {id}: {message}', ['id' => $article['id'] ?? '?', 'message' => $e->getMessage()]);

            return [];
        }
    }

    public function forArticleId(int $articleId): array
    {
        try {
            $article = db_connect()->table('knowledge_articles')->select('id, source_file_id')->where('id', $articleId)->get()->getRowArray();
        } catch (\Throwable $e) {
            log_message('error', 'Could not look up guide {id}: {message}', ['id' => $articleId, 'message' => $e->getMessage()]);

            return [];
        }

        return $article === null ? [] : $this->forArticle($article);
    }

    public function shareableFor(string $department): array
    {
        $departmentId = (new DepartmentModel())->idFor($department);

        try {
            $builder = $this->files->where('shareable', 1)->where('audience', 'everyone')->groupStart()->where('department_id IS NULL', null, false);

            if ($departmentId !== null) {
                $builder->orWhere('department_id', $departmentId);
            }

            return $builder->groupEnd()->orderBy('title', 'ASC')->findAll();
        } catch (\Throwable $e) {
            log_message('error', 'Could not list the shareable files: {message}', ['message' => $e->getMessage()]);

            return [];
        }
    }

    public function attach(int $messageId, array $files): void
    {
        $now = date('Y-m-d H:i:s');

        foreach ($files as $file) {
            try {
                db_connect()->table('ticket_message_files')->insert([
                    'message_id' => $messageId,
                    'file_id'    => (int) $file['id'],
                    'created_at' => $now,
                ]);
            } catch (\Throwable $e) {
                log_message('error', 'Could not attach file {file} to message {id}: {message}', ['file' => $file['id'], 'id' => $messageId, 'message' => $e->getMessage()]);
            }
        }
    }

    public static function withFiles(array $messages): array
    {
        $ids = array_values(array_filter(array_map(static fn ($m) => (int) ($m['id'] ?? 0), $messages)));

        if ($ids === []) {
            return $messages;
        }

        try {
            $rows = db_connect()->table('ticket_message_files l')
                ->select('l.message_id, f.id, f.token, f.title, f.extension, f.size, f.original_name')
                ->join('knowledge_files f', 'f.id = l.file_id')
                ->whereIn('l.message_id', $ids)
                ->orderBy('l.id', 'ASC')
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'Could not load the files attached to messages: {message}', ['message' => $e->getMessage()]);

            return $messages;
        }

        $byMessage = [];

        foreach ($rows as $row) {
            $byMessage[(int) $row['message_id']][] = $row;
        }

        foreach ($messages as &$m) {
            $m['files'] = $byMessage[(int) ($m['id'] ?? 0)] ?? [];
        }
        unset($m);

        return $messages;
    }

    public static function attachedNote(array $files): string
    {
        if ($files === []) {
            return '';
        }

        $names = array_map(static fn ($f) => '"' . trim((string) $f['title']) . '"', $files);

        return "\n\n" . (count($files) === 1 ? 'Attached: ' : 'Attached files: ') . implode(', ', $names) . '. Open the ticket to download.';
    }

    private function insertArticle(array $file, string $title, string $body, string $now, ?string $keywords = null): void
    {
        $keywords = $keywords ?? trim((string) ($file['send_when'] ?? ''));

        db_connect()->table('knowledge_articles')->insert([
            'department_id'  => $file['department_id'],
            'title'          => mb_substr($title, 0, KnowledgeArticleModel::TITLE_MAX),
            'keywords'       => $keywords === '' ? null : mb_substr($keywords, 0, KnowledgeArticleModel::KEYWORDS_MAX),
            'body'           => mb_substr($body, 0, KnowledgeArticleModel::BODY_MAX),
            'is_active'      => 1,
            'audience'       => $file['audience'] ?? 'everyone',
            'company'        => $file['company'] ?? null,
            'source_file_id' => (int) $file['id'],
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
    }

    private function clearDerived(int $id): void
    {
        $db = db_connect();

        $db->table('knowledge_articles')->where('source_file_id', $id)->delete();
        $db->table('guardrails')->where('source_file_id', $id)->delete();
    }

    private function cloudAllowed(int|string|null $departmentId): bool
    {
        if ($departmentId === null) {
            return true;
        }

        $row = (new DepartmentModel())->find((int) $departmentId);

        return (int) ($row['allow_cloud_ai'] ?? 1) === 1;
    }
}
