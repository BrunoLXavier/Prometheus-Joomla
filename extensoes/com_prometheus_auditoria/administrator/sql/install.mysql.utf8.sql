-- Trilha de auditoria (RD-05, RD-12, RS-08): só recebe linhas novas, pela AuditoriaJoomla da biblioteca e pelo
-- plg_content_prometheusauditoria; nenhuma tela a edita ou apaga. antes e depois são JSON só com os campos que
-- mudaram; o campo da RN-51 entra mascarado. criado em UTC; usuario_id 0 é o sistema (linha de comando, agendador).
CREATE TABLE IF NOT EXISTS `#__prometheus_auditoria_evento` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `contexto` VARCHAR(150) NOT NULL,
  `registro_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `acao` VARCHAR(40) NOT NULL,
  `usuario_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `antes` MEDIUMTEXT NOT NULL,
  `depois` MEDIUMTEXT NOT NULL,
  `motivo` TEXT NULL,
  `criado` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_registro` (`contexto`, `registro_id`),
  KEY `idx_criado` (`criado`),
  KEY `idx_usuario` (`usuario_id`),
  KEY `idx_acao` (`acao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Histórico de status (RN-73): cada transição do workflow, gravada pelo plg_workflow_prometheus pelo serviço deste
-- componente (tarefa 1.11). Não se edita nem se apaga.
CREATE TABLE IF NOT EXISTS `#__prometheus_auditoria_status_historico` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `contexto` VARCHAR(150) NOT NULL,
  `registro_id` INT UNSIGNED NOT NULL,
  `transicao_id` INT UNSIGNED NOT NULL,
  `de_estagio_id` INT UNSIGNED NULL,
  `para_estagio_id` INT UNSIGNED NOT NULL,
  `usuario_id` INT UNSIGNED NOT NULL DEFAULT 0,
  `motivo` TEXT NULL,
  `criado` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_registro` (`contexto`, `registro_id`),
  KEY `idx_criado` (`criado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
