<?php

use App\Support\LegacyLinks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Corrige os links quebrados dentro dos posts (WordPress antigo e dois
 * links errados) e funde as tags duplicadas (node/node-js → nodejs, etc.).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('posts')->select(['id', 'body_html'])->orderBy('id')->each(function (object $post): void {
            $fixed = LegacyLinks::rewrite((string) $post->body_html);
            if ($fixed !== (string) $post->body_html) {
                DB::table('posts')->where('id', $post->id)->update(['body_html' => $fixed]);
            }
        });

        LegacyLinks::mergeTags();
    }

    public function down(): void
    {
        // Sem volta: os links antigos davam 404.
    }
};
