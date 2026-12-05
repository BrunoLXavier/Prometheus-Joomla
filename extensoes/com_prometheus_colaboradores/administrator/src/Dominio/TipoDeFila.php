<?php

namespace Prometheus\Component\Colaboradores\Administrator\Dominio;

/**
 * As duas filas de cada área (RN-37, decisão 3A): a de condução, dos aptos a conduzir prospecções, e a de execução,
 * dos aptos a executar projetos.
 */
enum TipoDeFila: string
{
    case Conducao = 'conducao';
    case Execucao = 'execucao';
}
