<?php

declare(strict_types=1);

namespace RossiniPaolo\GiftCards\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

class AssetController extends Controller
{
    public function show(string $file): Response
    {
        if (!preg_match('/^[A-Za-z0-9._-]+$/', $file)) {
            abort(404);
        }

        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $subDir = match ($ext) {
            'css' => 'css',
            'js' => 'js',
            default => abort(404),
        };

        $path = dirname(__DIR__, 3) . '/resources/assets/' . $subDir . '/' . $file;
        if (!is_file($path)) {
            abort(404);
        }

        $mime = $ext === 'css' ? 'text/css; charset=UTF-8' : 'application/javascript; charset=UTF-8';

        return response((string) file_get_contents($path), 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
