-- Delegações da condução e da execução (RF-DEL-002 a 009, RN-34, RN-35, RN-37, RN-38): a pendente até a resposta de
-- quem recebe, a exceção da fila esgotada sem designar e a sugestão do redirecionamento pela área (origem
-- redirecionamento, sem designado até alguém assumir). A carga, o limite e os desvios (carga cheia, fila esgotada, fora da ordem da fila) são os do momento
-- da delegação. A coluna aberta_de é a prospecção enquanto a linha está pendente ou sugerida: o índice único dela com o
-- tipo deixa uma só aberta por prospecção e tipo, mesmo com duas gravações ao mesmo tempo. O motivo da troca só existe na
-- delegação da execução feita com a execução já aceita (RN-35, decisão 4C). Datas em UTC.
CREATE TABLE IF NOT EXISTS `#__prometheus_delegacao_delegacao` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prospeccao_id` INT UNSIGNED NOT NULL,
  `tipo` VARCHAR(10) NOT NULL DEFAULT 'conducao',
  `origem` VARCHAR(20) NOT NULL DEFAULT 'delegacao',
  `colaborador_id` INT UNSIGNED NULL,
  `area` VARCHAR(100) NOT NULL,
  `situacao` VARCHAR(12) NOT NULL,
  `aberta_de` INT UNSIGNED AS (IF(`situacao` IN ('pendente', 'sugerida'), `prospeccao_id`, NULL)) STORED,
  `sugerido_id` INT UNSIGNED NULL,
  `carga` INT UNSIGNED NULL,
  `limite` INT UNSIGNED NULL,
  `carga_cheia` TINYINT(1) NOT NULL DEFAULT 0,
  `fila_esgotada` TINYINT(1) NOT NULL DEFAULT 0,
  `desvio_da_fila` TINYINT(1) NOT NULL DEFAULT 0,
  `decisao` VARCHAR(100) NULL,
  `justificativa` TEXT NULL,
  `motivo_da_troca` TEXT NULL,
  `delegado_por` INT UNSIGNED NOT NULL,
  `delegado_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_aberta` (`aberta_de`, `tipo`),
  KEY `idx_prospeccao` (`prospeccao_id`),
  KEY `idx_colaborador_situacao` (`colaborador_id`, `situacao`),
  KEY `idx_delegado_por` (`delegado_por`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- A resposta de cada delegação, uma só (RF-DEL-008): aceita, recusada (com motivo) ou cancelada (com motivo); na
-- sugestão, assumida (aceita) ou fechada (cancelada). O aceite marca a data da delegação (RN-02).
CREATE TABLE IF NOT EXISTS `#__prometheus_delegacao_resposta` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `delegacao_id` INT UNSIGNED NOT NULL,
  `situacao` VARCHAR(12) NOT NULL,
  `motivo` TEXT NULL,
  `respondida_por` INT UNSIGNED NOT NULL,
  `respondida_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_delegacao` (`delegacao_id`),
  CONSTRAINT `fk_prometheus_delegacao_resposta_delegacao` FOREIGN KEY (`delegacao_id`)
    REFERENCES `#__prometheus_delegacao_delegacao` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Códigos que a semente do componente já tratou (domínios, valores e modelos de e-mail): o que o Administrador mudou
-- ou excluiu definitivamente não volta na atualização seguinte.
CREATE TABLE IF NOT EXISTS `#__prometheus_delegacao_semeado` (
  `codigo` VARCHAR(150) NOT NULL,
  `semeado` DATETIME NOT NULL,
  PRIMARY KEY (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
