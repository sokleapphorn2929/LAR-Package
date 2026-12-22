<?php

namespace LarPackage\AuthKit\Http\Controllers;

use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AssetController extends Controller
{
    /**
     * Serve the bundled CSS and JavaScript assets.
     */
    public function __invoke(string $path): BinaryFileResponse
    {
        $path = str_replace('\\', '/', ltrim($path, '/'));

        $base = realpath(__DIR__.'/../../../resources/assets');
        $file = realpath(__DIR__.'/../../../resources/assets/'.$path);

        if ($base === false || $file === false || ! is_file($file)) {
            abort(404);
        }

        $basePrefix = rtrim($base, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;

        if (! str_starts_with($file, $basePrefix)) {
            abort(404);
        }

        $types = [
            'css' => 'text/css; charset=UTF-8',
            'js' => 'text/javascript; charset=UTF-8',
            'svg' => 'image/svg+xml',
        ];

        $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

        if (! isset($types[$extension])) {
            abort(404);
        }

        return response()->file($file, [
            'Content-Type' => $types[$extension],
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
