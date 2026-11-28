<?php

namespace App\Support;

use App\Models\Tag;
use Illuminate\Support\Facades\DB;

/**
 * Restos da migração do WordPress (gabrielsv.com) e da revisão de
 * 28/11/2026: links quebrados nos posts e tags duplicadas.
 */
class LegacyLinks
{
    /** Links quebrados encontrados no site no ar. */
    private const EXACT = [
        '/blog/stateless-vs-stateful-autenticacao' => '/blog/stateless-vs-stateful-qual-a-melhor-arquitetura-de-autenticacao-para-o-seu-backend',
        'https://www.claudeusercontent.com/blog/observabilidade-node-nestjs' => '/blog/observabilidade-node-nestjs-logs-metricas-traces',
    ];

    /** slug removido => slug mantido. */
    public const TAG_ALIASES = [
        'node' => 'nodejs',
        'node-js' => 'nodejs',
        'nest-js' => 'nestjs',
        'api-rest' => 'rest-api',
    ];

    public static function rewrite(string $html): string
    {
        $html = preg_replace_callback('/href="([^"]+)"/', function (array $m): string {
            $url = $m[1];
            if (isset(self::EXACT[$url])) {
                return 'href="'.self::EXACT[$url].'"';
            }

            $old = '#^https?://(?:www\.)?gabrielsv\.com/';
            if (preg_match($old.'c/(?:[a-z0-9-]+/)*([a-z0-9-]+)/?(\#[^"]*)?$#', $url, $c)) {
                return 'href="/blog/categoria/'.$c[1].($c[2] ?? '').'"';
            }
            if (preg_match($old.'([a-z0-9-]+)/?(\#[^"]*)?$#', $url, $p)) {
                return 'href="/blog/'.$p[1].($p[2] ?? '').'"';
            }

            return $m[0];
        }, $html);

        return $html;
    }

    /**
     * Junta as tags de TAG_ALIASES na tag mantida (criando-a se preciso) e
     * apaga as duplicadas.
     */
    public static function mergeTags(): void
    {
        DB::transaction(function (): void {
            foreach (self::TAG_ALIASES as $from => $to) {
                $old = Tag::where('slug', $from)->first();
                if ($old === null) {
                    continue;
                }

                $keep = Tag::firstOrCreate(['slug' => $to], ['name' => $old->name]);
                $postIds = DB::table('post_tag')->where('tag_id', $old->id)->pluck('post_id');
                $keep->posts()->syncWithoutDetaching($postIds->all());
                $old->delete();
            }
        });
    }
}
