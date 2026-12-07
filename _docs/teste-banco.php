<?php
/**
 * ============================================================================
 *  _docs/teste-banco.php — Verificação do ambiente local
 * ============================================================================
 *
 *  PARA QUE SERVE
 *    Descobrir, em 5 segundos, por que o login não entra no localhost:
 *      - versão do PHP (a causa do "Notice: Array to string conversion")
 *      - se o MySQL do Vertrigo está ligado
 *      - qual senha do root funciona ('', 'vertrigo' ou outra)
 *      - se o banco ryancoach_saas existe e se tem a tabela usuarios
 *
 *  COMO USAR
 *    http://localhost/RyanCoach_SAAS/_docs/teste-banco.php
 *
 *  SEGURANÇA
 *    Só roda em ambiente local (localhost / .local / .test / .dev).
 *    Em qualquer outro host devolve 404, como o diagnostico.php.
 * ============================================================================
 */

require_once __DIR__ . '/../helpers/flags.php';
require_once __DIR__ . '/../helpers/config-verificacao.php';

if (!eh_ambiente_de_desenvolvimento()) {
    http_response_code(404);
    exit('Not found');
}

$ambiente = ambiente_atual();
$hostname = ambiente_hostname();

$info = verificar_banco_local('localhost', 'ryancoach_saas', 'root', array('', 'vertrigo'));
$credenciais_existem = is_file(__DIR__ . '/../config/credentials.php');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teste de banco — localhost</title>
    <style>
        body { font-family: -apple-system, Segoe UI, Roboto, sans-serif; background:#0f0f0f; color:#eee; padding:24px; line-height:1.5; }
        h1 { font-size:1.3rem; color:#FFBA42; margin-bottom:4px; }
        .sub { color:#888; font-size:.85rem; margin-bottom:24px; }
        .card { background:#1a1a1a; border:1px solid #2a2a2a; border-radius:12px; padding:18px; margin-bottom:16px; }
        h2 { font-size:1rem; margin:0 0 12px; color:#ccc; }
        .row { display:flex; justify-content:space-between; gap:16px; padding:7px 0; border-bottom:1px solid #262626; font-size:.9rem; }
        .row:last-child { border-bottom:none; }
        .k { color:#999; }
        .v { font-weight:700; text-align:right; }
        .ok   { color:#4ade80; }
        .err  { color:#f87171; }
        .warn { color:#fbbf24; }
        pre { background:#000; padding:12px; border-radius:8px; overflow-x:auto; font-size:.8rem; color:#f87171; white-space:pre-wrap; }
        .big { font-size:1.05rem; padding:16px; border-radius:10px; text-align:center; font-weight:700; }
        .big.ok  { background:rgba(74,222,128,.12); border:1px solid #4ade80; color:#4ade80; }
        .big.err { background:rgba(248,113,113,.12); border:1px solid #f87171; color:#f87171; }
        code { background:#000; padding:2px 6px; border-radius:4px; font-size:.85em; }
        a { color:#FFBA42; }
    </style>
</head>
<body>

<h1>Teste do ambiente local</h1>
<p class="sub"><?= htmlspecialchars($hostname) ?> · ambiente: <strong><?= htmlspecialchars($ambiente) ?></strong></p>

<?php if ($info['conectado']): ?>
    <div class="big ok">BANCO CONECTADO ✓</div>
<?php else: ?>
    <div class="big err">NÃO CONECTOU ✗</div>
<?php endif; ?>

<div class="card">
    <h2>PHP</h2>
    <div class="row"><span class="k">Versão</span>
        <span class="v <?= version_compare(PHP_VERSION, '7.3.0', '>=') ? 'ok' : 'warn' ?>">
            <?= htmlspecialchars(PHP_VERSION) ?>
            <?= version_compare(PHP_VERSION, '7.3.0', '>=') ? '' : ' (antigo — o array de cookie não existe aqui)' ?>
        </span></div>
    <div class="row"><span class="k">Aceita array em <code>session_set_cookie_params()</code></span>
        <span class="v <?= version_compare(PHP_VERSION, '7.3.0', '>=') ? 'ok' : 'err' ?>">
            <?= version_compare(PHP_VERSION, '7.3.0', '>=') ? 'SIM' : 'NÃO (o código já contorna isso)' ?>
        </span></div>
</div>

<div class="card">
    <h2>Banco local</h2>
    <div class="row"><span class="k">Host</span><span class="v"><?= htmlspecialchars($info['host']) ?></span></div>
    <div class="row"><span class="k">Banco</span><span class="v"><?= htmlspecialchars($info['dbname']) ?></span></div>
    <div class="row"><span class="k">Usuário</span><span class="v"><?= htmlspecialchars($info['user']) ?></span></div>
    <div class="row"><span class="k">Senha que funcionou</span>
        <span class="v <?= $info['senha_ok'] !== null ? 'ok' : 'err' ?>">
            <?= $info['senha_ok'] === null ? 'nenhuma' : ($info['senha_ok'] === '' ? "vazia ('')" : "'" . htmlspecialchars($info['senha_ok']) . "'") ?>
        </span></div>
    <div class="row"><span class="k">Tabela <code>usuarios</code></span>
        <span class="v <?= $info['tem_tabela_usuarios'] ? 'ok' : 'err' ?>">
            <?= $info['tem_tabela_usuarios'] ? 'existe' : 'NÃO EXISTE — falta importar o .sql' ?>
        </span></div>
    <div class="row"><span class="k">Usuários cadastrados</span>
        <span class="v"><?= $info['conectado'] ? (int) $info['total_usuarios'] : '—' ?></span></div>
</div>

<div class="card">
    <h2>Arquivos de configuração</h2>
    <div class="row"><span class="k"><code>config/credentials.php</code></span>
        <span class="v <?= $credenciais_existem ? 'ok' : 'warn' ?>">
            <?= $credenciais_existem ? 'existe' : 'não existe (usa o padrão do Vertrigo)' ?>
        </span></div>
</div>

<?php if (!$info['conectado'] && $info['erro']): ?>
    <div class="card">
        <h2>Erro do MySQL</h2>
        <pre><?= htmlspecialchars($info['erro']) ?></pre>
        <?php if (stripos($info['erro'], 'Unknown database') !== false): ?>
            <p style="font-size:.9rem;color:#fbbf24">
                <strong>O banco <code>ryancoach_saas</code> não existe.</strong><br>
                Abra o phpMyAdmin (<code>http://localhost/phpmyadmin/</code>), crie um banco
                chamado <code>ryancoach_saas</code> e importe o arquivo <code>.sql</code> do seu backup.
            </p>
        <?php elseif (stripos($info['erro'], 'Access denied') !== false): ?>
            <p style="font-size:.9rem;color:#fbbf24">
                <strong>Senha do root errada.</strong><br>
                Abra o <code>config/credentials.example.php</code>, copie para
                <code>config/credentials.php</code> e coloque a senha certa no bloco
                <code>'local'</code>. Ou me diga qual é a senha e eu ajusto.
            </p>
        <?php elseif (stripos($info['erro'], 'Connection refused') !== false || stripos($info['erro'], 'No such host') !== false): ?>
            <p style="font-size:.9rem;color:#fbbf24">
                <strong>O MySQL do Vertrigo está desligado.</strong><br>
                Abra o Vertrigo e clique em <em>Start</em> no MySQL.
            </p>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="card">
    <h2>Próximo passo</h2>
    <p style="font-size:.9rem;color:#aaa;margin:0">
        Se apareceu <span class="ok">BANCO CONECTADO ✓</span> e existe a tabela
        <code>usuarios</code>, volte para o <a href="../login.php">login</a> e tente entrar.
        Se ainda falhar, o erro real agora aparece na tela do login (no localhost).
    </p>
</div>

</body>
</html>
