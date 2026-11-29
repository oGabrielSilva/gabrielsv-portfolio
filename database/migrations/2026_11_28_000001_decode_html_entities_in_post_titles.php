<?php

use App\Support\PlainText;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Títulos salvos com entidades HTML ("&lt;table&gt;") apareciam escapados
 * duas vezes. Converte para texto puro (o Post agora normaliza ao salvar).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('posts')->where('title', 'like', '%&%;%')->orderBy('id')->each(function (object $post): void {
            DB::table('posts')->where('id', $post->id)->update(['title' => PlainText::from($post->title)]);
        });
    }

    public function down(): void
    {
        // Sem volta: o texto puro é o formato correto.
    }
};
