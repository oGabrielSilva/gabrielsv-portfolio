{{-- Página sem layout: o layout consulta o banco, que é justamente o que caiu. --}}
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Volto já - Gabriel Silva</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #171717; color: #d1d5db; font: 16px/1.6 system-ui, sans-serif; }
        main { max-width: 32rem; padding: 2rem 1rem; text-align: center; }
        h1 { color: #fff; font-size: 1.75rem; line-height: 1.25; margin: 0 0 1rem; }
        p { color: #9ca3af; margin: 0 0 1.5rem; }
        a { color: #00d1b2; }
    </style>
</head>
<body>
    <main>
        <p>503</p>
        <h1>O site está com muito acesso agora.</h1>
        <p>Tente de novo em um minuto. Se a página continuar fora do ar, me avise pelo
            <a href="https://github.com/oGabrielSilva">GitHub</a>.</p>
        <a href="{{ url()->current() }}">Tentar de novo</a>
    </main>
</body>
</html>
