<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves the project-root `static/` directory (Bootstrap 5, Bootstrap Icons,
 * Chart.js, custom CSS, and Vanilla ES6 JS) directly when `public/static` is
 * not symlinked — keeping the project 100% Node/Vite-free on Windows, Mac, and Linux.
 */
class StaticAssetController extends Controller
{
    private const MIME_TYPES = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'mjs' => 'application/javascript; charset=UTF-8',
        'map' => 'application/json; charset=UTF-8',
        'woff2' => 'font/woff2',
        'woff' => 'font/woff',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'ico' => 'image/x-icon',
    ];

    public function serve(string $path): BinaryFileResponse|Response
    {
        $staticRoot = realpath(dirname(base_path()).DIRECTORY_SEPARATOR.'static');
        abort_if($staticRoot === false, 404);

        $candidate = realpath($staticRoot.DIRECTORY_SEPARATOR.str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path));

        // Strict path-traversal protection: resolved path must live inside static/
        if (
            $candidate === false
            || ! is_file($candidate)
            || ! str_starts_with($candidate, $staticRoot.DIRECTORY_SEPARATOR)
        ) {
            abort(404);
        }

        $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
        $contentType = self::MIME_TYPES[$ext] ?? 'application/octet-stream';

        return response()->file($candidate, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
