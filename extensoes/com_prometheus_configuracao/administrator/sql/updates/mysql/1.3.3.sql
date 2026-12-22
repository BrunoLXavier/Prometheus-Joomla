-- "Usado em" dos domínios das Empresas sem o nome técnico do componente; só o texto que a semente gravou muda.
UPDATE `#__prometheus_configuracao_dominio`
   SET `usado_em` = 'Empresas e contratos anteriores'
 WHERE `usado_em` = 'Empresas e contratos anteriores (com_prometheus_empresas)';
