<?php
/**
 * ============================================================================
 *  corrida.php — leitura e formatação de planos de corrida
 * ============================================================================
 *
 *  Só leitura e formatação: nada aqui grava no banco.
 *  Usado pelo painel do aluno/coach/admin e pela geração de PDF.
 *
 *  Tabelas: corrida_planos e corrida_sessoes (ver _migracoes/001_treinos_corrida.sql)
 * ============================================================================
 */

if (!function_exists('corrida_tipos')) {

    /** Tipos de sessão e como aparecem na tela. */
    function corrida_tipos()
    {
        return array(
            'leve'         => array('label' => 'Leve (Z2)',        'cor' => '#4ade80', 'icone' => 'fa-person-running'),
            'intervalado'  => array('label' => 'Intervalado',      'cor' => '#ff6b6b', 'icone' => 'fa-bolt'),
            'tempo'        => array('label' => 'Ritmo forte',      'cor' => '#fbbf24', 'icone' => 'fa-gauge-high'),
            'regenerativo' => array('label' => 'Regenerativo',     'cor' => '#818cf8', 'icone' => 'fa-leaf'),
            'teste'        => array('label' => 'Teste / Prova',    'cor' => '#f97316', 'icone' => 'fa-flag-checkered'),
            'livre'        => array('label' => 'Livre',            'cor' => '#9ca3af', 'icone' => 'fa-shoe-prints'),
        );
    }

    /**
     * Fases do macrociclo de 12 semanas.
     *
     * Serve de sugestão no formulário (datalist) e de ordem na visualização.
     * Não é uma lista fechada: o coach pode escrever outra coisa.
     */
    function corrida_fases_sugeridas()
    {
        return array(
            'Reconhecimento',
            'Identificação',
            'Transição',
            'Intensificação I',
            'Intensificação II',
            'Intensificação III',
            'Sobrecarga',
            'Deload de Volume',
            'Transição Força',
            'Força Máxima',
            'Pico de Força',
            'Regenerativo',
        );
    }

    /** A semana é de descarga? Usado só para dar destaque na tela. */
    function corrida_fase_eh_deload($fase)
    {
        $f = mb_strtolower((string) $fase, 'UTF-8');
        return (strpos($f, 'deload') !== false
             || strpos($f, 'regener') !== false
             || strpos($f, 'reconhec') !== false);
    }

    function corrida_tipo_label($tipo)
    {
        $tipos = corrida_tipos();
        return $tipos[$tipo]['label'] ?? ucfirst((string) $tipo);
    }

    function corrida_tipo_cor($tipo)
    {
        $tipos = corrida_tipos();
        return $tipos[$tipo]['cor'] ?? '#9ca3af';
    }

    function corrida_tipo_icone($tipo)
    {
        $tipos = corrida_tipos();
        return $tipos[$tipo]['icone'] ?? 'fa-shoe-prints';
    }

    /** 3 => 'Qua' (o sistema usa 0 e 7 para domingo, como em treinos.dias_semana). */
    function corrida_dia_curto($dia)
    {
        $mapa = array(
            0 => 'Dom', 7 => 'Dom', 1 => 'Seg', 2 => 'Ter',
            3 => 'Qua', 4 => 'Qui', 5 => 'Sex', 6 => 'Sáb',
        );
        $dia = (int) $dia;
        return $mapa[$dia] ?? '—';
    }

    /**
     * Planos de um aluno (do mais recente para o mais antigo).
     *
     * @param PDO $pdo
     * @param int $aluno_id
     * @return array
     */
    function corrida_planos_do_aluno($pdo, $aluno_id)
    {
        $sql = "SELECT * FROM corrida_planos WHERE aluno_id = ?
                 ORDER BY data_inicio DESC, id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute(array((int) $aluno_id));
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Sessões de um plano, agrupadas por semana.
     *
     * @return array [ semana => [ sessao, sessao, ... ], ... ] em ordem de semana
     */
    function corrida_sessoes_por_semana($pdo, $plano_id)
    {
        $stmt = $pdo->prepare(
            "SELECT * FROM corrida_sessoes
              WHERE plano_id = ?
              ORDER BY semana ASC, ordem ASC, id ASC"
        );
        $stmt->execute(array((int) $plano_id));

        $semanas = array();
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $s) {
            $semanas[(int) $s['semana']][] = $s;
        }
        return $semanas;
    }

    /** Totais úteis para o cabeçalho do plano. */
    function corrida_totais($sessoes_por_semana)
    {
        $total_sessoes = 0;
        $total_km = 0.0;
        $total_min = 0;

        foreach ($sessoes_por_semana as $sessoes) {
            foreach ($sessoes as $s) {
                $total_sessoes++;
                if ($s['distancia_km'] !== null && $s['distancia_km'] !== '') {
                    $total_km += (float) $s['distancia_km'];
                }
                if ($s['duracao_min'] !== null && $s['duracao_min'] !== '') {
                    $total_min += (int) $s['duracao_min'];
                }
            }
        }

        return array(
            'sessoes'   => $total_sessoes,
            'semanas'   => count($sessoes_por_semana),
            'distancia' => round($total_km, 1),
            'duracao'   => $total_min,
        );
    }

    /** "1h 25min" a partir de minutos. */
    function corrida_formatar_duracao($minutos)
    {
        $minutos = (int) $minutos;
        if ($minutos <= 0) {
            return '—';
        }
        $h = intdiv($minutos, 60);
        $m = $minutos % 60;
        if ($h > 0) {
            return $h . 'h' . ($m > 0 ? ' ' . $m . 'min' : '');
        }
        return $m . 'min';
    }

    /** "5,2 km" (vírgula, como o resto do sistema). */
    function corrida_formatar_km($km)
    {
        if ($km === null || $km === '') {
            return '—';
        }
        return number_format((float) $km, 1, ',', '') . ' km';
    }

    /* ======================================================================
     *  FORMULÁRIO (prescrição / edição)
     * ====================================================================== */

    /**
     * Uma linha do formulário de sessão.
     *
     * @param int   $n     Número da linha (usado nos ids dos campos)
     * @param array $s     Sessão existente (edição) ou array vazio (nova)
     * @param array $opts  ['semanas' => int]
     */
    function corrida_linha_formulario($n, $s = array(), $opts = array())
    {
        $total_semanas = max(1, (int) ($opts['semanas'] ?? 12));

        $semana    = (int) ($s['semana'] ?? 1);
        // null = "sem dia fixo". Não usar (int) direto: domingo é 0.
        $dia       = array_key_exists('dia_semana', $s) && $s['dia_semana'] !== null && $s['dia_semana'] !== ''
                     ? (int) $s['dia_semana']
                     : null;
        $tipo      = (string) ($s['tipo'] ?? 'leve');
        $distancia = $s['distancia_km'] ?? '';
        $duracao   = $s['duracao_min'] ?? '';
        $pace      = (string) ($s['pace_alvo'] ?? '');
        $zona      = (string) ($s['zona'] ?? '');
        $estrutura = (string) ($s['estrutura'] ?? '');
        $obs       = (string) ($s['observacoes'] ?? '');
        $fase      = (string) ($s['fase'] ?? '');
        $rpe       = $s['rpe'] ?? '';

        $e = function ($v) {
            return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
        };

        echo '<div class="cr-linha" data-linha="' . (int) $n . '">';

        echo '<div class="cr-linha-topo">';

        // Semana
        echo '<label class="cr-campo"><span>Semana</span><select name="sessao_semana[]" class="cr-input">';
        for ($w = 1; $w <= $total_semanas; $w++) {
            echo '<option value="' . $w . '"' . ($w === $semana ? ' selected' : '') . '>' . $w . '</option>';
        }
        echo '</select></label>';

        // Dia
        echo '<label class="cr-campo"><span>Dia</span><select name="sessao_dia[]" class="cr-input">';
        echo '<option value=""' . ($dia === null ? ' selected' : '') . '>—</option>';
        foreach (array('Seg' => 1, 'Ter' => 2, 'Qua' => 3, 'Qui' => 4, 'Sex' => 5, 'Sáb' => 6, 'Dom' => 0) as $rotulo => $valor) {
            echo '<option value="' . $valor . '"' . ($dia === $valor ? ' selected' : '') . '>' . $rotulo . '</option>';
        }
        echo '</select></label>';

        // Tipo
        echo '<label class="cr-campo"><span>Tipo de sessão</span><select name="sessao_tipo[]" class="cr-input">';
        foreach (corrida_tipos() as $chave => $info) {
            echo '<option value="' . $e($chave) . '"' . ($chave === $tipo ? ' selected' : '') . '>' . $e($info['label']) . '</option>';
        }
        echo '</select></label>';

        // Fase da semana (Reconhecimento, Sobrecarga, Deload...)
        echo '<label class="cr-campo"><span>Fase</span>
                <input type="text" name="sessao_fase[]" class="cr-input"
                       value="' . $e($fase) . '" placeholder="Ex: Intensificação I" list="cr-fases">
              </label>';

        // Km
        echo '<label class="cr-campo"><span>Km</span>
                <input type="number" step="0.1" min="0" name="sessao_distancia[]" class="cr-input"
                       value="' . $e($distancia) . '" placeholder="—">
              </label>';

        // Min
        echo '<label class="cr-campo"><span>Min</span>
                <input type="number" min="0" name="sessao_duracao[]" class="cr-input"
                       value="' . $e($duracao) . '" placeholder="—">
              </label>';

        // Pace
        echo '<label class="cr-campo"><span>Pace</span>
                <input type="text" name="sessao_pace[]" class="cr-input"
                       value="' . $e($pace) . '" placeholder="6:00-6:30">
              </label>';

        // Zona
        echo '<label class="cr-campo"><span>Zona</span>
                <input type="text" name="sessao_zona[]" class="cr-input"
                       value="' . $e($zona) . '" placeholder="Z2">
              </label>';

        // RPE (esforço percebido). Texto porque o plano usa faixa: "4–5", "6–6,5".
        echo '<label class="cr-campo"><span>RPE</span>
                <input type="text" name="sessao_rpe[]" class="cr-input" maxlength="12"
                       value="' . $e($rpe) . '" placeholder="4–5">
              </label>';

        echo '</div>';   // cr-linha-topo

        // Descrição da sessão + botão remover
        echo '<div class="cr-linha-meio">';
        echo '<label class="cr-campo"><span>O que fazer</span>
                <input type="text" name="sessao_estrutura[]" class="cr-input"
                       value="' . $e($estrutura) . '"
                       placeholder="Ex: 6x (1 min forte / 2 min caminhada)">
              </label>';
        echo '<button type="button" class="cr-remover" onclick="corridaRemoverLinha(this)" title="Remover esta sessão">
                <i class="fa-solid fa-trash"></i>
              </button>';
        echo '</div>';

        // Observação
        echo '<label class="cr-campo" style="margin-top:10px;"><span>Observação (opcional)</span>
                <input type="text" name="sessao_obs[]" class="cr-input"
                       value="' . $e($obs) . '" placeholder="Ex: forte não é sprint">
              </label>';

        echo '</div>';   // cr-linha
    }

    /**
     * Modelo de 12 semanas — o plano real (versão com pace e RPE).
     *
     * Cada semana tem uma fase, uma sessão de base na terça e uma de
     * qualidade na quinta. Serve de ponto de partida: o coach edita o que
     * quiser, e o aluno pode apagar as semanas que não usar.
     *
     * @return array lista de sessões no formato da tabela
     */
    function corrida_modelo_12_semanas()
    {
        // semana, fase, dia, tipo, duracao, pace, zona, rpe, estrutura, observação
        // RPE em TEXTO: o plano usa faixa ("4–5", "6–6,5")
        // A quinta segue o formato: Nx (distância ou tempo · pace · RPE / recuperação)
        $linhas = array(
            array(1,  'Reconhecimento',     2, 'leve',        35, '7:00–7:30/km', 'Z2', '4–5',
                  '35 min contínuo',
                  'Correr devagar de um jeito que dê para conversar. Anotar como o corpo responde.'),
            array(1,  'Reconhecimento',     4, 'intervalado', null, '5:40–5:55/km', 'Z4', '7',
                  '6x (2 min · 5:40–5:55/km · RPE 7 / 2 min caminhada)', ''),

            array(2,  'Identificação',      2, 'leve',        38, '7:00–7:30/km', 'Z2', '4–5',
                  '38 min contínuo',
                  'Ver se o mesmo ritmo forte se repete 8 vezes sem cair.'),
            array(2,  'Identificação',      4, 'intervalado', null, '5:40–5:55/km', 'Z4', '7',
                  '8x (2 min · 5:40–5:55/km · RPE 7 / 2 min caminhada)', ''),

            array(3,  'Transição',          2, 'leve',        40, '7:00–7:20/km', 'Z2', '5',
                  '40 min contínuo',
                  'Segurar mais tempo no forte sem precisar parar.'),
            array(3,  'Transição',          4, 'intervalado', null, '5:45–6:00/km', 'Z4', '8',
                  '5x (3 min · 5:45–6:00/km · RPE 8 / 2 min caminhada)', ''),

            array(4,  'Intensificação I',   2, 'leve',        42, '7:00–7:20/km', 'Z2', '5',
                  '42 min contínuo (~5,5 km)',
                  'Primeiros 1 km forte. O último termina igual ao primeiro, com boa postura.'),
            array(4,  'Intensificação I',   4, 'intervalado', null, '5:40–5:55/km', 'Z4', '8',
                  '4x (1 km · 5:40–5:55/km · RPE 8 / 2 min caminhada)', ''),

            array(5,  'Intensificação II',  2, 'leve',        45, '7:00–7:20/km', 'Z2', '5',
                  '45 min contínuo',
                  'Mesmo ritmo da semana 4, com um bloco a mais.'),
            array(5,  'Intensificação II',  4, 'intervalado', null, '5:40–5:55/km', 'Z4', '8',
                  '5x (1 km · 5:40–5:55/km · RPE 8 / 2 min caminhada)', ''),

            array(6,  'Intensificação III', 2, 'leve',        48, '7:05–7:25/km', 'Z2', '5–6',
                  '48 min contínuo (~6,5 km)',
                  'Aguentar mais tempo no forte sem acelerar no começo.'),
            array(6,  'Intensificação III', 4, 'intervalado', null, '5:50–6:00/km', 'Z4', '8',
                  '3x (1,5 km · 5:50–6:00/km · RPE 8 / 2 min caminhada)', ''),

            array(7,  'Sobrecarga',         2, 'leve',        50, '7:05–7:25/km', 'Z2', '5–6',
                  '50 min contínuo (~7 km)',
                  'Semana mais pesada da corrida. Forte e constante, sem sprint.'),
            array(7,  'Sobrecarga',         4, 'intervalado', null, '5:50–6:00/km', 'Z4', '8',
                  '4x (1,5 km · 5:50–6:00/km · RPE 8 / 2 min caminhada)', ''),

            array(8,  'Deload de Volume',   2, 'regenerativo', 30, '7:45–8:15/km', 'Z2', '3–4',
                  '30 min bem leve',
                  'Aliviar: menos tempo, nada de ritmo.'),
            array(8,  'Deload de Volume',   4, 'regenerativo', null, '7:30–8:00/km', 'Z3', '5',
                  '5x (1 min · 7:30–8:00/km · RPE 5 / 1,5 min caminhada)', ''),

            array(9,  'Transição Força',    2, 'leve',        50, '7:05–7:25/km', 'Z2', '5–6',
                  '50 min contínuo (~7 km)',
                  'Blocos longos em ritmo constante, sem correr no máximo.'),
            array(9,  'Transição Força',    4, 'tempo',       null, '5:55–6:05/km', 'Z4', '7–8',
                  '3x (2 km · 5:55–6:05/km · RPE 7–8 / 2 min caminhada)', ''),

            array(10, 'Força Máxima',       2, 'teste',       null, '6:20–6:40/km', 'Z4', '6–6,5',
                  '5 km em ritmo constante',
                  'Semana mais pesada na academia. Na corrida, ritmo firme e igual do começo ao fim.'),
            array(10, 'Força Máxima',       4, 'intervalado', null, '5:10–5:25/km', 'Z4', '8',
                  '4x (800 m · 5:10–5:25/km · RPE 8 / 2 min caminhada)', ''),

            array(11, 'Pico de Força',      2, 'leve',        40, '7:00–7:30/km', 'Z2', '4–5',
                  '40 min contínuo',
                  'A academia é o foco. A corrida só mantém o que já conquistou.'),
            array(11, 'Pico de Força',      4, 'intervalado', null, '5:40–5:55/km', 'Z4', '8',
                  '3x (1 km · 5:40–5:55/km · RPE 8 / 2 min caminhada)', ''),

            array(12, 'Regenerativo',       2, 'regenerativo', 30, '7:45–8:15/km', 'Z2', '3–4',
                  '30 min bem leve',
                  'Soltar o corpo, ver o que melhorou e escolher o próximo objetivo.'),
            array(12, 'Regenerativo',       4, 'regenerativo', null, '7:30–8:00/km', 'Z3', '5',
                  '6x (1 min · 7:30–8:00/km · RPE 5 / 1 min caminhada)', ''),
        );

        $ordem = array();
        $sessoes = array();

        foreach ($linhas as $l) {
            list($semana, $fase, $dia, $tipo, $dur, $pace, $zona, $rpe, $estrutura, $obs) = $l;

            $ordem[$semana] = ($ordem[$semana] ?? 0) + 1;

            $sessoes[] = array(
                'semana'       => $semana,
                'fase'         => $fase,
                'dia_semana'   => $dia,
                'tipo'         => $tipo,
                // O teste de 5 km da S10 tem distância fixa, sem minutos.
                'distancia_km' => ($tipo === 'teste') ? 5.00 : null,
                'duracao_min'  => $dur,
                'pace_alvo'    => $pace,
                'zona'         => $zona,
                'rpe'          => $rpe,
                'estrutura'    => $estrutura,
                'observacoes'  => $obs,
                'ordem'        => $ordem[$semana],
            );
        }

        return $sessoes;
    }

    /* ======================================================================
     *  PDF
     * ====================================================================== */

    /**
     * Monta o array que o gerar_pdf.js consome (json-dados-corrida).
     *
     * Formato:
     *   { nome, inicio, fim, total_semanas, total_sessoes,
     *     fase_por_semana: { 1: 'Reconhecimento', ... },
     *     semanas: { 1: [ {dia, tipo, fase, rpe, ...}, ... ], 2: [...] } }
     */
    function corrida_dados_pdf($pdo, $plano)
    {
        $por_semana = corrida_sessoes_por_semana($pdo, $plano['id']);
        $totais     = corrida_totais($por_semana);

        $semanas = array();
        $fase_por_semana = array();

        foreach ($por_semana as $num => $sessoes) {
            foreach ($sessoes as $s) {
                $semanas[$num][] = array(
                    'dia'          => corrida_dia_curto($s['dia_semana']),
                    'tipo'         => $s['tipo'],
                    'fase'         => $s['fase'] ?? null,
                    'rpe'          => $s['rpe'] ?? null,
                    'distancia_km' => $s['distancia_km'],
                    'duracao_min'  => $s['duracao_min'],
                    'pace_alvo'    => $s['pace_alvo'],
                    'zona'         => $s['zona'],
                    'estrutura'    => $s['estrutura'],
                    'observacoes'  => $s['observacoes'],
                );

                // A fase é por semana: pega a primeira que aparecer.
                if (!isset($fase_por_semana[$num]) && !empty($s['fase'])) {
                    $fase_por_semana[$num] = $s['fase'];
                }
            }
        }

        return array(
            'nome'            => $plano['nome'],
            'inicio'          => $plano['data_inicio'],
            'fim'             => $plano['data_fim'],
            'total_semanas'   => $totais['semanas'],
            'total_sessoes'   => $totais['sessoes'],
            'fase_por_semana' => $fase_por_semana,
            'semanas'         => $semanas,
        );
    }
}
