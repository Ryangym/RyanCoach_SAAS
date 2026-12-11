<?php
/**
 * ============================================================================
 *  get_corrida.php — telas de corrida (lista, formulário e visualização)
 * ============================================================================
 *
 *  Chamado por GET, devolve HTML pronto:
 *    ?pagina=corrida                            lista de planos do aluno
 *    ?pagina=corrida_form                       formulário de novo plano
 *    ?pagina=corrida_form&plano_id=5             formulário em edição
 *    ?pagina=corrida_ver&plano_id=5              visualização do plano
 *
 *  Quem pode ver o quê:
 *    - atleta: só os planos do próprio aluno
 *    - coach:  só alunos dele
 *    - admin:  qualquer aluno (precisa passar &aluno_id=)
 *
 *  Tabelas: corrida_planos / corrida_sessoes (migração 001_treinos_corrida.sql)
 * ============================================================================
 */

require_once __DIR__ . '/../includes/session.php';   // sessão + csrf
require_once __DIR__ . '/../config/db_connect.php';
require_once __DIR__ . '/../helpers/auth.php';
require_once __DIR__ . '/../helpers/corrida.php';

$pagina   = $_GET['pagina'] ?? 'corrida';
$usuario  = exigirLogin();
$plano_id = (int) ($_GET['plano_id'] ?? 0);

// Escape de HTML usado em todas as telas. Declarado uma vez só: na primeira
// versão ele era criado dentro da TELA 3, depois de já ter sido usado.
$e = function ($v) {
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};

/* ---------------------------------------------------------------------------
 *  Define o aluno alvo da tela
 * ------------------------------------------------------------------------- */
function corrida_aluno_da_tela($usuario)
{
    if ($usuario['eh_atleta']) {
        return (int) $usuario['id'];    // atleta: sempre ele
    }

    $aluno_id = (int) ($_GET['aluno_id'] ?? 0);
    if (!$aluno_id) {
        echo '<section class="glass-card" style="padding:30px;">
                <h2 style="color:#fff;">Selecione um aluno</h2>
                <p style="color:#888;">Abra a corrida a partir do painel de um aluno.</p>
              </section>';
        exit;
    }

    if (!podeGerenciarAluno($aluno_id)) {
        http_response_code(403);
        echo '<section class="glass-card" style="padding:30px;">
                <h2 style="color:#fff;">Acesso negado</h2>
                <p style="color:#888;">Você não gerencia este aluno.</p>
              </section>';
        exit;
    }

    return $aluno_id;
}

/* ---------------------------------------------------------------------------
 *  Busca um plano garantindo permissão
 * ------------------------------------------------------------------------- */
function corrida_plano_autorizado($pdo, $plano_id)
{
    $stmt = $pdo->prepare("SELECT * FROM corrida_planos WHERE id = ?");
    $stmt->execute(array($plano_id));
    $plano = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$plano) {
        http_response_code(404);
        echo '<section class="glass-card" style="padding:30px;"><h2 style="color:#fff;">Plano não encontrado</h2></section>';
        exit;
    }

    if (!podeGerenciarAluno($plano['aluno_id'])) {
        http_response_code(403);
        echo '<section class="glass-card" style="padding:30px;"><h2 style="color:#fff;">Acesso negado</h2></section>';
        exit;
    }

    return $plano;
}

$aluno_id = corrida_aluno_da_tela($usuario);

/**
 * Regra de negócio: aluno COM coach não prescreve a própria corrida.
 * Mesma regra das fichas de musculação (case 'novo_treino').
 * Admin e coach nunca são bloqueados.
 */
function corrida_aluno_tem_coach($pdo, $aluno_id)
{
    $stmt = $pdo->prepare("SELECT coach_id FROM usuarios WHERE id = ?");
    $stmt->execute(array((int) $aluno_id));
    return !empty($stmt->fetchColumn());
}

/** Tela de bloqueio, usada quando o atleta tem coach. */
function corrida_bloqueio_coach()
{
    echo '<section class="glass-card" style="padding:40px; max-width:420px; margin:0 auto; text-align:center;">
            <i class="fa-solid fa-user-lock" style="font-size:2.6rem; color:var(--gold); margin-bottom:18px;"></i>
            <h2 style="color:#fff; margin-bottom:10px;">Gerenciamento Restrito</h2>
            <p style="color:#888; margin-bottom:22px;">
              Seu treino de corrida é definido pelo seu Treinador.
              Assim como as fichas de musculação, você não cria nem edita por aqui.
            </p>
            <button class="btn-gold" onclick="corridaFechar()" style="width:100%;">
              <i class="fa-solid fa-arrow-left"></i> VOLTAR
            </button>
          </section>';
    exit;
}

/* ===========================================================================
 *  TELA 1 — LISTA DE PLANOS
 * ========================================================================= */
if ($pagina === 'corrida') {
    // Quem prescreve? Aluno com coach NÃO prescreve (mesma regra da ficha de
    // musculação) — mas PRECISA ver o que o coach prescreveu. Por isso a
    // lista é liberada para todos e só o botão de criar/editar desaparece.
    $pode_prescrever = !($usuario['eh_atleta'] && corrida_aluno_tem_coach($pdo, $aluno_id));

    $planos = corrida_planos_do_aluno($pdo, $aluno_id);

    echo '<section id="corrida-painel" class="fade-in">';

    echo '<div style="display:flex; justify-content:space-between; align-items:center; gap:14px; flex-wrap:wrap; margin-bottom:24px;">
            <div>
              <h2 style="font-family:Orbitron; color:var(--gold); margin:0;">
                <i class="fa-solid fa-person-running"></i> Corrida
              </h2>
              <p style="color:#888; font-size:.9rem; margin:4px 0 0;">
                Planos de treino de corrida
              </p>
            </div>
            <div style="display:flex; gap:8px;">
              <button class="btn-action-icon" style="width:auto; padding:0 14px;" onclick="corridaFechar()" title="Voltar ao painel">
                <i class="fa-solid fa-xmark"></i> FECHAR
              </button>'
              . ($pode_prescrever
                  ? '<button class="btn-gold" onclick="corridaAbrirForm(0)"><i class="fa-solid fa-plus"></i> NOVO PLANO</button>'
                  : '') . '
            </div>
          </div>';

    if (!$pode_prescrever) {
        echo '<div class="glass-card" style="padding:12px 16px; margin-bottom:18px; border-left:3px solid var(--gold);">
                <p style="margin:0; color:#bbb; font-size:.85rem;">
                  <i class="fa-solid fa-user-lock" style="color:var(--gold);"></i>
                  Seu treino de corrida é definido pelo seu Treinador — aqui você acompanha o que foi prescrito.
                </p>
              </div>';
    }

    if (empty($planos)) {
        echo '<div style="text-align:center; padding:50px; color:#666; border:1px dashed #333; border-radius:12px;">
                <i class="fa-solid fa-shoe-prints" style="font-size:2rem; opacity:.5; margin-bottom:14px;"></i>
                <p>Nenhum plano de corrida ainda.</p>'
                . ($pode_prescrever
                    ? '<p style="font-size:.85rem;">Crie um plano de 12 semanas ou monte o seu do zero.</p>'
                    : '<p style="font-size:.85rem;">Quando seu Treinador prescrever, ele aparece aqui.</p>') . '
              </div>';
    } else {
        echo '<div class="treinos-grid" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(300px,1fr)); gap:20px;">';

        foreach ($planos as $p) {
            $semanas = corrida_sessoes_por_semana($pdo, $p['id']);
            $totais  = corrida_totais($semanas);

            $inicio = $p['data_inicio'] ? date('d/m/Y', strtotime($p['data_inicio'])) : '—';
            $fim    = $p['data_fim']    ? date('d/m/Y', strtotime($p['data_fim']))    : '—';

            echo '<div class="treino-card glass-card" style="cursor:pointer;" onclick="corridaAbrirPlano(' . (int) $p['id'] . ')">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start;">
                      <div style="background:rgba(218,165,32,.1); width:48px; height:48px; border-radius:10px; display:flex; align-items:center; justify-content:center; color:var(--gold); font-size:1.3rem;">
                        <i class="fa-solid fa-person-running"></i>
                      </div>
                      ' . ($pode_prescrever
                          ? '<button class="btn-action-icon" onclick="event.stopPropagation(); corridaAbrirForm(' . (int) $p['id'] . ')" title="Editar"><i class="fa-solid fa-pen"></i></button>'
                          : '') . '
                    </div>
                    <h3 style="color:#fff; margin-top:14px; font-size:1.05rem;">' . htmlspecialchars($p['nome'], ENT_QUOTES, 'UTF-8') . '</h3>
                    <div style="display:flex; gap:8px; margin-top:8px; flex-wrap:wrap;">
                      <span class="badge" style="background:#333; color:var(--gold); padding:2px 8px; border-radius:4px; font-size:.7rem;">' . $totais['semanas'] . ' sem</span>
                      <span class="badge" style="background:#333; color:#ccc; padding:2px 8px; border-radius:4px; font-size:.7rem;">' . $totais['sessoes'] . ' sessões</span>
                      ' . ($p['objetivo'] ? '<span class="badge" style="background:#333; color:#4ade80; padding:2px 8px; border-radius:4px; font-size:.7rem;">' . htmlspecialchars($p['objetivo'], ENT_QUOTES, 'UTF-8') . '</span>' : '') . '
                    </div>
                    <div style="margin-top:16px; border-top:1px solid rgba(255,255,255,.05); padding-top:10px; font-size:.78rem; color:#666; display:flex; justify-content:space-between;">
                      <span>' . $inicio . ' → ' . $fim . '</span>
                      <span><i class="fa-solid fa-arrow-right"></i> Ver</span>
                    </div>
                  </div>';
        }

        echo '</div>';
    }

    echo '</section>';
    exit;
}

/* ===========================================================================
 *  TELA 2 — FORMULÁRIO (novo ou edição)
 * ========================================================================= */
if ($pagina === 'corrida_form') {
    if ($usuario['eh_atleta'] && corrida_aluno_tem_coach($pdo, $aluno_id)) {
        corrida_bloqueio_coach();
    }

    $plano = null;
    $sessoes = array();

    if ($plano_id > 0) {
        $plano = corrida_plano_autorizado($pdo, $plano_id);
        $aluno_id = (int) $plano['aluno_id'];

        $stmt = $pdo->prepare("SELECT * FROM corrida_sessoes WHERE plano_id = ? ORDER BY semana ASC, ordem ASC, id ASC");
        $stmt->execute(array($plano_id));
        $sessoes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Plano novo: começa com duas linhas em branco. O modelo de 12 semanas
    // fica no botão "Modelo 12 semanas" — impor 24 sessões de um programa
    // pronto, sem o usuário pedir, é decidir por ele.
    if (empty($sessoes)) {
        $sessoes = array(array(), array());
    }

    $editando = $plano ? (int) $plano['id'] : 0;

    echo '<section id="corrida-form" class="fade-in">';

    echo '<div style="display:flex; align-items:center; gap:14px; margin-bottom:22px;">
            <button class="btn-action-icon" onclick="corridaVoltar()"><i class="fa-solid fa-arrow-left"></i></button>
            <h2 style="font-family:Orbitron; color:var(--gold); margin:0;">'
              . ($editando ? 'Editar plano de corrida' : 'Novo plano de corrida') . '</h2>
          </div>';

    echo '<form id="formCorrida" onsubmit="corridaSalvar(event)">
            <input type="hidden" name="plano_id" value="' . $editando . '">
            <input type="hidden" name="aluno_id" value="' . (int) $aluno_id . '">
            ' . csrf_field() . '

            <div class="glass-card" style="padding:20px; margin-bottom:18px;">
              <div class="corrida-grade">
                <label class="corrida-campo corrida-campo-largo"><span>Nome do plano</span>
                  <input type="text" name="nome" class="admin-input" required
                         value="' . $e($plano['nome'] ?? 'Corrida 12 semanas') . '"
                         placeholder="Ex: Base para 5 km">
                </label>

                <label class="corrida-campo"><span>Objetivo</span>
                  <input type="text" name="objetivo" class="admin-input"
                         value="' . $e($plano['objetivo'] ?? '5 km') . '" placeholder="5 km, 10 km, Base">
                </label>

                <label class="corrida-campo"><span>Nível</span>
                  <select name="nivel" class="admin-input">
                    ' . implode('', array_map(function ($n) use ($plano) {
                        $sel = (($plano['nivel'] ?? 'iniciante') === $n) ? ' selected' : '';
                        return '<option value="' . $n . '"' . $sel . '>' . ucfirst($n) . '</option>';
                    }, array('iniciante', 'intermediario', 'avancado'))) . '
                  </select>
                </label>

                <label class="corrida-campo"><span>Início</span>
                  <input type="date" name="data_inicio" class="admin-input" required
                         value="' . $e($plano['data_inicio'] ?? date('Y-m-d')) . '">
                </label>

                <label class="corrida-campo"><span>Fim (opcional)</span>
                  <input type="date" name="data_fim" class="admin-input"
                         value="' . $e($plano['data_fim'] ?? '') . '">
                </label>

                <label class="corrida-campo corrida-campo-largo"><span>Observações gerais</span>
                  <input type="text" name="observacoes" class="admin-input"
                         value="' . $e($plano['observacoes'] ?? '') . '"
                         placeholder="Ex: terça leve depois do Upper A; quinta intervalado antes do Upper B">
                </label>
              </div>
            </div>

            <div class="glass-card" style="padding:20px;">
              <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:14px;">
                <h3 style="color:#fff; margin:0; font-size:1rem;">Sessões</h3>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                  <button type="button" class="btn-action-icon" style="width:auto; padding:0 14px;" onclick="corridaCarregarModelo()">
                    <i class="fa-solid fa-wand-magic-sparkles"></i> Modelo 12 semanas
                  </button>
                  <button type="button" class="btn-action-icon" style="width:auto; padding:0 14px;" onclick="corridaAdicionarLinha()">
                    <i class="fa-solid fa-plus"></i> Adicionar sessão
                  </button>
                </div>
              </div>

              <div id="corridaLinhas">';

    foreach ($sessoes as $i => $s) {
        corrida_linha_formulario($i, $s, array('semanas' => 12));
    }

    echo '    </div>
            </div>';

    // Modelo de 12 semanas num <template>: o JS clona daqui ao clicar em
    // "Modelo 12 semanas". Fica fora do form (template não é enviado).
    echo '<template id="corrida-modelo">';
    foreach (corrida_modelo_12_semanas() as $i => $s) {
        corrida_linha_formulario($i, $s, array('semanas' => 12));
    }
    echo '</template>';

    echo '
            <div style="display:flex; gap:10px; margin-top:18px; justify-content:flex-end;">
              <button type="button" class="btn-action-icon" style="width:auto; padding:0 18px;" onclick="corridaVoltar()">Cancelar</button>
              <button type="submit" class="btn-gold"><i class="fa-solid fa-floppy-disk"></i> SALVAR PLANO</button>
            </div>
          </form>
          </section>';
    exit;
}

/* ===========================================================================
 *  TELA 3 — VISUALIZAÇÃO DO PLANO
 * ========================================================================= */
if ($pagina === 'corrida_ver') {
    if (!$plano_id) {
        echo '<section class="glass-card" style="padding:30px;"><h2 style="color:#fff;">Plano não informado</h2></section>';
        exit;
    }

    $plano = corrida_plano_autorizado($pdo, $plano_id);
    $semanas = corrida_sessoes_por_semana($pdo, $plano_id);
    $totais = corrida_totais($semanas);

    $hoje = date('Y-m-d');
    $inicio = $plano['data_inicio'];
    $fim = $plano['data_fim'];

    echo '<section id="corrida-ver" class="fade-in">';

    echo '<div style="display:flex; align-items:center; gap:14px; margin-bottom:18px;">
            <button class="btn-action-icon" onclick="corridaVoltar()"><i class="fa-solid fa-arrow-left"></i></button>
            <div>
              <h2 style="font-family:Orbitron; color:var(--gold); margin:0;">' . $e($plano['nome']) . '</h2>
              <p style="color:#888; font-size:.85rem; margin:4px 0 0;">'
                . ($inicio ? date('d/m/Y', strtotime($inicio)) : '—')
                . ' → ' . ($fim ? date('d/m/Y', strtotime($fim)) : '—')
                . ($plano['objetivo'] ? ' • ' . $e($plano['objetivo']) : '')
                . '</p>
            </div>
          </div>';

    // Resumo
    echo '<div class="corrida-resumo">
            <div><strong>' . $totais['semanas'] . '</strong><span>semanas</span></div>
            <div><strong>' . $totais['sessoes'] . '</strong><span>sessões</span></div>
            <div><strong>' . ($totais['distancia'] > 0 ? number_format($totais['distancia'], 1, ',', '') . ' km' : '—') . '</strong><span>distância</span></div>
            <div><strong>' . corrida_formatar_duracao($totais['duracao']) . '</strong><span>tempo total</span></div>
          </div>';

    if ($plano['observacoes']) {
        echo '<div class="glass-card" style="padding:14px 18px; margin-bottom:18px; border-left:3px solid var(--gold);">
                <p style="margin:0; color:#bbb; font-size:.88rem;">' . nl2br($e($plano['observacoes'])) . '</p>
              </div>';
    }

    if (empty($semanas)) {
        echo '<p style="color:#666; text-align:center; padding:40px;">Este plano ainda não tem sessões.</p>';
    } else {
        foreach ($semanas as $num => $sessoes) {
            // Marca a semana atual quando o plano tem calendário
            $atual = '';
            if ($inicio && $fim) {
                // aproxima: semana N começa em inicio + (N-1)*7
                $ini_sem = date('Y-m-d', strtotime($inicio . ' +' . (($num - 1) * 7) . ' days'));
                $fim_sem = date('Y-m-d', strtotime($ini_sem . ' +6 days'));
                if ($hoje >= $ini_sem && $hoje <= $fim_sem) {
                    $atual = ' corrida-semana-atual';
                }
            }

            echo '<div class="glass-card corrida-semana' . $atual . '" style="padding:16px 18px; margin-bottom:14px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                      <h3 style="margin:0; color:#fff; font-size:.95rem; letter-spacing:.5px;">
                        SEMANA ' . (int) $num . ($atual ? ' <span style="color:var(--gold); font-size:.7rem;">• AGORA</span>' : '') . '
                      </h3>
                      <span style="color:#666; font-size:.75rem;">' . count($sessoes) . ' sessão(ões)</span>
                    </div>';

            foreach ($sessoes as $s) {
                $cor = corrida_tipo_cor($s['tipo']);
                $icone = corrida_tipo_icone($s['tipo']);

                echo '<div class="corrida-sessao" style="border-left:3px solid ' . $cor . ';">
                        <div class="corrida-sessao-topo">
                          <span class="corrida-sessao-tipo" style="color:' . $cor . ';">
                            <i class="fa-solid ' . $icone . '"></i> ' . $e(corrida_tipo_label($s['tipo'])) . '
                          </span>
                          <span class="corrida-sessao-dia">' . $e(corrida_dia_curto($s['dia_semana'])) . '</span>
                        </div>';

                // Linha de números: km · tempo · pace · zona
                $metricas = array();
                if ($s['distancia_km'] !== null && $s['distancia_km'] !== '') {
                    $metricas[] = '<b>' . $e(corrida_formatar_km($s['distancia_km'])) . '</b>';
                }
                if ($s['duracao_min']) {
                    $metricas[] = '<b>' . $e(corrida_formatar_duracao($s['duracao_min'])) . '</b>';
                }
                if ($s['pace_alvo']) {
                    $metricas[] = 'pace ' . $e($s['pace_alvo']);
                }
                if ($s['zona']) {
                    $metricas[] = $e($s['zona']);
                }

                if (!empty($metricas)) {
                    echo '<div class="corrida-sessao-metricas">' . implode(' <span class="sep">•</span> ', $metricas) . '</div>';
                }

                if ($s['estrutura']) {
                    echo '<div class="corrida-sessao-estrutura">' . $e($s['estrutura']) . '</div>';
                }

                if ($s['observacoes']) {
                    echo '<div class="corrida-sessao-obs">' . $e($s['observacoes']) . '</div>';
                }

                echo '</div>';
            }

            echo '</div>';
        }
    }

    echo '</section>';
    exit;
}

/* Fallback */
http_response_code(404);
echo '<section class="glass-card" style="padding:30px;"><h2 style="color:#fff;">Página não encontrada</h2></section>';
