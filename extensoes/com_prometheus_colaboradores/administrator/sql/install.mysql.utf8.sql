-- Colaboradores da equipe (RF-ORG-003, D-18, C34): a conta de acesso (usuário do Joomla, opcional, uma por
-- colaborador, obrigatória para quem é apto a conduzir ou a executar), o nome, o cargo, a trilha (código do domínio),
-- a formação e as aptidões. A carga é calculada a partir das prospecções (entrega 3), nunca gravada.
CREATE TABLE IF NOT EXISTS `#__prometheus_colaboradores_colaborador` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT UNSIGNED NULL,
  `nome` VARCHAR(255) NOT NULL DEFAULT '',
  `cargo` VARCHAR(200) NOT NULL DEFAULT '',
  `trilha` VARCHAR(100) NULL,
  `formacao` TEXT NULL,
  `apto_conduzir` TINYINT(1) NOT NULL DEFAULT 0,
  `apto_executar` TINYINT(1) NOT NULL DEFAULT 0,
  `situacao` VARCHAR(12) NOT NULL DEFAULT 'ativo',
  `motivo_inativacao` TEXT NULL,
  `checked_out` INT UNSIGNED NULL,
  `checked_out_time` DATETIME NULL,
  `created` DATETIME NOT NULL,
  `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
  `modified` DATETIME NOT NULL,
  `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_usuario` (`usuario_id`),
  KEY `idx_checkout` (`checked_out`),
  KEY `idx_situacao` (`situacao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- As áreas de enquadramento do colaborador (código do domínio area): uma principal e nenhuma ou mais de apoio.
CREATE TABLE IF NOT EXISTS `#__prometheus_colaboradores_colaborador_area` (
  `colaborador_id` INT UNSIGNED NOT NULL,
  `area` VARCHAR(100) NOT NULL,
  `principal` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`colaborador_id`, `area`),
  KEY `idx_area` (`area`),
  CONSTRAINT `fk_prometheus_colaboradores_area_colaborador` FOREIGN KEY (`colaborador_id`)
    REFERENCES `#__prometheus_colaboradores_colaborador` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- As competências, lista livre, na ordem em que foram escritas.
CREATE TABLE IF NOT EXISTS `#__prometheus_colaboradores_colaborador_competencia` (
  `colaborador_id` INT UNSIGNED NOT NULL,
  `competencia` VARCHAR(100) NOT NULL,
  `ordem` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`colaborador_id`, `competencia`),
  KEY `idx_competencia` (`competencia`),
  CONSTRAINT `fk_prometheus_colaboradores_competencia_colaborador` FOREIGN KEY (`colaborador_id`)
    REFERENCES `#__prometheus_colaboradores_colaborador` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Os setores com experiência: seções da CNAE, pelo código do domínio segmento_cnae (semeado pelas Empresas).
CREATE TABLE IF NOT EXISTS `#__prometheus_colaboradores_colaborador_setor` (
  `colaborador_id` INT UNSIGNED NOT NULL,
  `setor` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`colaborador_id`, `setor`),
  KEY `idx_setor` (`setor`),
  CONSTRAINT `fk_prometheus_colaboradores_setor_colaborador` FOREIGN KEY (`colaborador_id`)
    REFERENCES `#__prometheus_colaboradores_colaborador` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- As filas de cada área (RN-37, decisão 3A): a de condução e a de execução. A versão sobe a cada mudança da ordem
-- (entrada, saída, reordenação): reordenar com a versão lida antiga é recusado. O check-out é a reserva da fila para
-- quem a reordena (o bloqueio de edição da Base, que expira do mesmo jeito).
CREATE TABLE IF NOT EXISTS `#__prometheus_colaboradores_fila` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `area` VARCHAR(100) NOT NULL,
  `tipo` VARCHAR(10) NOT NULL,
  `versao` INT UNSIGNED NOT NULL DEFAULT 0,
  `checked_out` INT UNSIGNED NULL,
  `checked_out_time` DATETIME NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_area_tipo` (`area`, `tipo`),
  KEY `idx_checkout` (`checked_out`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- A posição guardada de cada colaborador na fila (especificação da entrega 2, "Ordem da fila guardada"): quem entra vai
-- para o fim, quem sai deixa as posições recompactadas. A entrada e a última designação (entrega 3) dão a ordem
-- automática; o ajuste manual marca quem a Coordenação moveu, até a próxima designação.
CREATE TABLE IF NOT EXISTS `#__prometheus_colaboradores_fila_posicao` (
  `fila_id` INT UNSIGNED NOT NULL,
  `colaborador_id` INT UNSIGNED NOT NULL,
  `posicao` INT UNSIGNED NOT NULL,
  `entrada` DATETIME NOT NULL,
  `ultima_designacao` DATETIME NULL,
  `ajuste_manual` TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`fila_id`, `colaborador_id`),
  KEY `idx_colaborador` (`colaborador_id`),
  CONSTRAINT `fk_prometheus_colaboradores_posicao_fila` FOREIGN KEY (`fila_id`)
    REFERENCES `#__prometheus_colaboradores_fila` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_prometheus_colaboradores_posicao_colaborador` FOREIGN KEY (`colaborador_id`)
    REFERENCES `#__prometheus_colaboradores_colaborador` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Códigos que a semente do componente já tratou (domínios, valores, parâmetros e filas): o que o Administrador mudou
-- ou excluiu definitivamente não volta na atualização seguinte.
CREATE TABLE IF NOT EXISTS `#__prometheus_colaboradores_semeado` (
  `codigo` VARCHAR(150) NOT NULL,
  `semeado` DATETIME NOT NULL,
  PRIMARY KEY (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
