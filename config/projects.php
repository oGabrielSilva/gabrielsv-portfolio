<?php

/*
|--------------------------------------------------------------------------
| Projetos
|--------------------------------------------------------------------------
|
| Fonte única da seção /projetos (índice, páginas, home, sitemap e o sameAs
| do JSON-LD Person). Para mudar um projeto: edite aqui e faça deploy.
|
| kind: 'app' (SoftwareApplication), 'library' (SoftwareSourceCode) ou
|       'site' (WebSite).
| links: github, npm, landing, download, site (omita os que não existem;
|        o repositório do Rota42 é privado e por isso não tem github).
| image: caminho em public/ ou null (usa o ícone Lucide).
| related_posts: slugs de posts do blog sobre o projeto.
|
*/

return [
    [
        'slug' => 'caixa-preta',
        'name' => 'Caixa-Preta',
        'tagline' => 'Monitor de hardware para Windows que grava os sensores à prova de queda de energia e explica cada desligamento inesperado.',
        'description' => [
            'O Caixa-Preta registra continuamente temperaturas, tensões, cargas e ventoinhas do PC num banco SQLite gravado de um jeito que sobrevive a uma queda de energia.',
            'Quando o computador desliga sem aviso, ele detecta o desligamento e aponta a causa mais provável a partir do que foi registrado antes da queda.',
        ],
        'highlights' => [
            'Coletor como serviço do Windows, com gravação à prova de queda de energia',
            'Painel local com histórico, incidentes e leituras ao vivo',
            'Mini painel sempre visível na bandeja do sistema',
            'Instalador único para Windows',
        ],
        'stack' => ['C#', '.NET 10', 'ASP.NET Core', 'SQLite', 'Nuxt 4', 'Nuxt UI', 'WebView2'],
        'status' => 'Estável',
        'kind' => 'app',
        'platform' => 'Windows',
        'license' => 'MIT',
        'icon' => 'activity',
        'image' => 'img/projetos/caixa-preta.webp',
        'image_alt' => 'Painel do Caixa-Preta com a visão geral dos sensores do PC',
        'links' => [
            'landing' => 'https://ogabrielsilva.github.io/caixa-preta-pc-monitor/',
            'github' => 'https://github.com/oGabrielSilva/caixa-preta-pc-monitor',
            'download' => 'https://github.com/oGabrielSilva/caixa-preta-pc-monitor/releases/latest',
        ],
        'related_posts' => [],
        'featured' => true,
    ],
    [
        'slug' => 'inspectre',
        'name' => 'Inspectre',
        'tagline' => 'App desktop open source para inspecionar o hardware do computador.',
        'description' => [
            'O Inspectre reúne num só lugar os detalhes do hardware da máquina, como processador, placa-mãe e outros componentes.',
            'É feito com Tauri, então o núcleo é Rust e a interface é Vue, com instaladores para Windows e Linux.',
        ],
        'highlights' => [
            'Núcleo em Rust, interface em Vue 3',
            'Windows (x64 e ARM64) e Linux (deb, rpm e AppImage)',
            'Código aberto sob licença MIT',
        ],
        'stack' => ['Rust', 'Tauri', 'Vue 3', 'TypeScript'],
        'status' => 'Beta',
        'kind' => 'app',
        'platform' => 'Windows, Linux',
        'license' => 'MIT',
        'icon' => 'cpu',
        'image' => 'img/projetos/inspectre.png',
        'image_alt' => 'Ícone do Inspectre',
        'links' => [
            'github' => 'https://github.com/oGabrielSilva/inspectre',
            'download' => 'https://github.com/oGabrielSilva/inspectre/releases',
        ],
        'related_posts' => [],
        'featured' => true,
    ],
    [
        'slug' => 'decifra-js',
        'name' => 'decifra.js',
        'tagline' => 'Formatação humanizada de números, datas, tamanhos de arquivo e durações para JavaScript e TypeScript.',
        'description' => [
            'O decifra.js transforma valores crus em texto que uma pessoa lê: "1,2 mil", "há 3 minutos", "4,5 MB", "2 horas e 10 minutos".',
            'O pt-BR é de primeira classe, não uma tradução tardia, e o pacote não tem dependências de runtime.',
        ],
        'highlights' => [
            'Números, datas relativas, tamanhos e durações',
            'pt-BR e inglês',
            'Zero dependências de runtime, com tipos TypeScript',
        ],
        'stack' => ['TypeScript', 'Intl', 'Vitest'],
        'status' => 'Beta',
        'kind' => 'library',
        'platform' => 'Node.js e navegador',
        'license' => 'MIT',
        'icon' => 'languages',
        'image' => null,
        'image_alt' => null,
        'links' => [
            'npm' => 'https://www.npmjs.com/package/decifra.js',
            'github' => 'https://github.com/oGabrielSilva/decifra.js',
        ],
        'related_posts' => [],
        'featured' => false,
    ],
    [
        'slug' => 'vereda-cli',
        'name' => 'vereda-cli',
        'tagline' => 'Monte CLIs interativas e tipadas em Node.js a partir de uma configuração declarativa.',
        'description' => [
            'Com a vereda-cli você declara a árvore de menus e as ações, e recebe uma interface navegável pelas setas, construída sobre o @clack/core.',
            'As mesmas ações também rodam direto pela linha de comando (roteamento por argv), o que serve tanto para uso interativo quanto para scripts.',
        ],
        'highlights' => [
            'Menus declarativos navegáveis pelo teclado',
            'Execução segura das ações, com spinner e cancelamento',
            'Roteamento por argv para uso em scripts',
        ],
        'stack' => ['TypeScript', 'Node.js', '@clack/core'],
        'status' => 'Beta',
        'kind' => 'library',
        'platform' => 'Node.js',
        'license' => 'MIT',
        'icon' => 'terminal',
        'image' => null,
        'image_alt' => null,
        'links' => [
            'npm' => 'https://www.npmjs.com/package/vereda-cli',
            'github' => 'https://github.com/oGabrielSilva/vereda-cli',
        ],
        'related_posts' => ['vereda-cli-interativa-tipada-node'],
        'featured' => true,
    ],
    [
        'slug' => 'rota42',
        'name' => 'Rota42',
        'tagline' => 'Jornal geek digital bilíngue sobre games, cinema, séries, anime, tecnologia e cultura digital.',
        'description' => [
            'O Rota42 é um jornal digital de cultura geek, publicado em português e inglês.',
            'Desenvolvi e mantenho o site, feito em PHP.',
        ],
        'highlights' => [
            'Conteúdo em português e inglês',
            'Games, cinema, séries, anime e tecnologia',
        ],
        'stack' => ['PHP'],
        'status' => 'No ar',
        'kind' => 'site',
        'platform' => 'Web',
        'license' => null,
        'icon' => 'newspaper',
        'image' => null,
        'image_alt' => null,
        'links' => [
            'site' => 'https://rota42.com',
        ],
        'related_posts' => [],
        'featured' => false,
    ],
];
