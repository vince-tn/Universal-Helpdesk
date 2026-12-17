<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Exceptions\PageNotFoundException;

class AssetController extends Controller
{
    private const TYPES = [
        'css'  => 'text/css; charset=UTF-8',
        'js'   => 'application/javascript; charset=UTF-8',
        'svg'  => 'image/svg+xml',
        'png'  => 'image/png',
        'ico'  => 'image/x-icon',
        'webp' => 'image/webp',
    ];

    public static function resolve(string $path): ?string
    {
        if (preg_match('#^(?:(?:css|js|brand/[a-z0-9-]+)/)?[A-Za-z0-9._-]+$#', $path) !== 1 || str_contains($path, '..')) {
            return null;
        }

        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (! isset(self::TYPES[$extension])) {
            return null;
        }

        $root = realpath(FCPATH);
        $file = realpath(FCPATH . $path);

        if ($root === false || $file === false || ! is_file($file) || ! str_starts_with($file, $root . DIRECTORY_SEPARATOR)) {
            return null;
        }

        return $file;
    }

    public function show(string ...$segments)
    {
        $path = implode('/', $segments);
        $file = self::resolve($path);

        if ($file === null) {
            throw PageNotFoundException::forPageNotFound();
        }

        $type = self::TYPES[strtolower(pathinfo($file, PATHINFO_EXTENSION))];

        return $this->response
            ->setHeader('Content-Type', $type)
            ->removeHeader('Cache-Control')
            ->setHeader('Cache-Control', $this->request->getGet('v') !== null ? 'public, max-age=31536000, immutable' : 'public, max-age=3600')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($file));
    }
}
