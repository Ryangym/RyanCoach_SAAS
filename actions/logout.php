<?php
require_once '../includes/session.php'; // Inicia a sessão para poder destruí-la
session_unset(); // Limpa todas as variáveis
session_destroy(); // Destrói a sessão no servidor

// Remove o cookie persistente de 30 dias do navegador/App
// (o formato com array só funciona no PHP 7.3+; antes disso, usa-se o antigo)
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    if (PHP_VERSION_ID >= 70300) {
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => 'Lax',
        ]);
    } else {
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
}

// Redireciona para o login se estiver dentro do App, ou para a Home no site
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
if (stripos($ua, 'RyanCoachApp') !== false) {
    header("Location: ../login.php");
} else {
    header("Location: ../index.php");
}
exit;
