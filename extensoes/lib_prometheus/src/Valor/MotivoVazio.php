<?php

namespace Prometheus\Biblioteca\Valor;

/**
 * Ação que exige motivo (inativação, encerramento de bloqueio) pedida sem ele.
 */
final class MotivoVazio extends \DomainException
{
}
