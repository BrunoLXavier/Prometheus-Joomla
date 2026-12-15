ALTER TABLE `#__prometheus_regras_dispensa`
  DROP COLUMN `motivo_inativacao`,
  DROP COLUMN `checked_out`,
  DROP COLUMN `checked_out_time`,
  COMMENT = 'Dispensa não se inativa nem tem check-out. created e created_by são preenchidos pela tabela do Joomla; o dado de negócio de quem concedeu e de quando é concedida_por e concedida_em.';
