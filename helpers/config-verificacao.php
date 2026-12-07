<?php
/**
 * ============================================================================
 *  helpers/config-verificacao.php — Testa a conexão com o MySQL
 * ============================================================================
 *
 *  Usado por _docs/teste-banco.php para descobrir qual senha do root funciona
 *  e se o banco foi importado. Não abre conexão global nem altera nada:
 *  cada tentativa é uma conexão isolada, descartada no fim da função.
 *
 *  Não depende de config/boot.php de propósito — se o boot estivesse com
 *  problema, o teste não conseguiria nem rodar para mostrar o problema.
 * ============================================================================
 */

if (!function_exists('verificar_banco_local')) {

    /**
     * Tenta conectar com uma lista de senhas e devolve o que descobriu.
     *
     * @param string $host
     * @param string $dbname
     * @param string $user
     * @param array  $senhas  Senhas a tentar, na ordem
     * @return array
     */
    function verificar_banco_local($host, $dbname, $user, array $senhas = array('', 'vertrigo'))
    {
        $resultado = array(
            'host'                 => $host,
            'dbname'               => $dbname,
            'user'                 => $user,
            'conectado'            => false,
            'senha_ok'             => null,
            'erro'                 => null,
            'tem_tabela_usuarios'  => false,
            'total_usuarios'       => 0,
            'tabelas'              => array(),
        );

        if (!extension_loaded('pdo_mysql')) {
            $resultado['erro'] = 'A extensão pdo_mysql não está ligada no php.ini. '
                . 'No Vertrigo: menu -> PHP -> Extensions -> marque php_pdo_mysql.';
            return $resultado;
        }

        $dsn = 'mysql:host=' . $host . ';dbname=' . $dbname . ';charset=utf8mb4';
        $opcoes = array(
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 5,
        );

        foreach ($senhas as $senha) {
            try {
                $pdo = new PDO($dsn, $user, $senha, $opcoes);

                $resultado['conectado'] = true;
                $resultado['senha_ok']  = $senha;

                $tabelas = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
                $resultado['tabelas'] = $tabelas;

                if (in_array('usuarios', $tabelas, true)) {
                    $resultado['tem_tabela_usuarios'] = true;
                    $resultado['total_usuarios'] = (int) $pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
                }

                $pdo = null;
                return $resultado;

            } catch (PDOException $e) {
                $resultado['erro'] = $e->getMessage();

                // Só vale tentar a próxima senha se o erro for de credencial.
                // Banco inexistente / MySQL desligado não mudam com outra senha.
                if (stripos($e->getMessage(), 'Access denied') === false) {
                    break;
                }
            }
        }

        return $resultado;
    }
}
