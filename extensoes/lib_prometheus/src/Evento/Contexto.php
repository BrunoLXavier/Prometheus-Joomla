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
}
