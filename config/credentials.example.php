<?php
/**
 * ============================================================================
 *  credentials.example.php — MODELO
 * ============================================================================
 *
 *  COMO USAR:
 *  1) Copie este arquivo para  config/credentials.php
 *  2) Preencha a senha real do banco em 'producao' => 'pass'
 *  3) Troque o 'csrf_secret' por um texto aleatorio e longo
 *  4) NUNCA faça commit do credentials.php (ele já está no .gitignore)
 *
 *  IMPORTANTE: no Hostinger, crie o arquivo direto pelo Gerenciador de Arquivos
 *  (public_html/config/credentials.php), porque ele não vai pelo Git.
 *
 *  Se o arquivo não existir, o sistema usa as credenciais antigas que estão
 *  no código (modo compatibilidade) e registra um aviso no log de erros.
 */

return [

    // Usado quando o acesso vem de localhost (desenvolvimento)
    'local' => [
        'host'   => 'localhost',
        'dbname' => 'ryancoach_saas',
        'user'   => 'root',
        'pass'   => '',
    ],

    // Usado quando o acesso vem de fora (produção / Hostinger)
    'producao' => [
        'host'   => 'localhost',
        'dbname' => 'u231438946_ryancoach_saas',
        'user'   => 'u231438946_ryan_admin',
        'pass'   => 'COLE_AQUI_A_SENHA_NOVA_DO_BANCO',
    ],

    // Chave usada na proteção CSRF dos formulários.
    // Gere uma nova assim que puder (qualquer texto longo e aleatório).
    'csrf_secret' => 'troque-este-token-por-um-texto-aleatorio-bem-longo',

    // Deixe true. Só mude para false se precisar desativar a proteção CSRF
    // temporariamente para um teste.
    'csrf_enforce' => true,
];
