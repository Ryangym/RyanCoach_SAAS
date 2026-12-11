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

// --- A lista recebida tem de ser exatamente a dos exercícios SOLTOS ---
// Exercícios de bi-set/tri-set ficam de fora: a ordem deles dentro do grupo é
// definida pelo agrupamento_hash, não pela coluna `ordem`. O editor mostra
// esses cards sem alça, e o JS não os envia.
// (A versão anterior comparava com TODOS os exercícios da divisão; numa
// divisão com bi-set a conta nunca fechava e todo pedido era recusado com 409
// — o painel recarregava e a ordem não mudava.)
$sql_soltos = "SELECT id FROM exercicios
                WHERE divisao_id = ?
                  AND (agrupamento_hash IS NULL OR agrupamento_hash = '')
                ORDER BY id ASC";
$stmt = $pdo->prepare($sql_soltos);
$stmt->execute([$divisao_id]);
$soltos_no_banco = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

if (empty($soltos_no_banco)) {
    responderErro(400, 'Esta divisão não tem exercícios soltos para reordenar.');
}

$recebidos = $ids;
sort($recebidos);
$esperados = $soltos_no_banco;
sort($esperados);

if ($recebidos !== $esperados) {
    // Alguém adicionou/removeu exercício em outra aba, ou a tela está velha.
    responderErro(
        409,
        'A lista de exercícios mudou. Recarregue o painel e tente de novo. '
        . '(recebidos: ' . implode(',', $recebidos) . ' | no banco: ' . implode(',', $esperados) . ')'
    );
}

// --- Grava a nova ordem (uma transação: ou tudo, ou nada) ---
try {
    $pdo->beginTransaction();

    $stmt_up = $pdo->prepare("UPDATE exercicios SET ordem = ? WHERE id = ? AND divisao_id = ? AND (agrupamento_hash IS NULL OR agrupamento_hash = '')");
    $posicao = 1;
    foreach ($ids as $id) {
        $stmt_up->execute([$posicao, $id, $divisao_id]);
        $posicao++;
    }

    $pdo->commit();

    // Relê do banco e CONFIRMA: se a ordem gravada não for a enviada, é bug e
    // a tela avisa (melhor um erro claro do que "deu certo" sem ter gravado).
    $stmt_conf = $pdo->prepare(
        "SELECT id, ordem FROM exercicios
          WHERE divisao_id = ?
            AND (agrupamento_hash IS NULL OR agrupamento_hash = '')
          ORDER BY ordem ASC, id ASC"
    );
    $stmt_conf->execute([$divisao_id]);
    $confirmado = $stmt_conf->fetchAll(PDO::FETCH_ASSOC);

    $gravada_ids = array_map('intval', array_column($confirmado, 'id'));

    if ($gravada_ids !== $ids) {
        error_log('[RyanCoach][treino_reordenar_exercicios] ordem não pegou. enviada='
            . implode(',', $ids) . ' gravada=' . implode(',', $gravada_ids));
        responderErro(
            500,
            'A ordem não foi gravada pelo banco. Enviada: ' . implode(',', $ids)
            . ' | gravada: ' . implode(',', $gravada_ids)
        );
    }

    echo json_encode([
        'status'     => 'success',
        'message'    => 'Ordem atualizada!',
        'divisao_id' => $divisao_id,
        'enviada'    => $ids,
        'gravada'    => $gravada_ids,
    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[RyanCoach][treino_reordenar_exercicios] ' . $e->getMessage());
    responderErro(500, 'Não foi possível salvar a nova ordem.');
}
