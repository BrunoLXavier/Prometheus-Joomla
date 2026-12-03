-- Último sinal de vida de cada tela de edição aberta (RF-BAS-005): dado técnico, não registro de negócio. Uma linha por
-- registro aberto; quem pega a posse sobrescreve a linha. A tarefa agendada do plugin encerra a posse sem sinal além
-- de bloqueio.expira_minutos e apaga a linha. ultimo_sinal em UTC.
CREATE TABLE IF NOT EXISTS `#__prometheus_bloqueio_sinal` (
  `contexto` VARCHAR(150) NOT NULL,
  `registro_id` INT UNSIGNED NOT NULL,
  `usuario_id` INT UNSIGNED NOT NULL,
  `ultimo_sinal` DATETIME NOT NULL,
  PRIMARY KEY (`contexto`, `registro_id`),
  KEY `idx_ultimo_sinal` (`ultimo_sinal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
