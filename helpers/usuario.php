<?php
/**
 * ============================================================================
 *  usuario.php — dados do usuário logado, consultados uma vez por requisição
 * ============================================================================
 *
 *  Antes, cada tela que precisava saber o plano do aluno fazia a sua própria
 *  consulta:
 *
 *      $stmt = $pdo->prepare("SELECT plano_atual FROM usuarios WHERE id = ?");
 *
 *  Isso aparecia em 7 lugares diferentes — e cada um perguntava uma coisa só.
 *  Numa mesma página o banco era consultado várias vezes para a MESMA linha.
 *
 *  Agora existe um lugar só. A primeira chamada consulta e guarda o resultado
 *  em memória (static); as seguintes não vão ao banco.
 *
 *  Nenhuma regra mudou: o plano padrão continua sendo 'start'.
 */
if (!function_exists('dados_usuario_logado')) {

    /**
     * Linha do usuário logado (id, nome, email, foto, tipo_conta,
     * plano_atual, data_expiracao_plano, data_cadastro, pref_idioma).
     *
     * @param mixed  $pdo Conexão PDO. Se null, tenta usar a $pdo global.
     * @param mixed  $id  ID do usuário. Se null, usa $_SESSION['user_id'].
     * @param bool   $recarregar Ignora o cache (para quando o admin acabou
     *                           de alterar o plano e a tela precisa refletir).
     * @return array  Vazio se não houver usuário logado ou se ele não existir.
     */
    function dados_usuario_logado($pdo = null, $id = null, $recarregar = false)
    {
        // Guarda o resultado por conexão, para não vazar de um ambiente para outro
        static $cache = array();

        if ($pdo === null && isset($GLOBALS['pdo'])) {
            $pdo = $GLOBALS['pdo'];
        }
        if ($id === null) {
            $id = $_SESSION['user_id'] ?? null;
        }
        if (!$pdo instanceof PDO || !$id) {
            return array();
        }

        $chave = spl_object_id($pdo) . ':' . $id;
        if (!$recarregar && isset($cache[$chave])) {
            return $cache[$chave];
        }

        $stmt = $pdo->prepare(
            "SELECT id, nome, email, foto, tipo_conta, plano_atual,
                    data_expiracao_plano, data_cadastro, pref_idioma
               FROM usuarios
              WHERE id = ?"
        );
        $stmt->execute(array($id));
        $linha = $stmt->fetch(PDO::FETCH_ASSOC);

        $cache[$chave] = $linha ? $linha : array();
        return $cache[$chave];
    }

    /**
     * Plano do usuário logado: 'start' | 'pro' | 'coach'.
     * Devolve 'start' quando não houver usuário (mesmo padrão de antes).
     */
    function plano_do_usuario($pdo = null, $id = null)
    {
        $u = dados_usuario_logado($pdo, $id);
        $plano = $u['plano_atual'] ?? '';
        return $plano !== '' ? $plano : 'start';
    }
}
