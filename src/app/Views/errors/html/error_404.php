<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Página não encontrada (404) | Maszkot</title>
    <link rel="icon" type="image/png" href="/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Outfit', -apple-system, BlinkMacSystemFont, sans-serif;
            background: radial-gradient(circle at top left, #1e1b4b 0%, #0f172a 55%, #020617 100%);
            color: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .err-card {
            max-width: 520px;
            width: 100%;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 24px;
            padding: 40px 32px;
            text-align: center;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.45);
        }
        .err-code {
            font-size: 4rem;
            font-weight: 800;
            line-height: 1;
            margin: 8px 0;
            background: linear-gradient(135deg, #818cf8 0%, #f472b6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        h1 { font-size: 1.5rem; margin: 0 0 10px; color: #fff; }
        p { color: #cbd5e1; font-size: 0.95rem; line-height: 1.6; margin: 0 0 24px; }
        .actions { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
        .btn {
            display: inline-block;
            padding: 11px 22px;
            border-radius: 999px;
            font-weight: 600;
            font-size: 0.9rem;
            text-decoration: none;
        }
        .btn-primary { background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%); color: #fff; }
        .btn-ghost { background: rgba(255,255,255,0.08); color: #e2e8f0; border: 1px solid rgba(255,255,255,0.16); }
    </style>
</head>
<body>
    <div class="err-card">
        <div style="margin-bottom: 16px;">
            <img src="/img/logo-dark-bg.png" alt="Maszkot" style="height: 34px; width: auto;">
        </div>
        <div class="err-code">404</div>
        <h1>Página ou estabelecimento não encontrado</h1>
        <p>O link que você tentou acessar não existe, foi movido ou o estabelecimento está temporariamente inativo.</p>
        <div class="actions">
            <a href="/" class="btn btn-primary">Ir para o Início</a>
            <a href="/mapa" class="btn btn-ghost">Explorar Mapa de Parceiros</a>
        </div>
    </div>
</body>
</html>
