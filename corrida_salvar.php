<?php
/**
 * ============================================================================
 *  corrida_salvar.php — cria ou edita um plano de corrida
 * ============================================================================
 *
 *  Entrada (POST):
 *    plano_id        (0 = criar novo)
 *    aluno_id        (só admin/coach escolhe; atleta é sempre ele mesmo)
 *    nome, objetivo, nivel, data_inicio, data_fim, observacoes
 *    sessao_tipo[]        array, um item por sessão
 *    sessao_semana[]      array paralelo
 *    sessao_dia[]         '' = sem dia fixo
 *    sessao_distancia[]   '' = sem distância fixa
 *    sessao_duracao[]
 *    sessao_pace[]
 *    sessao_zona[]
 *    sessao_estrutura[]
 *    sessao_obs[]
 *
 *  Por que arrays paralelos e não JSON:
 *    o formulário é montado no servidor com linhas repetidas. Enviar as
 *    colunas como arrays paralelos deixa o HTML do form trivial (name="x[]")
 *    e não exige JavaScript para adicionar linha.
 *
 *  Permissões: quem pode gerenciar o ALUNO (helpers/auth.php → exigirAluno).
 *    Admin sempre; coach só o aluno dele; atleta só o próprio.
 *
 *  Saída: sempre JSON.
 * ============================================================================
 */

// Saída limpa: o arquivo responde só JSON, mas um aviso do PHP
// (ex.: deprecation do Vertrigo) estragaria o parse no JS.
ob_start();

require_once __DIR__ . '/includes/session.php';   // sessão + csrf
require_once __DIR__ . '/config/db_connect.php';
require_once __DIR__ . '/helpers/auth.php';

header('Content-Type: application/json; charset=UTF-8');

function responder($status, $mensagem, $extra = array())
{
    // Joga fora qualquer saída anterior (aviso do PHP) para o JSON chegar puro.
    if (ob_get_length()) {
        ob_clean();
    }

    echo json_encode(array_merge(
        array('status' => $status, 'message' => $mensagem),
        $extra
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

exigirPost();
$usuario = exigirLogin();
validarCsrf(true);

// --- Aluno alvo ---
$tipo_conta = $usuario['tipo_conta'] ?? 'atleta';
if ($usuario['eh_atleta']) {
    // Atleta só cria para ele mesmo, ignorando qualquer aluno_id enviado.
    $aluno_id = (int) $usuario['id'];
} else {
    $aluno_id = (int) ($_POST['aluno_id'] ?? 0);
}

if (!$aluno_id) {
    responder('error', 'Aluno não informado.');
}
exigirAluno($aluno_id);   // encerra com 403 se não puder

// Aluno com coach não prescreve a própria corrida.
// A tela já bloqueia, mas a tela não é o lugar de decidir isso.
if ($usuario['eh_atleta']) {
    $stmt_cc = $pdo->prepare("SELECT coach_id FROM usuarios WHERE id = ?");
    $stmt_cc->execute(array($aluno_id));
    if (!empty($stmt_cc->fetchColumn())) {
        responder('error', 'Seu treino de corrida é definido pelo seu Treinador.');
    }
}

// --- Campos do plano ---
$plano_id    = (int) ($_POST['plano_id'] ?? 0);
$nome        = trim((string) ($_POST['nome'] ?? ''));
$objetivo    = trim((string) ($_POST['objetivo'] ?? ''));
$nivel       = trim((string) ($_POST['nivel'] ?? 'iniciante'));
$data_inicio = trim((string) ($_POST['data_inicio'] ?? ''));
$data_fim    = trim((string) ($_POST['data_fim'] ?? ''));
$observacoes = trim((string) ($_POST['observacoes'] ?? ''));

if ($nome === '' || $data_inicio === '') {
    responder('error', 'Nome do plano e data de início são obrigatórios.');
}

// Data inválida passa a ser NULL, em vez de virar 1970-01-01 no banco.
$valida_data = function ($d) {
    if ($d === '' || $d === null) return null;
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return ($dt && $dt->format('Y-m-d') === $d) ? $d : null;
};
$data_inicio = $valida_data($data_inicio);
$data_fim    = $valida_data($data_fim);

if ($data_inicio === null) {
    responder('error', 'Data de início inválida.');
}
if ($data_fim !== null && $data_fim < $data_inicio) {
    responder('error', 'A data de fim não pode ser anterior à de início.');
}

// --- Sessões ---
$tipos_validos = array('leve', 'intervalado', 'tempo', 'regenerativo', 'teste', 'livre');

$colunas = array(
    'tipo'      => 'sessao_tipo',
    'semana'    => 'sessao_semana',
    'dia'       => 'sessao_dia',
    'fase'      => 'sessao_fase',
    'distancia' => 'sessao_distancia',
    'duracao'   => 'sessao_duracao',
    'pace'      => 'sessao_pace',
    'zona'      => 'sessao_zona',
    'rpe'       => 'sessao_rpe',
    'estrutura' => 'sessao_estrutura',
    'obs'       => 'sessao_obs',
);

$entrada = array();
foreach ($colunas as $chave => $campo) {
    $entrada[$chave] = isset($_POST[$campo]) && is_array($_POST[$campo])
        ? array_values($_POST[$campo])
        : array();
}

$total = count($entrada['tipo']);
$sessoes = array();

for ($i = 0; $i < $total; $i++) {
    $tipo = strtolower(trim((string) ($entrada['tipo'][$i] ?? '')));
    if ($tipo === '') continue;                       // linha vazia no form
    if (!in_array($tipo, $tipos_validos, true)) $tipo = 'livre';

    // Cada array pode vir mais curto que o outro (ex.: linha a meio preencher).
    // Ler sempre com ?? evita "Undefined index" nos logs do servidor.
    $v = function ($chave, $i) use ($entrada) {
        return isset($entrada[$chave][$i]) ? trim((string) $entrada[$chave][$i]) : '';
    };

    // Dia: '' = sem dia fixo. ATENÇÃO: 0 é DOMINGO (válido!), então não dá
    // para usar (int) direto — isso transformaria domingo em "sem dia".
    $dia_raw = $v('dia', $i);
    $dia = ($dia_raw === '') ? null : (int) $dia_raw;
    if ($dia !== null && ($dia < 0 || $dia > 7)) $dia = null;

    $dist_raw = $v('distancia', $i);
    $dur_raw  = $v('duracao', $i);

    // RPE agora é TEXTO: aceita faixa ("4–5", "6–6,5", "7–8"), que é como o
    // plano de 12 semanas prescreve o esforço.
    // Aqui só limpamos: tira espaços nas pontas e limita o tamanho da coluna.
    $rpe = $v('rpe', $i);
    if ($rpe !== '') {
        $rpe = mb_substr($rpe, 0, 12, 'UTF-8');
    }
    $rpe = ($rpe === '') ? null : $rpe;

    $linha = array(
        'tipo'      => $tipo,
        'semana'    => max(1, (int) ($v('semana', $i) ?: 1)),
        'dia'       => $dia,
        'fase'      => $v('fase', $i),
        'distancia' => ($dist_raw === '' || !is_numeric($dist_raw)) ? null : (float) $dist_raw,
        'duracao'   => ($dur_raw === '' || !is_numeric($dur_raw)) ? null : (int) $dur_raw,
        'pace'      => $v('pace', $i),
        'zona'      => $v('zona', $i),
        'rpe'       => $rpe,
        'estrutura' => $v('estrutura', $i),
        'obs'       => $v('obs', $i),
    );

    $sessoes[] = $linha;
}

if (empty($sessoes)) {
    responder('error', 'Adicione pelo menos uma sessão de corrida.');
}

try {
    $pdo->beginTransaction();

    if ($plano_id > 0) {
        // ---- Editar: só o dono (ou admin/coach com permissão) pode ----
        $stmt = $pdo->prepare("SELECT aluno_id FROM corrida_planos WHERE id = ?");
        $stmt->execute(array($plano_id));
        $dono = $stmt->fetchColumn();
        if ($dono === false) {
            $pdo->rollBack();
            responder('error', 'Plano não encontrado.');
        }
        exigirAluno($dono);   // 403 e encerra

        // O plano não muda de dono: o aluno_id do formulário não vale aqui.
        $aluno_id = (int) $dono;

        $stmt = $pdo->prepare(
            "UPDATE corrida_planos
                SET nome = ?, objetivo = ?, nivel = ?, data_inicio = ?, data_fim = ?,
                    observacoes = ?
              WHERE id = ?"
        );
        $stmt->execute(array($nome, $objetivo ?: null, $nivel, $data_inicio,
                             $data_fim, $observacoes ?: null, $plano_id));

        // Substitui as sessões: mais simples e à prova de linha removida/editada
        $pdo->prepare("DELETE FROM corrida_sessoes WHERE plano_id = ?")
            ->execute(array($plano_id));

    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO corrida_planos
                (aluno_id, criador_id, nome, objetivo, nivel, data_inicio, data_fim, observacoes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute(array($aluno_id, (int) $usuario['id'], $nome, $objetivo ?: null,
                             $nivel, $data_inicio, $data_fim, $observacoes ?: null));
        $plano_id = (int) $pdo->lastInsertId();
    }

    // ---- Grava as sessões ----
    $sql_sessao = "INSERT INTO corrida_sessoes
                    (plano_id, semana, fase, dia_semana, tipo, distancia_km, duracao_min,
                     pace_alvo, zona, rpe, estrutura, observacoes, ordem)
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt_s = $pdo->prepare($sql_sessao);

    $ordem_por_semana = array();
    foreach ($sessoes as $s) {
        $sem = $s['semana'];
        $ordem_por_semana[$sem] = ($ordem_por_semana[$sem] ?? 0) + 1;

        $stmt_s->execute(array(
            $plano_id,
            $sem,
            $s['fase'] ?: null,
            $s['dia'],
            $s['tipo'],
            $s['distancia'],
            $s['duracao'],
            $s['pace'] ?: null,
            $s['zona'] ?: null,
            $s['rpe'],
            $s['estrutura'] ?: null,
            $s['obs'] ?: null,
            $ordem_por_semana[$sem],
        ));
    }

    $pdo->commit();

    responder('success', 'Plano de corrida salvo!', array(
        'plano_id' => $plano_id,
        'sessoes'  => count($sessoes),
    ));

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('[RyanCoach][corrida_salvar] ' . $e->getMessage());
    responder('error', 'Não foi possível salvar o plano de corrida.');
}
