<?php
// --- CONEXÃO COM O BANCO ---
// Credenciais, ambiente, fuso horário e opções do PDO ficam em config/boot.php.
// Este arquivo mantém o mesmo nome para não quebrar quem faz
// require __DIR__ . '/../config/db_connect.php'.

require_once __DIR__ . '/boot.php';

// Funções de autorização (exigirLogin, exigirDonoTreino, ...) disponíveis
// em qualquer arquivo que já carregue a conexão.
require_once __DIR__ . '/../helpers/auth.php';

// Dados do usuário logado (dados_usuario_logado / plano_do_usuario).
// Ficam aqui para não ser preciso lembrar de incluir o helper em cada tela.
require_once __DIR__ . '/../helpers/usuario.php';
