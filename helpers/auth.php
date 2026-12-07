<?php
/**
 * ============================================================================
 *  helpers/auth.php
 * ============================================================================
 *  Funções de autorização compartilhadas.
 *
 *  COMO USAR em um arquivo de action:
 *
 *      require_once __DIR__ . '/../helpers/auth.php';
 *      $user = exigirLogin();            // devolve dados do usuário da sessão
 *      exigirPost();                     // bloqueia GET em ação destrutiva
 *      exigirDonoTreino($treino_id);     // 403 se o treino não for do usuário
 *
 *  Todas as funções encerram a requisição com a resposta adequada quando
 *  a checagem falha, então não é preciso tratar retorno.
 * ============================================================================
 */

/** Responde erro (JSON ou texto simples) e encerra. */
function responderErro($codigo_http, $mensagem, $json = true)
{
    if (!headers_sent()) {
        http_response_code($codigo_http);
        header('Content-Type: ' . ($json ? 'application/json; charset=UTF-8' : 'text/plain; charset=UTF-8'));
    }

    if ($json) {
        echo json_encode(['status' => 'error', 'success' => false, 'message' => $mensagem], JSON_UNESCAPED_UNICODE);
    } else {
        echo $mensagem;
    }
    exit;
}

/** A requisição veio via fetch/XHR (espera JSON)? */
function ehRequisicaoAjax()
{
    if (strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest') {
        return true;
    }
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    if (stripos($accept, 'application/json') !== false) {
        return true;
    }
    $type = $_SERVER['CONTENT_TYPE'] ?? '';
    return stripos($type, 'application/json') !== false;
}

/** Usuário da sessão atual (ou null). */
function usuarioAtual()
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }

    return [
        'id'         => (int) $_SESSION['user_id'],
        'tipo_conta' => $_SESSION['tipo_conta'] ?? 'atleta',
        'nome'       => $_SESSION['user_nome'] ?? '',
        'email'      => $_SESSION['user_email'] ?? '',
        // 'personal' é um sinônimo antigo de 'coach' usado em partes do sistema
        'eh_coach'   => in_array($_SESSION['tipo_conta'] ?? '', ['coach', 'personal'], true),
        'eh_admin'   => ($_SESSION['tipo_conta'] ?? '') === 'admin',
        'eh_atleta'  => in_array($_SESSION['tipo_conta'] ?? '', ['atleta', 'aluno'], true),
    ];
}

/** Exige sessão válida. Encerra com 401 se não houver. */
function exigirLogin()
{
    if (empty($_SESSION['user_id'])) {
        if (ehRequisicaoAjax()) {
            responderErro(401, 'Sessão expirada. Faça login novamente.');
        }
        $destino = (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/actions/') !== false) ? '../login.php' : 'login.php';
        header('Location: ' . $destino);
        exit;
    }

    return usuarioAtual();
}

/** Exige que seja admin. Encerra com 403. */
function exigirAdmin()
{
    $user = exigirLogin();
    if (!$user['eh_admin']) {
        if (ehRequisicaoAjax()) {
            responderErro(403, 'Acesso negado.');
        }
        http_response_code(403);
        exit('Acesso negado.');
    }
    return $user;
}

/** Exige que seja coach ou admin. Encerra com 403. */
function exigirCoach()
{
    $user = exigirLogin();
    if (!$user['eh_coach'] && !$user['eh_admin']) {
        if (ehRequisicaoAjax()) {
            responderErro(403, 'Acesso negado.');
        }
        http_response_code(403);
        exit('Acesso negado.');
    }
    return $user;
}

/** Exige método POST. Encerra com 405 se não for. */
function exigirPost()
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        responderErro(405, 'Método não permitido para esta ação.');
    }
}

/**
 * Verifica se o usuário pode gerenciar treinos de um aluno:
 * admin sempre pode; coach só se o aluno for dele; atleta só o próprio.
 */
function podeGerenciarAluno($aluno_id)
{
    global $pdo;
    $user = exigirLogin();

    if ($user['eh_admin']) {
        return true;
    }

    $aluno_id = (int) $aluno_id;

    if ($user['eh_atleta']) {
        return $aluno_id === $user['id'];
    }

    if ($user['eh_coach']) {
        $stmt = $pdo->prepare("SELECT coach_id FROM usuarios WHERE id = ?");
        $stmt->execute([$aluno_id]);
        $coach_do_aluno = $stmt->fetchColumn();
        return $coach_do_aluno !== false && (int) $coach_do_aluno === $user['id'];
    }

    return false;
}

/** Exige permissão sobre um aluno. Encerra com 403. */
function exigirAluno($aluno_id)
{
    if (!podeGerenciarAluno($aluno_id)) {
        responderErro(403, 'Você não tem permissão para acessar este aluno.');
    }
    return true;
}

/** Verifica permissão sobre um treino (resolve pelo aluno dono). */
function podeGerenciarTreino($treino_id)
{
    global $pdo;
    $treino_id = (int) $treino_id;
    if (!$treino_id) return false;

    $stmt = $pdo->prepare("SELECT aluno_id FROM treinos WHERE id = ?");
    $stmt->execute([$treino_id]);
    $aluno_id = $stmt->fetchColumn();

    if ($aluno_id === false) return false;

    return podeGerenciarAluno($aluno_id);
}

/** Exige permissão sobre um treino. Encerra com 403. */
function exigirDonoTreino($treino_id)
{
    if (!podeGerenciarTreino($treino_id)) {
        responderErro(403, 'Você não tem permissão para alterar este treino.');
    }
    return true;
}

/** Exige permissão sobre uma divisão (resolve treino → aluno). */
function exigirDonoDivisao($divisao_id)
{
    global $pdo;
    $divisao_id = (int) $divisao_id;
    if (!$divisao_id) {
        responderErro(400, 'Divisão inválida.');
    }

    $stmt = $pdo->prepare("SELECT treino_id FROM treino_divisoes WHERE id = ?");
    $stmt->execute([$divisao_id]);
    $treino_id = $stmt->fetchColumn();

    if ($treino_id === false) {
        responderErro(404, 'Divisão não encontrada.');
    }

    return exigirDonoTreino($treino_id);
}

/** Exige permissão sobre um exercício (resolve divisão → treino → aluno). */
function exigirDonoExercicio($exercicio_id)
{
    global $pdo;
    $exercicio_id = (int) $exercicio_id;
    if (!$exercicio_id) {
        responderErro(400, 'Exercício inválido.');
    }

    $stmt = $pdo->prepare("SELECT divisao_id FROM exercicios WHERE id = ?");
    $stmt->execute([$exercicio_id]);
    $divisao_id = $stmt->fetchColumn();

    if ($divisao_id === false) {
        responderErro(404, 'Exercício não encontrado.');
    }

    return exigirDonoDivisao($divisao_id);
}

/** Exige permissão sobre uma avaliação (admin, coach dono do aluno, ou o próprio aluno). */
function exigirDonoAvaliacao($avaliacao_id)
{
    global $pdo;
    $avaliacao_id = (int) $avaliacao_id;

    $stmt = $pdo->prepare("SELECT aluno_id FROM avaliacoes WHERE id = ?");
    $stmt->execute([$avaliacao_id]);
    $aluno_id = $stmt->fetchColumn();

    if ($aluno_id === false) {
        responderErro(404, 'Avaliação não encontrada.');
    }

    return exigirAluno($aluno_id);
}

/** Exige permissão sobre uma dieta (pelo aluno dono). */
function exigirDonoDieta($aluno_id)
{
    return exigirAluno($aluno_id);
}

/* ==========================================================================
 *  Resolução de dono para os itens de dieta
 * ========================================================================== */

/** Devolve o aluno dono de uma dieta (ou false). */
function alunoDonoDieta($dieta_id)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT aluno_id FROM dietas WHERE id = ?");
    $stmt->execute([(int) $dieta_id]);
    return $stmt->fetchColumn();
}

/** Devolve o aluno dono de uma refeição (ou false). */
function alunoDonoRefeicao($refeicao_id)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT d.aluno_id
                           FROM refeicoes r
                           JOIN dietas d ON r.dieta_id = d.id
                           WHERE r.id = ?");
    $stmt->execute([(int) $refeicao_id]);
    return $stmt->fetchColumn();
}

/** Devolve o aluno dono de um item de dieta (ou false). */
function alunoDonoItem($item_id)
{
    global $pdo;
    $stmt = $pdo->prepare("SELECT d.aluno_id
                           FROM itens_dieta i
                           JOIN refeicoes r ON i.refeicao_id = r.id
                           JOIN dietas d ON r.dieta_id = d.id
                           WHERE i.id = ?");
    $stmt->execute([(int) $item_id]);
    return $stmt->fetchColumn();
}

/** Exige permissão sobre o aluno dono de uma dieta/refeição/item. */
function exigirDonoDietaPor($tipo, $id)
{
    switch ($tipo) {
        case 'dieta':    $aluno = alunoDonoDieta($id); break;
        case 'refeicao': $aluno = alunoDonoRefeicao($id); break;
        case 'item':     $aluno = alunoDonoItem($id); break;
        default:         $aluno = false;
    }

    if ($aluno === false) {
        responderErro(404, 'Registro não encontrado.');
    }

    return exigirAluno($aluno);
}
