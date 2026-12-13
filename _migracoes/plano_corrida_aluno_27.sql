-- ============================================================================
--  Plano de corrida — aluno 27  (versão corrigida, fiel à imagem de referência)
--  12 semanas · até 5 km · Terça (base) e Quinta (qualidade)
-- ============================================================================
--
--  ORDEM DE EXECUÇÃO (no phpMyAdmin, aba SQL)
--
--    1) _migracoes/003_corrida_rpe_texto.sql   ← transforma rpe em texto
--    2) ESTE arquivo                            ← apaga o plano antigo e grava o certo
--
--  Se você rodar este arquivo antes do 003, o INSERT dá erro de "Data too
--  long for column 'rpe'" nas semanas que usam faixa.
--
--  O QUE MUDOU EM RELAÇÃO À VERSÃO ANTERIOR
--
--    • RPE agora é FAIXA onde a imagem mostra faixa (4–5, 5–6, 3–4, 6–6,5, 7–8)
--    • A coluna "Quinta" segue o formato da imagem:
--          Nx (distância ou tempo · pace · RPE / recuperação)
--      antes eu tinha escrito "Nx (2 min forte / 2 min caminhada)" — texto inventado
--    • Semana 10 terça: 5 km em ritmo, SEM duração (a imagem não dá minutos)
-- ============================================================================


-- ---------------------------------------------------------------------------
--  1. Apaga o plano antigo do aluno 27 (para não ficar duplicado)
--     A ordem importa: primeiro as sessões, depois o plano.
-- ---------------------------------------------------------------------------
DELETE s FROM corrida_sessoes s
  JOIN corrida_planos p ON p.id = s.plano_id
 WHERE p.aluno_id = 27;

DELETE FROM corrida_planos WHERE aluno_id = 27;


-- ---------------------------------------------------------------------------
--  2. O plano
-- ---------------------------------------------------------------------------
INSERT INTO corrida_planos
    (aluno_id, criador_id, nome, objetivo, nivel, data_inicio, data_fim, observacoes)
VALUES
    (27, NULL, 'Corrida 12 semanas — 5 km', '5 km', 'intermediario',
     '2026-12-15', '2027-03-08',
     'Terça: leve depois do treino Upper A. Quinta: intervalado antes do Upper B. Leve (Z2) = conversa em frases completas. Forte (Z4) = palavras soltas, sem sprint. Se sair do trilho: terça atrapalhou o sábado? menos 5 min na terça seguinte. Dor articular acima de 3/10: versão mais estável, menos 1 série. Sono abaixo de 6 h: mantém carga, corta 1 isolado.');

SET @plano_id = LAST_INSERT_ID();


-- ---------------------------------------------------------------------------
--  3. As 24 sessões
--
--  Legenda das colunas:
--    semana | fase | dia_semana (2=Terça, 4=Quinta) | tipo
--    distancia_km | duracao_min | pace_alvo | zona | rpe
--    estrutura (o texto que aparece para o aluno) | observacoes (o "Foco") | ordem
-- ---------------------------------------------------------------------------
INSERT INTO corrida_sessoes
    (plano_id, semana, fase, dia_semana, tipo, distancia_km, duracao_min,
     pace_alvo, zona, rpe, estrutura, observacoes, ordem)
VALUES

-- ===========================================================================
--  S1 · Reconhecimento
-- ===========================================================================
(@plano_id,  1, 'Reconhecimento', 2, 'leve', NULL, 35,
   '7:00–7:30/km', 'Z2', '4–5',
   '35 min contínuo',
   'Correr devagar de um jeito que dê para conversar. Anotar como o corpo responde.', 1),

(@plano_id,  1, 'Reconhecimento', 4, 'intervalado', NULL, NULL,
   '5:40–5:55/km', 'Z4', '7',
   '6x (2 min · 5:40–5:55/km · RPE 7 / 2 min caminhada)',
   '', 2),

-- ===========================================================================
--  S2 · Identificação
-- ===========================================================================
(@plano_id,  2, 'Identificação', 2, 'leve', NULL, 38,
   '7:00–7:30/km', 'Z2', '4–5',
   '38 min contínuo',
   'Ver se o mesmo ritmo forte se repete 8 vezes sem cair.', 1),

(@plano_id,  2, 'Identificação', 4, 'intervalado', NULL, NULL,
   '5:40–5:55/km', 'Z4', '7',
   '8x (2 min · 5:40–5:55/km · RPE 7 / 2 min caminhada)',
   '', 2),

-- ===========================================================================
--  S3 · Transição
-- ===========================================================================
(@plano_id,  3, 'Transição', 2, 'leve', NULL, 40,
   '7:00–7:20/km', 'Z2', '5',
   '40 min contínuo',
   'Segurar mais tempo no forte sem precisar parar.', 1),

(@plano_id,  3, 'Transição', 4, 'intervalado', NULL, NULL,
   '5:45–6:00/km', 'Z4', '8',
   '5x (3 min · 5:45–6:00/km · RPE 8 / 2 min caminhada)',
   '', 2),

-- ===========================================================================
--  S4 · Intensificação I
-- ===========================================================================
(@plano_id,  4, 'Intensificação I', 2, 'leve', NULL, 42,
   '7:00–7:20/km', 'Z2', '5',
   '42 min contínuo (~5,5 km)',
   'Primeiros 1 km forte. O último termina igual ao primeiro, com boa postura.', 1),

(@plano_id,  4, 'Intensificação I', 4, 'intervalado', NULL, NULL,
   '5:40–5:55/km', 'Z4', '8',
   '4x (1 km · 5:40–5:55/km · RPE 8 / 2 min caminhada)',
   '', 2),

-- ===========================================================================
--  S5 · Intensificação II
-- ===========================================================================
(@plano_id,  5, 'Intensificação II', 2, 'leve', NULL, 45,
   '7:00–7:20/km', 'Z2', '5',
   '45 min contínuo',
   'Mesmo ritmo da semana 4, com um bloco a mais.', 1),

(@plano_id,  5, 'Intensificação II', 4, 'intervalado', NULL, NULL,
   '5:40–5:55/km', 'Z4', '8',
   '5x (1 km · 5:40–5:55/km · RPE 8 / 2 min caminhada)',
   '', 2),

-- ===========================================================================
--  S6 · Intensificação III
-- ===========================================================================
(@plano_id,  6, 'Intensificação III', 2, 'leve', NULL, 48,
   '7:05–7:25/km', 'Z2', '5–6',
   '48 min contínuo (~6,5 km)',
   'Aguentar mais tempo no forte sem acelerar no começo.', 1),

(@plano_id,  6, 'Intensificação III', 4, 'intervalado', NULL, NULL,
   '5:50–6:00/km', 'Z4', '8',
   '3x (1,5 km · 5:50–6:00/km · RPE 8 / 2 min caminhada)',
   '', 2),

-- ===========================================================================
--  S7 · Sobrecarga
-- ===========================================================================
(@plano_id,  7, 'Sobrecarga', 2, 'leve', NULL, 50,
   '7:05–7:25/km', 'Z2', '5–6',
   '50 min contínuo (~7 km)',
   'Semana mais pesada da corrida. Forte e constante, sem sprint.', 1),

(@plano_id,  7, 'Sobrecarga', 4, 'intervalado', NULL, NULL,
   '5:50–6:00/km', 'Z4', '8',
   '4x (1,5 km · 5:50–6:00/km · RPE 8 / 2 min caminhada)',
   '', 2),

-- ===========================================================================
--  S8 · Deload de Volume
-- ===========================================================================
(@plano_id,  8, 'Deload de Volume', 2, 'regenerativo', NULL, 30,
   '7:45–8:15/km', 'Z2', '3–4',
   '30 min bem leve',
   'Aliviar: menos tempo, nada de ritmo.', 1),

(@plano_id,  8, 'Deload de Volume', 4, 'regenerativo', NULL, NULL,
   '7:30–8:00/km', 'Z3', '5',
   '5x (1 min · 7:30–8:00/km · RPE 5 / 1,5 min caminhada)',
   '', 2),

-- ===========================================================================
--  S9 · Transição Força
-- ===========================================================================
(@plano_id,  9, 'Transição Força', 2, 'leve', NULL, 50,
   '7:05–7:25/km', 'Z2', '5–6',
   '50 min contínuo (~7 km)',
   'Blocos longos em ritmo constante, sem correr no máximo.', 1),

(@plano_id,  9, 'Transição Força', 4, 'tempo', NULL, NULL,
   '5:55–6:05/km', 'Z4', '7–8',
   '3x (2 km · 5:55–6:05/km · RPE 7–8 / 2 min caminhada)',
   '', 2),

-- ===========================================================================
--  S10 · Força Máxima   (a terça é o teste de 5 km, sem duração prescrita)
-- ===========================================================================
(@plano_id, 10, 'Força Máxima', 2, 'teste', 5.00, NULL,
   '6:20–6:40/km', 'Z4', '6–6,5',
   '5 km em ritmo constante',
   'Semana mais pesada na academia. Na corrida, ritmo firme e igual do começo ao fim.', 1),

(@plano_id, 10, 'Força Máxima', 4, 'intervalado', NULL, NULL,
   '5:10–5:25/km', 'Z4', '8',
   '4x (800 m · 5:10–5:25/km · RPE 8 / 2 min caminhada)',
   '', 2),

-- ===========================================================================
--  S11 · Pico de Força
-- ===========================================================================
(@plano_id, 11, 'Pico de Força', 2, 'leve', NULL, 40,
   '7:00–7:30/km', 'Z2', '4–5',
   '40 min contínuo',
   'A academia é o foco. A corrida só mantém o que já conquistou.', 1),

(@plano_id, 11, 'Pico de Força', 4, 'intervalado', NULL, NULL,
   '5:40–5:55/km', 'Z4', '8',
   '3x (1 km · 5:40–5:55/km · RPE 8 / 2 min caminhada)',
   '', 2),

-- ===========================================================================
--  S12 · Regenerativo
-- ===========================================================================
(@plano_id, 12, 'Regenerativo', 2, 'regenerativo', NULL, 30,
   '7:45–8:15/km', 'Z2', '3–4',
   '30 min bem leve',
   'Soltar o corpo, ver o que melhorou e escolher o próximo objetivo.', 1),

(@plano_id, 12, 'Regenerativo', 4, 'regenerativo', NULL, NULL,
   '7:30–8:00/km', 'Z3', '5',
   '6x (1 min · 7:30–8:00/km · RPE 5 / 1 min caminhada)',
   '', 2);


-- ---------------------------------------------------------------------------
--  4. Conferência
-- ---------------------------------------------------------------------------
-- SELECT semana, fase, dia_semana, duracao_min, pace_alvo, rpe, estrutura
--   FROM corrida_sessoes
--  WHERE plano_id = @plano_id
--  ORDER BY semana, ordem;
