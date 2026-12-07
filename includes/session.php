<?php
/**
 * Sessão persistente (30 dias) compartilhada entre Site, PWA e App Android.
 *
 * ---------------------------------------------------------------------------
 *  COMPATIBILIDADE DE PHP (importante!)
 * ---------------------------------------------------------------------------
 *  A função session_set_cookie_params() aceita um ARRAY só a partir do PHP 7.3.
 *  Em PHP 7.2 ou anterior, passar um array gera o erro:
 *
 *      Notice: Array to string conversion in .../includes/session.php
 *
 *  e o cookie sai errado (ou não sai). Para funcionar em qualquer PHP:
 *      - PHP 7.3+  -> usa o formato novo (array), com SameSite
 *      - PHP < 7.3 -> usa o formato antigo (parâmetros na ordem) e define
 *                     o SameSite por header, na mão
 * ---------------------------------------------------------------------------
 */
if (session_status() === PHP_SESSION_NONE) {
    $tempo_sessao = 2592000; // 30 dias em segundos

    ini_set('session.gc_maxlifetime', (string) $tempo_sessao);
    ini_set('session.cookie_lifetime', (string) $tempo_sessao);

    $is_https = (
        (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
        (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443) ||
        (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    );

    // O array só existe a partir do PHP 7.3 (é por isso do erro no Vertrigo antigo)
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
        // PHP 5.6 a 7.2: formato antigo, 5 parâmetros posicionais
        session_set_cookie_params($tempo_sessao, '/', '', $is_https, true);
        // SameSite não existe como opção antes do 7.3 — aplica via header abaixo
    }

    session_start();

    // SameSite em PHP antigo: reescreve o header do cookie de sessão
    if (!$php_suporta_array && !headers_sent()) {
        $nome_cookie = session_name();
        $valor_cookie = session_id();
        $cookie = $nome_cookie . '=' . $valor_cookie
            . '; Expires=' . gmdate('D, d M Y H:i:s', time() + $tempo_sessao) . ' GMT'
            . '; Max-Age=' . $tempo_sessao
            . '; Path=/'
            . ($is_https ? '; Secure' : '')
            . '; HttpOnly'
            . '; SameSite=Lax';
        header('Set-Cookie: ' . $cookie, false);
    }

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
