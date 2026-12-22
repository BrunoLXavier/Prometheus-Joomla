<?php

namespace Prometheus\Biblioteca\Evento;

/**
 * Contextos dos registros (com_prometheus_<capacidade>.<entidade>), como o com_workflow, a ficha e a auditoria os
 * nomeiam. Ficam aqui para que um componente atenda o registro de outro sem depender das classes dele; cada componente
 * acrescenta os seus quando é criado.
 */
final class Contexto
{
    /**
     * Item da prova de conceito (com_prometheus_poc), que sai do pacote na tarefa 1.4.
     */
    public const POC_ITEM = 'com_prometheus_poc.item';

    /**
     * Cadastros do com_prometheus_configuracao.
     */
    public const CONFIGURACAO_DOMINIO = 'com_prometheus_configuracao.dominio';
    public const CONFIGURACAO_VALOR   = 'com_prometheus_configuracao.valor';
    public const CONFIGURACAO_MOEDA   = 'com_prometheus_configuracao.moeda';
    public const CONFIGURACAO_COTACAO = 'com_prometheus_configuracao.cotacao';

    /**
     * Cadastros do com_prometheus_regras.
     */
    public const REGRAS_PARAMETRO = 'com_prometheus_regras.parametro';
    public const REGRAS_REQUISITO = 'com_prometheus_regras.requisito';
    public const REGRAS_DISPENSA  = 'com_prometheus_regras.dispensa';

    /**
     * Termo do dicionário do com_prometheus_termos.
     */
    public const TERMOS_TERMO = 'com_prometheus_termos.termo';

    /**
     * Cadastros do com_prometheus_empresas.
     */
    public const EMPRESAS_EMPRESA  = 'com_prometheus_empresas.empresa';
    public const EMPRESAS_CONTRATO = 'com_prometheus_empresas.contrato';

    /**
     * Contato do com_prometheus_contatos.
     */
    public const CONTATOS_CONTATO = 'com_prometheus_contatos.contato';

    /**
     * Cadastros do com_prometheus_colaboradores.
     */
    public const COLABORADORES_COLABORADOR = 'com_prometheus_colaboradores.colaborador';
    public const COLABORADORES_FILA        = 'com_prometheus_colaboradores.fila';

    public const PROSPECCOES_PROSPECCAO = 'com_prometheus_prospeccoes.prospeccao';

    public const DELEGACAO_DELEGACAO = 'com_prometheus_delegacao.delegacao';

    /**
     * Registros do com_prometheus_demandas (os mesmos do Contextos dele).
     */
    public const DEMANDAS_DEMANDA  = 'com_prometheus_demandas.demanda';
    public const DEMANDAS_RESPOSTA = 'com_prometheus_demandas.resposta';
    public const DEMANDAS_VERSAO   = 'com_prometheus_demandas.versao';

    /**
     * Pedido de privacidade do núcleo (com_privacy), confirmado pelo titular na página do com_prometheus_contatos.
     */
    public const PRIVACIDADE_PEDIDO = 'com_privacy.request';
}
