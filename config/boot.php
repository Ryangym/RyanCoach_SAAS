<?php
/**
 * ============================================================================
 *  boot.php — Configuração central + conexão com o banco
 * ============================================================================
 *
 *  Este arquivo é o ÚNICO lugar que conhece as credenciais do banco.
 *  Ele é incluído por config/db_connect.php (que por sua vez é incluído por
 *  todas as actions/ajax do sistema), então nada muda nos outros arquivos.
 *
 *  ---------------------------------------------------------------------------
 *  DETECÇÃO DE AMBIENTE (importante!)
 *  ---------------------------------------------------------------------------
 *  O ambiente é decidido pelo HOSTNAME acessado, nunca pelo IP de quem visita.
 *  Antes era pelo IP, o que fazia o subdomínio de teste usar o banco de
 *  produção — um teste podia apagar dados de aluno real.
 *
 *    Vertrigo / XAMPP (localhost)      -> 'local'      (banco ryancoach_saas)
 *    teste.seudominio.com              -> 'teste'      (banco de teste)
 *    www.seudominio.com / dominio.com  -> 'producao'   (banco real)
 *
 *  Os padrões de hostname ficam em config/app.php (chaves 'teste' e 'producao').
 *
 *  ---------------------------------------------------------------------------
 *  ORDEM DE RESOLUÇÃO DAS CREDENCIAIS
 *  ---------------------------------------------------------------------------
 *    1. config/credentials.php  (fora do Git — o ideal)
 *    2. Credenciais legadas embutidas aqui (modo compatibilidade)
 */

// --- FUSO HORÁRIO ---
// Não define se o php.ini do servidor já tiver timezone,
// evitando o aviso de depreciação no PHP 8.1+
if (!date_default_timezone_get() || date_default_timezone_get() === 'UTC') {
    @date_default_timezone_set('America/Sao_Paulo');
}

// --- FUNÇÕES DE SEGURANÇA / LIMPEZA DE INPUT ---
require_once __DIR__ . '/../helpers/security.php';

// --- CONFIGURAÇÃO GERAL DO APP (nome, marca, features) ---
$__app_config = null;
if (is_file(__DIR__ . '/app.php')) {
    $__app_config = require __DIR__ . '/app.php';
    if (!is_array($__app_config)) {
        $__app_config = null;
    }
}

// --- CARREGA AS CREDENCIAIS (se o arquivo existir) ---
$__credentials_path = __DIR__ . '/credentials.php';
$__credentials = null;

if (is_file($__credentials_path)) {
    $__credentials = require $__credentials_path;
    if (!is_array($__credentials)) {
        $__credentials = null;
    }
}

// ============================================================================
//  DETECÇÃO DE AMBIENTE PELO HOSTNAME
// ============================================================================
// A lógica fica em helpers/flags.php (leve, sem banco), para que páginas
// como a landing page possam usar a mesma decisão de ambiente.

require_once __DIR__ . '/../helpers/flags.php';

$__ambiente = ambiente_atual();
$is_dev     = ($__ambiente === 'local');
$is_teste   = ($__ambiente === 'teste');

// --- ESCOLHE O BLOCO DE CREDENCIAIS ---
if ($__credentials !== null) {
    // Credenciais específicas do ambiente; se não existirem, cai no histórico
    $__bloco = $__credentials[$__ambiente]
        ?? ($is_dev ? ($__credentials['local'] ?? array()) : ($__credentials['producao'] ?? array()));

    $host     = $__bloco['host']   ?? 'localhost';
    $dbname   = $__bloco['dbname'] ?? '';
    $username = $__bloco['user']   ?? '';
    $password = $__bloco['pass']   ?? '';

    // Se o arquivo foi criado mas a senha ainda é o texto do modelo,
    // avisa no log (sem derrubar o site) e cai para as credenciais legadas.
    $__senha_placeholder = (strpos((string) $password, 'COLE_AQUI') !== false);

    if ($__senha_placeholder || $dbname === '' || $username === '') {
        error_log('[RyanCoach][config] config/credentials.php existe mas está incompleto. Usando credenciais legadas.');
        $__credentials = null;
    }
}

if ($__credentials === null) {
    // --- MODO COMPATIBILIDADE ---
    // Mantém a plataforma no ar antes de o credentials.php ser criado.
    // Assim que o credentials.php estiver preenchido no servidor, apague este bloco.
    error_log('[RyanCoach][config] Credenciais legadas em uso. Crie config/credentials.php com a senha nova.');

    if ($is_dev) {
        // Padrão do Vertrigo / XAMPP
        $host     = 'localhost';
        $dbname   = 'ryancoach_saas';
        $username = 'root';
        $password = '';
    } elseif ($is_teste) {
        // Sem credentials.php e sem banco de teste configurado:
        // NUNCA apontar para produção. Falha de propósito, com mensagem clara.
        $host     = 'localhost';
        $dbname   = 'ryancoach_saas_teste';
        $username = 'root';
        $password = '';
    } else {
        $host     = 'localhost';
        $dbname   = 'u231438946_ryancoach_saas';
        $username = 'u231438946_ryan_admin';
        $password = '@Ry206443218';
    }
}

// --- CONSTANTES DO AMBIENTE (usadas pelos .htaccess e pelas views) ---
if (!defined('AMBIENTE')) {
    define('AMBIENTE', $__ambiente);
}
if (!defined('IS_LOCAL')) {
    define('IS_LOCAL', $is_dev);
}
if (!defined('IS_TESTE')) {
    define('IS_TESTE', $is_teste);
}

// --- CONSTANTES DE SEGURANÇA ---
if (!defined('CSRF_SECRET')) {
    define('CSRF_SECRET', $__credentials['csrf_secret'] ?? ($__app_config['csrf_secret'] ?? 'ryancoach-csrf-local-key'));
}
if (!defined('CSRF_ENFORCE')) {
    define('CSRF_ENFORCE', (bool) ($__credentials['csrf_enforce'] ?? true));
}

// --- CONEXÃO ---
unset($__bloco, $__credentials_path, $__credentials, $__senha_placeholder, $__app_config);

try {
    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_PERSISTENT         => true,
    ];

    $pdo = new PDO($dsn, $username, $password, $options);

    // Força o fuso horário no MySQL
    $pdo->exec("SET time_zone = '-03:00';");

    // Em produção/teste mantém o comportamento antigo (não vaza erro na tela).
    // No ambiente local os erros aparecem, para facilitar o desenvolvimento.
    if (!$is_dev) {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
    }

} catch (PDOException $e) {
    if ($is_dev) {
        die(
            "<h3>Erro de conexão com o banco local</h3>" .
            "<p>Verifique se o MySQL do Vertrigo está ligado e se o banco <code>" .
            htmlspecialchars($dbname, ENT_QUOTES, 'UTF-8') .
            "</code> já foi importado.</p><p><small>" .
            htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') .
            "</small></p>"
        );
    }

    error_log('[RyanCoach][db][' . $__ambiente . '] ' . $e->getMessage());

    if ($is_teste) {
        // No teste, mostra o nome do banco para facilitar o acerto da configuração
        die(
            "Ambiente de teste sem conexão com o banco <strong>" .
            htmlspecialchars($dbname, ENT_QUOTES, 'UTF-8') .
            "</strong>. Configure o bloco 'teste' em config/credentials.php."
        );
    }

    die("O sistema está passando por manutenção momentânea.");
}

// ============================================================================
//  CONSTANTES DA MARCA (para as telas usarem)
// ============================================================================
if (!defined('APP_NOME')) {
    $__app = is_file(__DIR__ . '/app.php') ? require __DIR__ . '/app.php' : array();
    // O nome efetivo vem de nome_app() (helpers/flags.php): ele já resolve
    // a troca "Ryan Coach" -> "AtletaMacro" conforme a flag nova_identidade.
    $__legado = (is_array($__app) && isset($__app['nome_legado'])) ? $__app['nome_legado'] : 'Ryan Coach';
    define('APP_NOME', function_exists('nome_app') ? nome_app() : $__legado);
    define('APP_NOME_CURTO', function_exists('nome_app_curto') ? nome_app_curto() : APP_NOME);
    define('APP_SLOGAN', $__app['slogan'] ?? '');
    define('APP_DESCRICAO', $__app['descricao'] ?? '');
    define('APP_AUTOR', $__app['autor'] ?? '');
    define('APP_WHATSAPP', $__app['whatsapp'] ?? '');
    define('APP_INSTAGRAM', $__app['instagram'] ?? '');
    define('APP_COR_PRIMARIA', $__app['cor_primaria'] ?? '#FFBA42');
    unset($__app, $__legado);
}
