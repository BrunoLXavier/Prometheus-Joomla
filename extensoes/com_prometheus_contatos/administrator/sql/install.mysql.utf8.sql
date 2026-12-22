-- Contatos das empresas (RD-04, manual 7.4): nome, e-mail e telefone (ao menos um dos dois) e a finalidade do
-- tratamento, pelo código do valor do domínio. Situação ativo, inativo ou anonimizado: o anonimizado fica com nome,
-- e-mail, telefone, observações e finalidade vazios, só se consulta, e não se desfaz.
CREATE TABLE IF NOT EXISTS `#__prometheus_contatos_contato` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nome` VARCHAR(255) NOT NULL DEFAULT '',
  `email` VARCHAR(255) NOT NULL DEFAULT '',
  `telefone` VARCHAR(50) NOT NULL DEFAULT '',
  `finalidade` VARCHAR(100) NULL,
  `observacoes` TEXT NULL,
  `situacao` VARCHAR(12) NOT NULL DEFAULT 'ativo',
  `motivo_inativacao` TEXT NULL,
  `anonimizado` DATETIME NULL,
  `anonimizado_by` INT UNSIGNED NULL,
  `motivo_anonimizacao` TEXT NULL,
  `checked_out` INT UNSIGNED NULL,
  `checked_out_time` DATETIME NULL,
  `created` DATETIME NOT NULL,
  `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
  `modified` DATETIME NOT NULL,
  `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_email` (`email`),
  KEY `idx_checkout` (`checked_out`),
  KEY `idx_situacao` (`situacao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- As empresas a que o contato se liga, com o cargo em cada uma (especificação da entrega 2, "Escolhas do agente"). A
-- ligação é do contato: sai com a exclusão definitiva dele. A empresa com contato ligado não se exclui: o
-- com_prometheus_contatos responde pela dependência (RF-BAS-002) e, mesmo sem ele, o banco recusa (RESTRICT).
CREATE TABLE IF NOT EXISTS `#__prometheus_contatos_contato_empresa` (
  `contato_id` INT UNSIGNED NOT NULL,
  `empresa_id` INT UNSIGNED NOT NULL,
  `cargo` VARCHAR(200) NOT NULL DEFAULT '',
  PRIMARY KEY (`contato_id`, `empresa_id`),
  KEY `idx_empresa` (`empresa_id`),
  CONSTRAINT `fk_prometheus_contatos_ligacao_contato` FOREIGN KEY (`contato_id`)
    REFERENCES `#__prometheus_contatos_contato` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_prometheus_contatos_ligacao_empresa` FOREIGN KEY (`empresa_id`)
    REFERENCES `#__prometheus_empresas_empresa` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Códigos que a semente do componente já tratou (o domínio da finalidade e os valores dele): o que o Administrador
-- excluiu definitivamente não volta na atualização seguinte.
CREATE TABLE IF NOT EXISTS `#__prometheus_contatos_semeado` (
  `codigo` VARCHAR(150) NOT NULL,
  `semeado` DATETIME NOT NULL,
  PRIMARY KEY (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Tentativas de confirmar um pedido de privacidade pela página do site, por endereço IP e por e-mail (RS-21): a chave
-- é o HMAC do endereço com o segredo do site, nunca o endereço. Dado técnico, não registro de negócio: a tentativa que
-- sai da janela do limite (parâmetro privacidade.tentativas_minutos) é apagada na tentativa seguinte.
CREATE TABLE IF NOT EXISTS `#__prometheus_contatos_tentativa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `chave` CHAR(64) NOT NULL,
  `criada` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_chave_criada` (`chave`, `criada`),
  KEY `idx_criada` (`criada`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
