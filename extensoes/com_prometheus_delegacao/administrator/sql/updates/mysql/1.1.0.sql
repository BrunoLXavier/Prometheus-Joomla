-- A delegação da execução (decisão 4A): uma aberta por prospecção e tipo, no lugar de uma por prospecção. A conferência
-- de que não há duas abertas no mesmo tipo é o índice antigo, único só em aberta_de: com ele, nenhuma prospecção tem
-- duas abertas de tipo nenhum. A troca vai num só ALTER TABLE: se o índice novo não se criasse, o antigo ficaria.
ALTER TABLE `#__prometheus_delegacao_delegacao` DROP INDEX `idx_aberta`, ADD UNIQUE KEY `idx_aberta` (`aberta_de`, `tipo`);
