<?php
/**
 * ============================================================================
 *  diagnostico.php — "Em que versão eu estou?"
 * ============================================================================
 *  Abra no navegador:
 *      http://localhost/ryancoach/_docs/diagnostico.php
 *
 *  Ele mostra: versão do PHP, branch atual do Git, código em que você está,
 *  ambiente detectado e o estado das flags.
 *
 *  Em produção (clientes) mostra apenas "página indisponível".
 * ============================================================================
 */

require_once __DIR__ . '/../helpers/flags.php';

$ambiente = ambiente_atual();

// Em produção não mostra nada além de "indisponível"
if ($ambiente === 'producao') {
    http_response_code(404);
    exit('Página indisponível.');
}

// ---------------------------------------------------------------------------
//  COLETA
// ---------------------------------------------------------------------------
$raiz = dirname(__DIR__);

function ler_branch($raiz)
{
    $head = $raiz . '/.git/HEAD';
    if (!is_file($head)) {
        return '(repositório .git não encontrado nesta pasta)';
    }
    $conteudo = trim((string) @file_get_contents($head));
    if (strpos($conteudo, 'ref: refs/heads/') === 0) {
        return substr($conteudo, strlen('ref: refs/heads/'));
    }
    return 'destacado em ' . substr($conteudo, 0, 8);
}

function ler_ultimo_commit($raiz)
{
    $log = $raiz . '/.git/logs/HEAD';
    if (!is_file($log)) {
        return '(não disponível)';
    }
    $linhas = @file($log, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!$linhas) {
        return '(não disponível)';
    }
    $ultima = end($linhas);
    if (preg_match('/\s([0-9a-f]{7,40})\s([^\n]*)$/', $ultima, $m)) {
        return substr($m[1], 0, 7) . ' — ' . substr($m[2], 0, 60);
    }
    return '(não disponível)';
}

$branch          = ler_branch($raiz);
$ultimo_commit   = ler_ultimo_commit($raiz);
$php_versao      = PHP_VERSION;
$php_ok          = version_compare(PHP_VERSION, '7.4.0', '>=');
$host            = ambiente_hostname();

// O código novo está no disco?
$index         = (string) @file_get_contents($raiz . '/index.php');
$tem_faixa     = (strpos($index, 'faixa-ambiente') !== false);
$flags_file    = is_file($raiz . '/helpers/flags.php');
$layout_v2     = feature_ligada('layout_v2');
$flags         = feature_flags_resumo();

// --- IDENTIDADE / NOME DA MARCA NESTE AMBIENTE ---
$nome_atual       = nome_app();
$nome_novo_ativo  = usar_nome_novo();
$identidade_modo  = $flags['nova_identidade'] ?? false;
$manifest_em_uso  = $nome_novo_ativo ? 'manifest-atletamacro.json' : 'manifest.json';
$manifest_existe  = is_file($raiz . '/' . $manifest_em_uso);
$tem_nome_legado  = (strpos($index, 'Ryan Coach') !== false);

// Banco (tenta conectar, sem derrubar a página)
$db_status = 'não testado';
try {
    require_once $raiz . '/config/boot.php';
    $q = $pdo->query('SELECT COUNT(*) FROM usuarios');
    $db_status = 'conectado — ' . (int) $q->fetchColumn() . ' usuário(s) na tabela usuarios';
} catch (Throwable $e) {
    $db_status = 'FALHOU: ' . $e->getMessage();
}

// Conexão externa (CDN de ícones e fontes)
$usa_cdn = (strpos($index, 'cdnjs.cloudflare.com') !== false);

?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Diagnóstico do ambiente</title>
<style>
    *{box-sizing:border-box}
    body{font-family:-apple-system,Segoe UI,Roboto,sans-serif;background:#101010;color:#e8e8e8;margin:0;padding:28px 16px;line-height:1.6}
    .wrap{max-width:860px;margin:0 auto}
    h1{color:#FFBA42;font-size:1.45rem;margin:0 0 6px}
    .sub{color:#777;font-size:.88rem;margin-bottom:26px}
    .card{background:#181818;border:1px solid #2a2a2a;border-radius:14px;padding:20px 24px;margin-bottom:18px}
    h2{font-size:.78rem;letter-spacing:.14em;text-transform:uppercase;color:#FFBA42;margin:0 0 14px}
    .row{display:flex;justify-content:space-between;gap:18px;padding:9px 0;border-bottom:1px solid #232323;font-size:.92rem}
    .row:last-child{border-bottom:none}
    .row .k{color:#8a8a8a}
    .row .v{text-align:right;font-weight:600;word-break:break-word}
    .ok{color:#2ecc71}
    .err{color:#ff5a5a}
    .warn{color:#ffb020}
    code{background:#0d0d0d;color:#ffd479;padding:2px 7px;border-radius:4px;font-size:.86em}
    pre{background:#0d0d0d;border:1px solid #2a2a2a;border-radius:9px;padding:14px;overflow-x:auto;font-size:.85rem}
    .box{border-left:4px solid #ffb020;background:rgba(255,176,32,.08);padding:14px 18px;border-radius:8px;margin:14px 0;font-size:.92rem}
    .box.green{border-left-color:#2ecc71;background:rgba(46,204,113,.08)}
    .box.red{border-left-color:#ce1111;background:rgba(206,17,17,.1)}
    .flag{display:inline-block;padding:2px 10px;border-radius:20px;font-size:.78rem;font-weight:700}
    .flag.on{background:rgba(46,204,113,.16);color:#2ecc71}
    .flag.off{background:rgba(255,255,255,.07);color:#888}
</style>
</head>
<body>
<div class="wrap">

    <h1>Diagnóstico do ambiente</h1>
    <div class="sub">Aberta apenas em ambiente local/teste. Esta página não é exibida em produção.</div>

    <div class="card">
        <h2>Onde você está</h2>
        <div class="row"><span class="k">Host acessado</span><span class="v"><code><?= htmlspecialchars($host) ?></code></span></div>
        <div class="row"><span class="k">Ambiente detectado</span><span class="v"><?= htmlspecialchars($ambiente) ?></span></div>
        <div class="row"><span class="k">Branch do Git</span><span class="v"><?= htmlspecialchars($branch) ?></span></div>
        <div class="row"><span class="k">Último evento no Git</span><span class="v" style="font-weight:400;font-size:.85rem"><?= htmlspecialchars($ultimo_commit) ?></span></div>
        <div class="row"><span class="k">Pasta do projeto</span><span class="v" style="font-weight:400;font-size:.85rem"><?= htmlspecialchars($raiz) ?></span></div>
    </div>

    <div class="card">
        <h2>Código novo já está no disco?</h2>
        <div class="row"><span class="k">index.php ainda tem nome fixo "Ryan Coach" no HTML</span>
            <span class="v <?= $tem_nome_legado ? 'err' : 'ok' ?>"><?= $tem_nome_legado ? 'SIM (deveria usar nome_app())' : 'NÃO (usa o nome dinâmico)' ?></span></div>
        <div class="row"><span class="k">index.php contém a faixa de ambiente</span>
            <span class="v <?= $tem_faixa ? 'ok' : 'err' ?>"><?= $tem_faixa ? 'SIM' : 'NÃO' ?></span></div>
        <div class="row"><span class="k">helpers/flags.php existe</span>
            <span class="v <?= $flags_file ? 'ok' : 'err' ?>"><?= $flags_file ? 'SIM' : 'NÃO' ?></span></div>
        <div class="row"><span class="k">Flag <code>layout_v2</code> (visual novo ligado)</span>
            <span class="v"><span class="flag <?= $layout_v2 ? 'on' : 'off' ?>"><?= $layout_v2 ? 'LIGADA' : 'DESLIGADA' ?></span></span></div>
    </div>

    <div class="card">
        <h2>Identidade / Nome da marca</h2>
        <div class="row"><span class="k">Nome exibido NESTE ambiente</span>
            <span class="v ok" style="font-size:1rem"><?= htmlspecialchars($nome_atual) ?></span></div>
        <div class="row"><span class="k">Flag <code>nova_identidade</code></span>
            <span class="v"><code><?= htmlspecialchars(var_export($identidade_modo, true)) ?></code></span></div>
        <div class="row"><span class="k">Usando o nome novo (AtletaMacro)?</span>
            <span class="v"><span class="flag <?= $nome_novo_ativo ? 'on' : 'off' ?>"><?= $nome_novo_ativo ? 'SIM' : 'NÃO (nome antigo)' ?></span></span></div>
        <div class="row"><span class="k">Manifest do PWA em uso</span>
            <span class="v <?= $manifest_existe ? 'ok' : 'err' ?>"><code><?= htmlspecialchars($manifest_em_uso) ?></code><?= $manifest_existe ? '' : ' — ARQUIVO NÃO EXISTE' ?></span></div>
        <div class="row"><span class="k">Nome no manifest</span>
            <span class="v" style="font-weight:400;font-size:.85rem"><?php
                $mf = @json_decode((string) @file_get_contents($raiz . '/' . $manifest_em_uso), true);
                echo htmlspecialchars(($mf['name'] ?? '—') . ' / ' . ($mf['short_name'] ?? '—'));
                unset($mf);
            ?></span></div>
    </div>

    <div class="card">
        <h2>Servidor</h2>
        <div class="row"><span class="k">Versão do PHP</span>
            <span class="v <?= $php_ok ? 'ok' : 'err' ?>"><?= htmlspecialchars($php_versao) ?><?= $php_ok ? '' : '  (precisa ser 7.4 ou maior)' ?></span></div>
        <div class="row"><span class="k">Banco de dados</span>
            <span class="v <?= strpos($db_status, 'FALHOU') === 0 ? 'err' : 'ok' ?>" style="font-weight:400;font-size:.85rem"><?= htmlspecialchars($db_status) ?></span></div>
        <div class="row"><span class="k">Fontes/ícones vêm de CDN externa</span>
            <span class="v <?= $usa_cdn ? 'warn' : 'ok' ?>"><?= $usa_cdn ? 'SIM (precisa de internet)' : 'NÃO' ?></span></div>
    </div>

    <div class="card">
        <h2>Todas as flags</h2>
        <?php foreach ($flags as $nome => $valor): ?>
            <div class="row">
                <span class="k"><code><?= htmlspecialchars($nome) ?></code></span>
                <span class="v"><span class="flag <?= $valor ? 'on' : 'off' ?>"><?= $valor ? 'ligada' : 'desligada' ?></span></span>
            </div>
        <?php endforeach; ?>
    </div>



    <?php if ($usa_cdn): ?>
        <div class="box">
            <strong>Ícones e fontes vêm de CDN.</strong><br>
            Sem internet, os ícones (Font Awesome) e as fontes do Google não carregam e o
            layout parece “quebrado”. Isso é esperado nesta fase — resolveremos na etapa de fluidez.
        </div>
    <?php endif; ?>

    <div class="card">
        <h2>Se precisar de ajuda</h2>
        <p style="font-size:.9rem;color:#999;margin:0">
            Me mande uma captura desta página. Com essas informações consigo identificar
            o problema sem precisar adivinhar.
        </p>
    </div>

</div>
</body>
</html>
