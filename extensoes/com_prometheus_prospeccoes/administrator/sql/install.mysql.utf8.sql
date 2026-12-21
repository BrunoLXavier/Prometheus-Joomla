-- Prospecções (C01 a C03, C09 a C12, C15, C16, C37). O código interno PROS-AAAA-NNNN e o número da raiz do CNPJ no
-- ano saem dos sequenciais e não mudam; a identificação SIGLA-NNN/AAAA se calcula na leitura com a sigla atual da raiz. A
-- empresa é fixa depois da criação. O status é o estágio no com_workflow. Os códigos de domínio são do valor
-- (porta_entrada, papel_organizacao, area, natureza_servico, tag, temperatura, resultado_aderencia); áreas de apoio
-- e tags guardam a lista de códigos separada por vírgula. A apresentação (C16): percepcoes_registradas_em é o instante
-- (UTC) em que o servidor gravou as percepções, que dá a marca de atraso. A temperatura (D-28): as seis respostas
-- (código do valor no domínio resposta_temperatura_q1 a _q6), e a última avaliação, com a soma, o fator, os pontos, o
-- mínimo de Quente que valia, quando e em que momento ('respostas', 'registro' ou o código do status a que a
-- prospecção chegou). As observações (decisão 6C) são a única seção que se edita em status final. A Solução técnica
-- (etapa 3): a faixa mínima e a máxima em dinheiro (valor, moeda e, fora da moeda base, cotação e data da cotação), o
-- prazo em meses, a data da apresentação formal, a justificativa estratégica e a última faixa máxima avisada (na moeda
-- base). O Valor e a trilha simplificada se calculam na leitura, nunca se gravam; a contratação (domínio
-- modelo_contratacao) e o potencial de propriedade intelectual (1 sim, 0 não) entram na trilha. A seção Comercial
-- (etapa 4): a contratação e o Agente da DICAP (colaborador); o valor por fonte fica na tabela das fontes de receita.
-- A Proposta (etapa 5): os bolsistas previstos, a cláusula de propriedade intelectual acordada (com o potencial Sim) e
-- o link do registro nos sistemas corporativos (https); os parceiros de PD&I ficam na tabela deles. O aceite (etapa
-- 6): o valor final em dinheiro, o tipo (domínio tipo_evidencia_aceite) e a referência da evidência (texto curto,
-- nunca o documento, RN-51), a data da decisão e as lições aprendidas, que o encerramento sem conversão também usa,
-- com a causa principal (domínio motivo_nao_conversao). Na Aceita (decisão 5C), o contrato: a data de assinatura e o
-- número; e a passagem à execução (C31): o responsável pela execução (colaborador) e a data da delegação, que só a
-- Delegação grava, pelo serviço público, quando a delegação da execução é aceita.
CREATE TABLE IF NOT EXISTS `#__prometheus_prospeccoes_prospeccao` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `codigo` VARCHAR(20) NOT NULL,
  `numero_cliente` INT UNSIGNED NOT NULL,
  `ano` SMALLINT UNSIGNED NOT NULL,
  `data_abertura` DATE NOT NULL,
  `empresa_id` INT UNSIGNED NOT NULL,
  `papel_principal` VARCHAR(100) NULL,
  `porta_entrada` VARCHAR(100) NOT NULL,
  `lider_id` INT UNSIGNED NOT NULL,
  `agente_negocios_id` INT UNSIGNED NULL,
  `demanda_id` INT UNSIGNED NULL,
  `area` VARCHAR(100) NULL,
  `areas_apoio` VARCHAR(1000) NULL,
  `tags` VARCHAR(2000) NULL,
  `temperatura` VARCHAR(100) NULL,
  `natureza` VARCHAR(100) NULL,
  `resultado_aderencia` VARCHAR(100) NULL,
  `justificativa_aderencia` TEXT NULL,
  `decisao_aderencia` VARCHAR(100) NULL,
  `trl_inicial` TINYINT UNSIGNED NULL,
  `link_pasta` VARCHAR(500) NULL,
  `link_canal` VARCHAR(500) NULL,
  `formato_apresentacao` VARCHAR(100) NULL,
  `data_apresentacao` DATE NULL,
  `data_visita` DATE NULL,
  `ambientes_visitados` TEXT NULL,
  `percepcoes_oportunidades` TEXT NULL,
  `percepcoes_registradas_em` DATETIME NULL,
  `data_resumo_cliente` DATE NULL,
  `temperatura_q1` VARCHAR(20) NULL,
  `temperatura_q2` VARCHAR(20) NULL,
  `temperatura_q3` VARCHAR(20) NULL,
  `temperatura_q4` VARCHAR(20) NULL,
  `temperatura_q5` VARCHAR(20) NULL,
  `temperatura_q6` VARCHAR(20) NULL,
  `temperatura_soma` SMALLINT UNSIGNED NULL,
  `temperatura_fator` DECIMAL(6,3) NULL,
  `temperatura_pontos` DECIMAL(8,3) NULL,
  `temperatura_corte` DECIMAL(8,3) NULL,
  `temperatura_avaliada_em` DATETIME NULL,
  `temperatura_momento` VARCHAR(30) NULL,
  `faixa_minima_valor` DECIMAL(20,4) NULL,
  `faixa_minima_moeda` CHAR(3) NULL,
  `faixa_minima_cotacao` DECIMAL(20,8) NULL,
  `faixa_minima_data_cotacao` DATE NULL,
  `faixa_maxima_valor` DECIMAL(20,4) NULL,
  `faixa_maxima_moeda` CHAR(3) NULL,
  `faixa_maxima_cotacao` DECIMAL(20,8) NULL,
  `faixa_maxima_data_cotacao` DATE NULL,
  `prazo_meses` SMALLINT UNSIGNED NULL,
  `data_apresentacao_formal` DATE NULL,
  `justificativa_estrategica` TEXT NULL,
  `faixa_avisada` DECIMAL(20,4) NULL,
  `contratacao` VARCHAR(100) NULL,
  `agente_dicap_id` INT UNSIGNED NULL,
  `potencial_pi` TINYINT UNSIGNED NULL,
  `bolsistas_previstos` SMALLINT UNSIGNED NULL,
  `clausula_pi` TEXT NULL,
  `link_sistemas_corporativos` VARCHAR(500) NULL,
  `valor_final_valor` DECIMAL(20,4) NULL,
  `valor_final_moeda` CHAR(3) NULL,
  `valor_final_cotacao` DECIMAL(20,8) NULL,
  `valor_final_data_cotacao` DATE NULL,
  `tipo_evidencia_aceite` VARCHAR(100) NULL,
  `evidencia_aceite` VARCHAR(500) NULL,
  `data_decisao` DATE NULL,
  `licoes_aprendidas` TEXT NULL,
  `causa_nao_conversao` VARCHAR(100) NULL,
  `data_assinatura` DATE NULL,
  `numero_contrato` VARCHAR(100) NULL,
  `responsavel_execucao_id` INT UNSIGNED NULL,
  `data_delegacao_execucao` DATE NULL,
  `observacoes` TEXT NULL,
  `situacao` VARCHAR(12) NOT NULL DEFAULT 'ativo',
  `motivo_inativacao` TEXT NULL,
  `checked_out` INT UNSIGNED NULL,
  `checked_out_time` DATETIME NULL,
  `created` DATETIME NOT NULL,
  `created_by` INT UNSIGNED NOT NULL DEFAULT 0,
  `modified` DATETIME NOT NULL,
  `modified_by` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_codigo` (`codigo`),
  KEY `idx_empresa` (`empresa_id`),
  KEY `idx_lider` (`lider_id`),
  KEY `idx_agente` (`agente_negocios_id`),
  KEY `idx_checkout` (`checked_out`),
  KEY `idx_situacao` (`situacao`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Valor por fonte de receita (etapa 4, RN-28): o código do valor no domínio fonte_receita, uma vez por prospecção,
-- com o dinheiro (valor, moeda e, fora da moeda base, cotação e data da cotação). A fonte tirada da lista se inativa.
CREATE TABLE IF NOT EXISTS `#__prometheus_prospeccoes_prospeccao_fonte_receita` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prospeccao_id` INT UNSIGNED NOT NULL,
  `fonte` VARCHAR(100) NOT NULL,
  `valor` DECIMAL(20,4) NOT NULL,
  `moeda` CHAR(3) NOT NULL,
  `cotacao` DECIMAL(20,8) NULL,
  `data_cotacao` DATE NULL,
  `ativo` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_prospeccao_fonte` (`prospeccao_id`, `fonte`),
  CONSTRAINT `fk_prometheus_prospeccoes_fonte_receita` FOREIGN KEY (`prospeccao_id`)
    REFERENCES `#__prometheus_prospeccoes_prospeccao` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Parceiros de PD&I da Proposta (etapa 5, C21): a empresa (do cadastro das Empresas), uma vez por prospecção, o tipo
-- (domínio tipo_parceiro_pdi) e o repasse em dinheiro, opcional (valor, moeda e, fora da moeda base, cotação e data
-- da cotação). O parceiro tirado da lista se inativa.
CREATE TABLE IF NOT EXISTS `#__prometheus_prospeccoes_prospeccao_parceiro` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prospeccao_id` INT UNSIGNED NOT NULL,
  `empresa_id` INT UNSIGNED NOT NULL,
  `tipo` VARCHAR(100) NOT NULL,
  `valor` DECIMAL(20,4) NULL,
  `moeda` CHAR(3) NULL,
  `cotacao` DECIMAL(20,8) NULL,
  `data_cotacao` DATE NULL,
  `ativo` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_prospeccao_empresa` (`prospeccao_id`, `empresa_id`),
  KEY `idx_empresa` (`empresa_id`),
  CONSTRAINT `fk_prometheus_prospeccoes_parceiro` FOREIGN KEY (`prospeccao_id`)
    REFERENCES `#__prometheus_prospeccoes_prospeccao` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Receita prevista por ano do contrato (Aceita, RN-30): o ano civil, uma vez por prospecção, com o dinheiro (valor,
-- moeda e, fora da moeda base, cotação e data da cotação). O ano tirado da lista se inativa.
CREATE TABLE IF NOT EXISTS `#__prometheus_prospeccoes_prospeccao_receita_ano` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prospeccao_id` INT UNSIGNED NOT NULL,
  `ano` SMALLINT UNSIGNED NOT NULL,
  `valor` DECIMAL(20,4) NOT NULL,
  `moeda` CHAR(3) NOT NULL,
  `cotacao` DECIMAL(20,8) NULL,
  `data_cotacao` DATE NULL,
  `ativo` TINYINT NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_prospeccao_ano` (`prospeccao_id`, `ano`),
  CONSTRAINT `fk_prometheus_prospeccoes_receita_ano` FOREIGN KEY (`prospeccao_id`)
    REFERENCES `#__prometheus_prospeccoes_prospeccao` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Checklist de handoff (RN-40, D-15, C31): uma marca por item feito (código do domínio item_handoff), com a data (não
-- futura), a observação curta (resumo ou link, nunca o documento, RN-51), o autor e o instante (UTC). Desmarcar
-- inativa a marca, com motivo na auditoria; marcar de novo cria outra. Uma marca ativa por item.
CREATE TABLE IF NOT EXISTS `#__prometheus_prospeccoes_handoff_item` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prospeccao_id` INT UNSIGNED NOT NULL,
  `item` VARCHAR(100) NOT NULL,
  `data` DATE NOT NULL,
  `observacao` TEXT NULL,
  `autor` INT UNSIGNED NOT NULL,
  `instante` DATETIME NOT NULL,
  `ativo` TINYINT NOT NULL DEFAULT 1,
  `marca_ativa` VARCHAR(100) AS (IF(`ativo` = 1, `item`, NULL)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_prospeccao_marca_ativa` (`prospeccao_id`, `marca_ativa`),
  CONSTRAINT `fk_prometheus_prospeccoes_handoff_item` FOREIGN KEY (`prospeccao_id`)
    REFERENCES `#__prometheus_prospeccoes_prospeccao` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- A marca do aviso do ticket médio por pessoa (RN-11, decisão 8B): quem da Coordenação recebeu o aviso de qual faixa
-- máxima (decimal na moeda base) de uma prospecção, e quando (UTC). Uma marca por prospecção, pessoa e faixa: ninguém
-- recebe duas vezes o aviso da mesma faixa. Dado técnico, que acompanha a prospecção.
CREATE TABLE IF NOT EXISTS `#__prometheus_prospeccoes_ticket_aviso` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prospeccao_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `faixa` DECIMAL(20,4) NOT NULL,
  `enviado_em` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_prospeccao_pessoa_faixa` (`prospeccao_id`, `user_id`, `faixa`),
  CONSTRAINT `fk_prometheus_prospeccoes_ticket_aviso` FOREIGN KEY (`prospeccao_id`)
    REFERENCES `#__prometheus_prospeccoes_prospeccao` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Sequenciais por ano: escopo vazio para o código interno, a raiz do CNPJ para o número da empresa no ano.
CREATE TABLE IF NOT EXISTS `#__prometheus_prospeccoes_prospeccao_sequencia` (
  `escopo` VARCHAR(8) NOT NULL,
  `ano` SMALLINT UNSIGNED NOT NULL,
  `ultimo` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`escopo`, `ano`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Pessoas da prospecção (C02, C09): um colaborador ou um contato, com o grupo calculado ao gravar e o ponto focal.
CREATE TABLE IF NOT EXISTS `#__prometheus_prospeccoes_prospeccao_pessoa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prospeccao_id` INT UNSIGNED NOT NULL,
  `colaborador_id` INT UNSIGNED NULL,
  `contato_id` INT UNSIGNED NULL,
  `grupo` VARCHAR(30) NOT NULL,
  `ponto_focal` TINYINT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_prospeccao` (`prospeccao_id`),
  KEY `idx_colaborador` (`colaborador_id`),
  KEY `idx_contato` (`contato_id`),
  CONSTRAINT `fk_prometheus_prospeccoes_pessoa` FOREIGN KEY (`prospeccao_id`)
    REFERENCES `#__prometheus_prospeccoes_prospeccao` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Empresas vinculadas (C10): as outras empresas, com o papel, nunca a principal.
CREATE TABLE IF NOT EXISTS `#__prometheus_prospeccoes_prospeccao_empresa` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `prospeccao_id` INT UNSIGNED NOT NULL,
  `empresa_id` INT UNSIGNED NOT NULL,
  `papel` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_prospeccao_empresa` (`prospeccao_id`, `empresa_id`),
  KEY `idx_empresa` (`empresa_id`),
  CONSTRAINT `fk_prometheus_prospeccoes_empresa` FOREIGN KEY (`prospeccao_id`)
    REFERENCES `#__prometheus_prospeccoes_prospeccao` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- Códigos que a semente já tratou (domínios, valores e requisitos): o que o Administrador excluiu não volta.
CREATE TABLE IF NOT EXISTS `#__prometheus_prospeccoes_semeado` (
  `codigo` VARCHAR(150) NOT NULL,
  `semeado` DATETIME NOT NULL,
  PRIMARY KEY (`codigo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;

-- O estágio do com_workflow de cada status, gravado pela semente que cria o fluxo: o status se lê pelo id do estágio,
-- e o Administrador pode renomear o estágio sem a régua e os requisitos se perderem.
CREATE TABLE IF NOT EXISTS `#__prometheus_prospeccoes_estagio` (
  `status` VARCHAR(30) NOT NULL,
  `estagio_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`status`),
  UNIQUE KEY `idx_estagio` (`estagio_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci;
