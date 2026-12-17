<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class Compress implements FilterInterface
{
    private const MIN_BYTES = 1024;

    public function before(RequestInterface $request, $arguments = null)
    {
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        if (ENVIRONMENT !== 'production') {
            return $response;
        }

        $body = $response->getBody();

        if (! self::shouldCompress(
            is_string($body) ? $body : null,
            $request->getHeaderLine('Accept-Encoding'),
            $response->getHeaderLine('Content-Type'),
            $response->getHeaderLine('Content-Encoding'),
        )) {
            return $response;
        }

        $packed = gzencode($body, 6);

        if ($packed === false || strlen($packed) >= strlen($body)) {
            return $response;
        }

        $response->removeHeader('Content-Length');
        $response->setHeader('Content-Encoding', 'gzip');
        $response->appendHeader('Vary', 'Accept-Encoding');

        return $response->setBody($packed);
    }

    public static function shouldCompress(?string $body, string $acceptEncoding, string $contentType, string $contentEncoding): bool
    {
        if ($body === null || strlen($body) < self::MIN_BYTES || $contentEncoding !== '' || ! function_exists('gzencode')) {
            return false;
        }

        if (! self::acceptsGzip($acceptEncoding)) {
            return false;
        }

        $type = strtolower(trim(explode(';', $contentType)[0]));

        return $type === '' || str_starts_with($type, 'text/') || in_array($type, ['application/json', 'application/javascript', 'image/svg+xml', 'application/xml'], true);
    }

    public static function acceptsGzip(string $acceptEncoding): bool
    {
        foreach (explode(',', strtolower($acceptEncoding)) as $part) {
            $bits = array_map('trim', explode(';', $part));

            if ($bits[0] !== 'gzip') {
                continue;
            }

            foreach (array_slice($bits, 1) as $param) {
                if (str_starts_with($param, 'q=') && (float) substr($param, 2) <= 0.0) {
                    return false;
                }
            }

            return true;
        }

        return false;
    }
}
