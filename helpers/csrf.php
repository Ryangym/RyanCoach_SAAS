<?php
/**
 * ============================================================================
 *  helpers/csrf.php — Proteção contra CSRF
 * ============================================================================
 *  O que é: impede que outro site (ou um link malicioso) dispare ações em
 *  nome de um usuário logado.
 *
 *  COMO USAR nos formulários:
 *
 *      <form method="POST" action="...">
 *          <?= csrf_field() ?>
 *          ...
 *
 *  Nos arquivos de action:
 *
 *      require_once __DIR__ . '/../helpers/csrf.php';
 *      validarCsrf();                 // POST normal
 *      validarCsrf(true);             // aceita também token no header X-CSRF-Token
 *
 *  Requisições GET não são validadas (a maioria são só leitura).
 * ============================================================================
 */

if (!function_exists('csrf_token')) {

    /**
     * Gera (uma vez por sessão) e devolve o token atual.
     *
     * ATENÇÃO — não volte a exigir sessão ATIVA aqui.
     *
     * As telas carregadas por ajax (get_admin_conteudo.php, get_conteudo.php e
     * get_coach_conteudo.php) fazem session_write_close() no topo, para soltar
     * o arquivo de sessão enquanto consultam o banco. Depois disso o
     * session_status() vira PHP_SESSION_NONE, mas $_SESSION continua legível em
     * memória — é o que basta para montar o <form>.
     *
     * Antes esta função devolvia '' nesse estado, então csrf_field() saía vazio
     * e TODO formulário dessas telas era enviado sem token. O action recusava
     * com 419 ("Sua sessão expirou...") e recarregar a página não resolvia,
     * porque o formulário nascia sem o campo. Era o erro ao salvar o
     * vencimento do plano em Admin > Alunos.
     */
    function csrf_token()
    {
        // Sessão iniciada? $_SESSION existe mesmo depois do session_write_close().
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            return '';
        }

        // Token já calculado nesta requisição? Devolve o mesmo.
        // Isto garante que o <form> e o <meta name="csrf-token"> (usado pelo
        // window.CSRF_TOKEN) recebam SEMPRE o mesmo valor, mesmo quando a
        // sessão já foi fechada e o valor não pode mais ser gravado no arquivo.
        $memo = csrf_token_memo();
        if ($memo !== null) {
            return $memo;
        }

        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            try {
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            } catch (Exception $e) {
                // Fallback improvável (PHP sem CSPRNG)
                $_SESSION['csrf_token'] = hash('sha256', uniqid((string) mt_rand(), true) . __FILE__);
            }
        }

        csrf_token_memo($_SESSION['csrf_token']);
        return $_SESSION['csrf_token'];
    }

    /**
     * Guarda o token em memória para a requisição atual.
     * Sem argumento: devolve o que está guardado (ou null).
     * Com argumento: guarda.
     */
    function csrf_token_memo($valor = null)
    {
        static $guardado = null;

        if ($valor !== null) {
            $guardado = (string) $valor;
            return $guardado;
        }

        return $guardado;
    }

    /** Campo hidden pronto para colocar dentro do <form>. */
    function csrf_field()
    {
        $token = csrf_token();
        if ($token === '') {
            return '';
        }
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($token, ENT_QUOTES, 'UTF-8') . '">';
    }

    /** Confere se o token recebido é válido. */
    function csrf_valido($token)
    {
        if (empty($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    /**
     * Token vindo do corpo da requisição (form, JSON ou header).
     * Aceita: $_POST['csrf_token'], header X-CSRF-Token, ou campo dentro de JSON.
     */
    function csrf_token_recebido(&$dados_json = null)
    {
        if (!empty($_POST['csrf_token'])) {
            return (string) $_POST['csrf_token'];
        }

        if (!empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            return (string) $_SERVER['HTTP_X_CSRF_TOKEN'];
        }

        if (is_array($dados_json) && !empty($dados_json['csrf_token'])) {
            return (string) $dados_json['csrf_token'];
        }

        return '';
    }

    /**
     * Valida o token. Encerra com 419 se inválido.
     *
     * @param bool $aceitar_header Quando true, também tenta ler o token de um
     *                             corpo JSON já decodificado ($GLOBALS['__json_body']).
     */
    function validarCsrf($aceitar_header = false)
    {
        // Só valida POST (GET continua livre para não quebrar navegação)
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            return true;
        }

        // Permite desligar via config/credentials.php (emergência)
        if (defined('CSRF_ENFORCE') && CSRF_ENFORCE === false) {
            return true;
        }

        $dados = $aceitar_header && isset($GLOBALS['__json_body']) ? $GLOBALS['__json_body'] : null;
        $token = csrf_token_recebido($dados);

        if (!csrf_valido($token)) {
            require_once __DIR__ . '/auth.php';
            responderErro(419, 'Sua sessão expirou ou a página está desatualizada. Recarregue e tente novamente.');
        }

        return true;
    }
}
