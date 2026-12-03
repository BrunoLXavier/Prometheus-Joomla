-- Inativação com motivo (tarefa 1.3): situação ativo/inativo e o motivo da inativação.
ALTER TABLE `#__prometheus_poc_itens`
  ADD COLUMN `situacao` VARCHAR(10) NOT NULL DEFAULT 'ativo' AFTER `titulo`,
  ADD COLUMN `motivo_inativacao` TEXT NULL AFTER `situacao`,
  ADD KEY `idx_situacao` (`situacao`);
