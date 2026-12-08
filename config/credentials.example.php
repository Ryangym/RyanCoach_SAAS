<?php
/**
 * ============================================================================
 *  credentials.example.php — MODELO (pode ficar no Git, não tem segredo)
 * ============================================================================
 *
 *  COMO USAR (Vertrigo / ambiente local):
 *    1) Copie este arquivo para  config/credentials.php
 *    2) Preencha o bloco 'local' com os dados do seu MySQL do Vertrigo
 *    3) NUNCA faça commit do credentials.php (ele está no .gitignore)
 *
 *  NO SERVIDOR (Hostinger):
 *    Crie o arquivo direto pelo Gerenciador de Arquivos, em
 *    public_html/config/credentials.php e public_html/teste/config/credentials.php
 *
 *  O ambiente é escolhido pelo hostname acessado (ver config/boot.php):
 *    localhost / 127.0.0.1  -> bloco 'local'
 *    teste.seudominio.com   -> bloco 'teste'
 *    seu dominio principal  -> bloco 'producao'
 */

return [

    // ---------------- VERTRIGO / XAMPP / WAMP (seu PC) ----------------
    'local' => [
        'host'   => 'localhost',
        'dbname' => 'ryancoach_saas',   // nome do banco que você importa no Vertrigo
        'user'   => 'root',
        'pass'   => '',                 // no Vertrigo o root normalmente não tem senha
    ],

    // ---------------- SUBDOMÍNIO DE TESTE (se usar) ----------------
    // ⚠️ Use os nomes EXATOS que aparecem em hPanel > Bancos de Dados.
    // Um caractere errado ("test" em vez de "teste") derruba a conexão e a
    // tela de login responde "Erro de conexão com o servidor" — que é uma
    // mensagem enganosa, porque o problema está no banco, não na internet.
    'teste' => [
        'host'   => 'localhost',
        'dbname' => 'u231438946_test',
        'user'   => 'u231438946_ryan_teste',
        'pass'   => '',
    ],

    // ---------------- PRODUÇÃO (Hostinger) ----------------
    'producao' => [
        'host'   => 'localhost',
        'dbname' => 'u231438946_ryancoach_saas',
        'user'   => 'u231438946_ryan_admin',
        'pass'   => 'COLE_AQUI_A_SENHA_DO_BANCO',
    ],

    // ---------------- SEGURANÇA ----------------
    'csrf_secret'  => 'troque-por-um-texto-aleatorio-bem-longo',
    'csrf_enforce' => true,

    // ---------------- FEATURE FLAGS SEM DEPLOY ----------------
    // Tem prioridade sobre config/features.php
    // 'features' => [
    //     'layout_v2'      => true,
    //     'nova_identidade' => true,
    // ],
];
