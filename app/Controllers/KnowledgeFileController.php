<?php

namespace App\Controllers;

use App\Libraries\KnowledgeFiles;
use App\Models\KnowledgeFileModel;

class KnowledgeFileController extends BaseController
{
    public function download(string $token)
    {
        try {
            $file = (new KnowledgeFileModel())->byToken($token);
        } catch (\Throwable $e) {
            $file = null;
        }

        if ($file === null || ! KnowledgeFiles::canDownload($file, current_user())) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $path = KnowledgeFiles::path($file);

        if (! is_file($path)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $extension = (string) $file['extension'];
        $mime      = KnowledgeFiles::TYPES[$extension][1] ?? 'application/octet-stream';
        $inline    = KnowledgeFiles::isImage($file) || $extension === 'pdf';
        $name      = (string) preg_replace('/[^\w.\- ()]+/u', '_', (string) $file['original_name']);
        $name      = $name === '' ? 'document.' . $extension : $name;

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Length', (string) filesize($path))
            ->removeHeader('Cache-Control')
            ->setHeader('Cache-Control', 'private, max-age=3600')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Disposition', ($inline ? 'inline' : 'attachment') . '; filename="' . addcslashes($name, '"\\') . '"; filename*=UTF-8\'\'' . rawurlencode($name))
            ->setBody((string) file_get_contents($path));
    }
}
