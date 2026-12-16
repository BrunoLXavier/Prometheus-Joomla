-- A marca do requisito que a trilha simplificada dispensa (RN-67, decisão 8A); a semente de quem confere a liga.
ALTER TABLE `#__prometheus_regras_requisito_transicao`
  ADD COLUMN `dispensavel_pela_trilha` TINYINT NOT NULL DEFAULT 0 AFTER `grupo_dispensa`;
