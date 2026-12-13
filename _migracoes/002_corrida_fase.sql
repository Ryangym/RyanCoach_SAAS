-- ============================================================================
--  002_corrida_fase.sql
--  Adiciona a "fase" da semana nas sessões de corrida
-- ============================================================================
--
--  POR QUE ESTA COLUNA
--
--  O plano de corrida de 12 semanas é dividido em blocos, e o nome do bloco
--  é a informação que o aluno mais precisa para entender a semana:
--
--      1-2   Reconhecimento / Identificação
--      3     Transição
--      4-6   Intensificação I, II e III
--      7     Sobrecarga
--      8     Deload de Volume
--      9     Transição Força
--      10    Força Máxima
--      11    Pico de Força
--      12    Regenerativo
--
--  Sem essa coluna, "Semana 8" não diria nada — e o aluno não entenderia por
--  que a carga caiu. Vai na sessão (e não no plano) porque a fase muda de
--  semana para semana.
--
--  POR QUE TAMBÉM O "RPE"
--
--  As capturas do plano usam RPE (esforço percebido, 1 a 10) em cada sessão:
--  "RPE 4–5" na terça, "RPE 7" na quinta. É o que permite o aluno regular o
--  ritmo no dia em que está cansado, sem depender de pace exato.
--
--  Nada de DROP, nada de alteração em tabela que já tem dados de musculação.
-- ============================================================================

ALTER TABLE corrida_sessoes
    ADD COLUMN fase VARCHAR(40) DEFAULT NULL AFTER semana,
    ADD COLUMN rpe  TINYINT UNSIGNED DEFAULT NULL AFTER zona;

-- ---------------------------------------------------------------------------
--  Se der erro "Duplicate column name", significa que já rodou este arquivo
--  antes. Nesse caso pode ignorar e seguir em frente.
-- ---------------------------------------------------------------------------
