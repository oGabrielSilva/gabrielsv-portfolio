<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\OgImageRenderer;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class OgImageController extends Controller
{
    public function post(Post $post, OgImageRenderer $renderer): BinaryFileResponse
    {
        abort_unless($post->status === 'published', 404);

        $version = $post->updated_at?->timestamp ?? time();
        $absolutePath = storage_path("app/public/og/post-{$post->slug}-{$version}.png");

        if (! is_file($absolutePath)) {
            try {
                @mkdir(dirname($absolutePath), 0775, true);
                $renderer->render($post, $absolutePath);
            } catch (Throwable $e) {
                // Nunca devolve página de erro (nem a de debug) para quem
                // busca a prévia: registra no log e serve a imagem padrão.
                report($e);
                @unlink($absolutePath);
            }
        }

        if (! is_file($absolutePath)) {
            return response()->file(public_path('og-default.png'), [
                'Content-Type' => 'image/png',
                'Cache-Control' => 'public, max-age=3600',
            ]);
        }

        return response()->file($absolutePath, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
