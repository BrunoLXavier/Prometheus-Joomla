-- As observações da prospecção (decisão 6C): a única seção que se edita em status final.
ALTER TABLE `#__prometheus_prospeccoes_prospeccao` ADD COLUMN `observacoes` TEXT NULL AFTER `temperatura_momento`;
