<?php
/**
 * ============================================================================
 *  helpers/flags.php — Ambiente + Feature flags (sem banco de dados)
 * ============================================================================
 *
 *  Este arquivo é leve de propósito: pode ser incluído por páginas que NÃO
 *  precisam de MySQL (landing page, login, portfólio...).
 *
 *  Fornece:
 *    ambiente_atual()      -> 'local' | 'teste' | 'producao'
 *    ambiente_hostname()   -> o host que o visitante acessou
 *    feature_ligada('x')   -> true/false conforme config/features.php
 *    eh_ambiente_teste()   -> atalho
 *    eh_ambiente_local()   -> atalho
 *
 *  O config/boot.php (conexão com o banco) usa estas mesmas funções, então
 *  existe uma única fonte de verdade para a decisão de ambiente.
 * ============================================================================
 */

if (!function_exists('ambiente_hostname')) {

    /** Hostname atual, sem porta e em minúsculas (ex: "teste.ryanborges.com"). */
    function ambiente_hostname()
    {
        $host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '';
        return strtolower(preg_replace('/:\d+$/', '', (string) $host));
    }

    /** Configuração de identidade (config/app.php), carregada uma vez. */
    function app_config()
    {
        static $config = null;
        if ($config !== null) {
            return $config;
        }
        $config = array();
        $arquivo = __DIR__ . '/../config/app.php';
        if (is_file($arquivo)) {
            $carregado = require $arquivo;
            if (is_array($carregado)) {
                $config = $carregado;
            }
        }
        return $config;
    }

    /**
     * Ambiente atual. Ordem de decisão:
     *   1. variável de ambiente APP_ENV (força um valor)
     *   2. hostname: localhost/127.0.0.1 -> local
     *   3. hostname com sufixo .local/.test/.dev -> local
     *   4. hostname com prefixo teste./staging./homolog./beta. -> teste
     *   5. qualquer outro -> producao
     */
    function ambiente_atual()
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $forcado = getenv('APP_ENV') ?: '';
        if (in_array($forcado, array('local', 'teste', 'producao'), true)) {
            $cache = $forcado;
            return $cache;
        }

        $host = ambiente_hostname();

        if ($host === '') {
            $cache = 'producao';
            return $cache;
        }

        if (in_array($host, array('localhost', '127.0.0.1', '::1', '[::1]'), true)) {
            $cache = 'local';
            return $cache;
        }

        $app = app_config();

        $sufixos = $app['ambiente']['local_sufixos'] ?? array('.local', '.test', '.dev');
        foreach ((array) $sufixos as $sufixo) {
            if ($sufixo !== '' && substr($host, -strlen($sufixo)) === $sufixo) {
                $cache = 'local';
                return $cache;
            }
        }

        $padroes = $app['ambiente']['teste_padroes'] ?? array('teste.', 'staging.', 'homolog.', 'beta.');
        foreach ((array) $padroes as $prefixo) {
            if ($prefixo !== '' && strpos($host, $prefixo) === 0) {
                $cache = 'teste';
                return $cache;
            }
        }

        $cache = 'producao';
        return $cache;
    }

    /** Atalhos */
    function eh_ambiente_local()
    {
        return ambiente_atual() === 'local';
    }

    function eh_ambiente_teste()
    {
        return ambiente_atual() === 'teste';
    }

    /** Ambiente que NÃO é o dos clientes (útil para avisos na tela). */
    function eh_ambiente_de_desenvolvimento()
    {
        return ambiente_atual() !== 'producao';
    }

    // ------------------------------------------------------------------------
    //  FEATURE FLAGS
    // ------------------------------------------------------------------------

    /**
     * Flags carregadas de config/features.php com override opcional em
     * config/credentials.php (chave 'features') — este último não é
     * versionado, então permite ligar/desligar algo SEM deploy.
     */
    function feature_flags()
    {
        static $flags = null;
        if ($flags !== null) {
            return $flags;
        }

        $flags = array();

        $arquivo = __DIR__ . '/../config/features.php';
        if (is_file($arquivo)) {
            $carregado = require $arquivo;
            if (is_array($carregado)) {
                $flags = $carregado;
            }
        }

        $credenciais = __DIR__ . '/../config/credentials.php';
        if (is_file($credenciais)) {
            $cred = require $credenciais;
            if (is_array($cred) && !empty($cred['features']) && is_array($cred['features'])) {
                $flags = array_merge($flags, $cred['features']);
            }
        }

        return $flags;
    }

    /** A flag está ligada? Uso: if (feature_ligada('layout_v2')) { ... } */
    function feature_ligada($chave, $padrao = false)
    {
        $flags = feature_flags();
        return (bool) ($flags[$chave] ?? $padrao);
    }

    /** Mostra o valor atual das flags (só para o painel de desenvolvimento). */
    function feature_flags_resumo()
    {
        return feature_flags();
    }
}
