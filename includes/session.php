<?php
/**
 * Sessão persistente (30 dias) compartilhada entre Site, PWA e App Android.
 */
if (session_status() === PHP_SESSION_NONE) {
    $tempo_sessao = 2592000; // 30 dias em segundos

    ini_set('session.gc_maxlifetime', (string)$tempo_sessao);
    ini_set('session.cookie_lifetime', (string)$tempo_sessao);

    $is_https = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) ||
        (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    );

    // O array só existe a partir do PHP 7.3 (é a causa do
    // "Notice: Array to string conversion" em Vertrigo antigo)
    $php_suporta_array = (PHP_VERSION_ID >= 70300);

    if ($php_suporta_array) {
        session_set_cookie_params([
            'lifetime' => $tempo_sessao,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $is_https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        // PHP 5.6 a 7.2: formato antigo, por posição
        session_set_cookie_params($tempo_sessao, '/', '', $is_https, true);
    }

    session_start();

    // Renova a validade do cookie para usuários ativos (mantém o aluno logado no App)
    if (isset($_SESSION['user_id']) && !headers_sent()) {
        if ($php_suporta_array) {
            setcookie(session_name(), session_id(), [
                'expires'  => time() + $tempo_sessao,
                'path'     => '/',
                'domain'   => '',
                'secure'   => $is_https,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
        } else {
            setcookie(session_name(), session_id(), time() + $tempo_sessao, '/', '', $is_https, true);
        }
    }
}

// ============================================================================
//  CSRF — disponível em QUALQUER página que abra sessão
// ============================================================================
//  Antes, cada arquivo precisava lembrar de fazer require do helpers/csrf.php.
//  Quando esquecia (ou carregava dentro de um case/if), o formulário quebrava
//  com "Call to undefined function csrf_field()".
//
//  Como toda página autenticada abre sessão, o helper passa a ser carregado
//  aqui. É require_once e o arquivo é idempotente, então não há risco de
//  carregar duas vezes nem de conflito com quem já carregava antes.
require_once __DIR__ . '/../helpers/csrf.php';
