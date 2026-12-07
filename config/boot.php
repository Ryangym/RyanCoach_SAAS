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
 *  Resolução das credenciais, nesta ordem:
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

// --- CARREGA AS CREDENCIAIS (se o arquivo existir) ---
$__credentials_path = __DIR__ . '/credentials.php';
$__credentials = null;

if (is_file($__credentials_path)) {
    $__credentials = require $__credentials_path;
    if (!is_array($__credentials)) {
        $__credentials = null;
    }
}

// --- DEFINE O AMBIENTE ---
// Pode ser forçado com a variável de ambiente APP_ENV = 'local' ou 'producao'.
$__whitelist = array('127.0.0.1', '::1', 'localhost');
$__remote_addr = $_SERVER['REMOTE_ADDR'] ?? '';
$__env_forcado = getenv('APP_ENV') ?: '';

if ($__env_forcado === 'local' || $__env_forcado === 'producao') {
    $is_dev = ($__env_forcado === 'local');
} else {
    $is_dev = in_array($__remote_addr, $__whitelist, true);
}

// --- ESCOLHE O BLOCO DE CREDENCIAIS ---
if ($__credentials !== null) {
    $__bloco = $is_dev
        ? ($__credentials['local'] ?? array())
        : ($__credentials['producao'] ?? array());

    $host     = $__bloco['host']   ?? 'localhost';
    $dbname   = $__bloco['dbname'] ?? '';
    $username = $__bloco['user']   ?? '';
    $password = $__bloco['pass']   ?? '';

    // Se o arquivo foi criado mas a senha ainda é o texto do modelo,
    // avisa no log (sem derrubar o site) e cai para as credenciais legadas.
    $__senha_placeholder = (strpos((string)$password, 'COLE_AQUI') !== false);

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
        $host     = 'localhost';
        $dbname   = 'ryancoach_saas';
        $username = 'root';
        $password = '';
    } else {
        $host     = 'localhost';
        $dbname   = 'u231438946_ryancoach_saas';
        $username = 'u231438946_ryan_admin';
        $password = '@Ry206443218';
    }
}

// --- CONSTANTES DE SEGURANÇA ---
if (!defined('CSRF_SECRET')) {
    define('CSRF_SECRET', $__credentials['csrf_secret'] ?? 'ryancoach-csrf-local-key');
}
if (!defined('CSRF_ENFORCE')) {
    define('CSRF_ENFORCE', (bool)($__credentials['csrf_enforce'] ?? true));
}

// --- CONEXÃO ---
unset($__bloco, $__credential_path, $__credentials, $__senha_placeholder, $__env_forcado, $__remote_addr, $__whitelist);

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

    // Em produção mantém o comportamento antigo (não vaza erro na tela)
    if (!$is_dev) {
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_SILENT);
    }

} catch (PDOException $e) {
    if ($is_dev) {
        die("Erro de Conexão Local: " . $e->getMessage());
    } else {
        error_log('[RyanCoach][db] ' . $e->getMessage());
        die("O sistema está passando por manutenção momentânea.");
    }
}
