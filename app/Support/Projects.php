<?php

namespace App\Support;

/**
 * Leitura dos projetos de config/projects.php.
 */
class Projects
{
    /** Rótulos dos links, na ordem em que aparecem nos botões. */
    public const LINK_LABELS = [
        'landing' => 'Página do projeto',
        'site' => 'Abrir o site',
        'npm' => 'npm',
        'github' => 'GitHub',
        'download' => 'Download',
    ];

    /** Ícone Lucide de cada tipo de link. */
    public const LINK_ICONS = [
        'landing' => 'globe',
        'site' => 'external-link',
        'npm' => 'package',
        'github' => 'folder-git-2',
        'download' => 'download',
    ];

    public const KIND_LABELS = [
        'app' => 'App',
        'library' => 'Biblioteca',
        'site' => 'Site',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public static function all(): array
    {
        return array_values(config('projects', []));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function featured(): array
    {
        return array_values(array_filter(static::all(), fn (array $p) => ! empty($p['featured'])));
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(string $slug): ?array
    {
        foreach (static::all() as $project) {
            if ($project['slug'] === $slug) {
                return $project;
            }
        }

        return null;
    }

    /**
     * Links do projeto na ordem de LINK_LABELS.
     *
     * @return list<array{type: string, url: string, label: string, icon: string}>
     */
    public static function links(array $project): array
    {
        $links = [];
        foreach (self::LINK_LABELS as $type => $label) {
            if (! empty($project['links'][$type])) {
                $links[] = ['type' => $type, 'url' => $project['links'][$type], 'label' => $label, 'icon' => self::LINK_ICONS[$type]];
            }
        }

        return $links;
    }
}
