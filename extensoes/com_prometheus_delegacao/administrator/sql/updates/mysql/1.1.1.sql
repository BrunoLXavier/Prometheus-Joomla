-- O motivo da troca do responsável pela execução (RN-35, decisão 4C): só na delegação da execução feita com a execução
-- já aceita; nulo nas outras e nas delegações antigas.
ALTER TABLE `#__prometheus_delegacao_delegacao` ADD COLUMN `motivo_da_troca` TEXT NULL AFTER `justificativa`;
