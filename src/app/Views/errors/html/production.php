<?php
    $incidentId = $incidentId ?? ('MZ-' . date('Ymd') . '-' . strtoupper(substr(md5((string) microtime(true)), 0, 6)));
    $code = $code ?? 500;
    $showDebug = $showDebug ?? (defined('ENVIRONMENT') && ENVIRONMENT === 'development');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Ops! Algo deu errado | Maszkot</title>
    <link rel="icon" type="image/png" href="/img/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Outfit', -apple-system, BlinkMacSystemFont, sans-serif;
            background: radial-gradient(circle at top right, #1e1b4b 0%, #0f172a 55%, #020617 100%);
            color: #f8fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .err-card {
            max-width: 580px;
            width: 100%;
            background: rgba(255, 255, 255, 0.04);
            border: 1px solid rgba(255, 255, 255, 0.12);
            border-radius: 24px;
            padding: 40px 32px;
            text-align: center;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.45);
            backdrop-filter: blur(12px);
        }
        .err-badge {
            display: inline-block;
            background: rgba(239, 68, 68, 0.16);
            color: #fca5a5;
            border: 1px solid rgba(239, 68, 68, 0.35);
            border-radius: 999px;
            padding: 6px 16px;
            font-size: 0.82rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            margin-bottom: 18px;
        }
        h1 {
            font-size: 1.9rem;
            font-weight: 800;
            margin: 0 0 12px;
            color: #ffffff;
        }
        p {
            color: #cbd5e1;
            font-size: 0.98rem;
            line-height: 1.6;
            margin: 0 0 22px;
        }
        .protocol-box {
            background: rgba(15, 23, 42, 0.65);
            border: 1px dashed rgba(148, 163, 184, 0.35);
            border-radius: 14px;
            padding: 12px 16px;
            font-size: 0.85rem;
            color: #94a3b8;
            margin-bottom: 26px;
        }
        .protocol-box strong {
            color: #e2e8f0;
            font-family: monospace;
            font-size: 0.95rem;
        }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
        }
        .btn {
            display: inline-block;
            padding: 12px 24px;
            border-radius: 999px;
            font-weight: 600;
            font-size: 0.92rem;
            text-decoration: none;
            transition: transform 0.15s ease, opacity 0.15s ease;
            cursor: pointer;
            border: none;
        }
        .btn:hover { transform: translateY(-1px); opacity: 0.94; }
        .btn-primary {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: #ffffff;
        }
        .btn-ghost {
            background: rgba(255, 255, 255, 0.08);
            color: #e2e8f0;
            border: 1px solid rgba(255, 255, 255, 0.16);
        }
        details.debug-box {
            margin-top: 28px;
            text-align: left;
            background: rgba(2, 6, 23, 0.75);
            border: 1px solid rgba(250, 204, 21, 0.3);
            border-radius: 14px;
            padding: 14px 16px;
            font-size: 0.82rem;
            color: #e2e8f0;
        }
        details.debug-box summary {
            cursor: pointer;
            font-weight: 700;
            color: #fde047;
        }
        details.debug-box pre {
            margin: 12px 0 0;
            white-space: pre-wrap;
            word-break: break-word;
            color: #94a3b8;
            font-size: 0.75rem;
            max-height: 240px;
            overflow: auto;
        }
    </style>
</head>
<body>
    <div class="err-card">
        <div style="margin-bottom: 22px;">
            <img src="/img/logo-dark-bg.png" alt="Maszkot" style="height: 36px; width: auto;">
        </div>

        <div class="err-badge">ERRO <?= (int) $code ?> • INSTABILIDADE TEMPORÁRIA</div>
        <h1>Ops! Algo inesperado aconteceu.</h1>
        <p>
            Não se preocupe — <strong>nossa equipe técnica já foi notificada automaticamente</strong> sobre este erro e está trabalhando para normalizar o quanto antes.
        </p>

        <div class="protocol-box">
            Protocolo do Incidente: <strong><?= htmlspecialchars((string) $incidentId, ENT_QUOTES, 'UTF-8') ?></strong><br>
            <span><?= date('d/m/Y H:i:s') ?></span>
        </div>

        <div class="actions">
            <a href="javascript:location.reload()" class="btn btn-primary">Tentar Novamente</a>
            <a href="/" class="btn btn-ghost">Voltar ao Início</a>
        </div>

        <?php if ($showDebug && isset($message)): ?>
            <details class="debug-box">
                <summary>Detalhes Técnicos (visível apenas em modo Development)</summary>
                <div style="margin-top: 10px;">
                    <div><strong>Exceção:</strong> <?= htmlspecialchars((string) ($exceptionClass ?? 'Error'), ENT_QUOTES, 'UTF-8') ?></div>
                    <div><strong>Mensagem:</strong> <?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></div>
                    <div><strong>Arquivo:</strong> <?= htmlspecialchars((string) ($file ?? ''), ENT_QUOTES, 'UTF-8') ?> : <?= (int) ($line ?? 0) ?></div>
                    <?php if (!empty($trace)): ?>
                        <pre><?= htmlspecialchars((string) $trace, ENT_QUOTES, 'UTF-8') ?></pre>
                    <?php endif; ?>
                </div>
            </details>
        <?php endif; ?>
    </div>
</body>
</html>
