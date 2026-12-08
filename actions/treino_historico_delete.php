<?php
session_start();
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../helpers/csrf.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$GLOBALS['__json_body'] = is_array($input) ? $input : null;

$usuario = exigirLogin();

if (empty($input['data'])) {
    echo json_encode(['success' => false, 'message' => 'Dados inválidos']);
    exit;
}

validarCsrf(true);

// Lógica inteligente de ID:
// Se vier 'aluno_id' no JSON (Admin/Coach deletando), usa ele.
// Se não, usa o ID da sessão (Aluno se deletando).
$target_id = isset($input['aluno_id']) && !empty($input['aluno_id']) ? (int) $input['aluno_id'] : (int) $_SESSION['user_id'];

// Só admin, o coach dono do aluno, ou o próprio aluno podem apagar
exigirAluno($target_id);

try {
    $stmt = $pdo->prepare("DELETE FROM treino_historico WHERE aluno_id = ? AND data_treino = ?");
    $stmt->execute([$target_id, $input['data']]);
    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>