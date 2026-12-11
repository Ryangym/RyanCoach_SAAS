<?php
/**
 * ============================================================================
 *  treino_reordenar_exercicios.php — salva a nova ordem dos exercícios
 * ============================================================================
 *
 *  Recebe a lista de exercícios de UMA divisão, já na ordem em que o usuário
 *  soltou no editor, e grava o campo `ordem` (1, 2, 3...) na tabela
 *  `exercicios`. É o que faz a barra de arrastar funcionar.
 *
 *  Entrada (JSON no corpo da requisição — ou POST normal):
 *      {
 *        "divisao_id": 12,
 *        "ordem": [45, 47, 46, 50],
 *        "csrf_token": "..."
 *      }
 *
 *  Por que a divisão inteira e não dois ids (a/b):
 *    com a lista completa, um envio perdido ou uma tela antiga não deixa a
 *    numeração furada (dois exercícios com a mesma `ordem`). O banco fica
 *    sempre com 1..N consistente.
 *
 *  Os exercícios só são reordenados DENTRO da própria divisão: se vier um id
 *  que não pertence a ela, o pedido é recusado (nada é gravado).
 * ============================================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    require_once __DIR__ . '/../includes/session.php';
}

require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../helpers/csrf.php';
require_once __DIR__ . '/../helpers/auth.php';

header('Content-Type: application/json; charset=UTF-8');

// Reordenação altera dados: só por POST.
exigirPost();
exigirLogin();

// --- Lê o corpo (JSON é o formato esperado; form-urlencoded também vale) ---
$corpo = file_get_contents('php://input');
$dados = json_decode($corpo, true);
if (!is_array($dados)) {
    $dados = $_POST; // aceita POST normal como alternativa
}

// --- CSRF (token pode vir no corpo, no header ou no form) ---
$token = $dados['csrf_token'] ?? '';
if ($token === '') {
    $token = csrf_token_recebido($dados);
}
if (!csrf_valido($token)) {
    responderErro(419, 'Sua sessão expirou ou a página está desatualizada. Recarregue e tente novamente.');
}

// --- Valida a lista recebida ---
$divisao_id = (int) ($dados['divisao_id'] ?? 0);
$ordem_recebida = $dados['ordem'] ?? null;

if (!$divisao_id || !is_array($ordem_recebida) || empty($ordem_recebida)) {
    responderErro(400, 'Dados incompletos.');
}

// Só números inteiros e sem repetição
$ids = [];
foreach ($ordem_recebida as $item) {
    $id = (int) $item;
    if ($id <= 0) {
        responderErro(400, 'Lista de exercícios inválida.');
    }
    if (in_array($id, $ids, true)) {
        responderErro(400, 'Exercício repetido na lista.');
    }
    $ids[] = $id;
}

// --- Permissão: a divisão precisa ser de um treino que o usuário gerencia ---
exigirDonoDivisao($divisao_id);

// --- Os ids recebidos têm de ser exatamente os daquela divisão ---
$stmt = $pdo->prepare("SELECT id FROM exercicios WHERE divisao_id = ? ORDER BY id ASC");
$stmt->execute([$divisao_id]);
$ids_no_banco = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

sort($ids);
$esperados = $ids_no_banco;
sort($esperados);

if ($ids !== $esperados) {
    // Alguém adicionou/removeu exercício em outra aba, ou tentou mexer em
    // exercício de outra divisão. Pede para recarregar em vez de gravar torto.
    responderErro(409, 'A lista de exercícios mudou. Recarregue o painel e tente de novo.');
}

// --- Grava a nova ordem (uma transação: ou tudo, ou nada) ---
try {
    $pdo->beginTransaction();

    $stmt_up = $pdo->prepare("UPDATE exercicios SET ordem = ? WHERE id = ? AND divisao_id = ?");
    $posicao = 1;
    foreach ($ids as $id) {
        $stmt_up->execute([$posicao, $id, $divisao_id]);
        $posicao++;
    }

    $pdo->commit();

    // Relê do banco: se o UPDATE não pegou (coluna inexistente, trigger,
    // etc.), a resposta mostra a ordem REAL gravada, não a que enviamos.
    $stmt_conf = $pdo->prepare(
        "SELECT id, ordem FROM exercicios WHERE divisao_id = ? ORDER BY ordem ASC, id ASC"
    );
    $stmt_conf->execute([$divisao_id]);
    $confirmado = $stmt_conf->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'status'     => 'success',
        'message'    => 'Ordem atualizada!',
        'divisao_id' => $divisao_id,
        'enviada'    => $ids,
        'gravada'    => $confirmado,
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[RyanCoach][treino_reordenar_exercicios] ' . $e->getMessage());
    responderErro(500, 'Não foi possível salvar a nova ordem.');
}
