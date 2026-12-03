<?php

namespace Prometheus\Biblioteca\Dominio;

/**
 * Inativação pedida de um valor de que o código depende (RD-19): o Administrador muda rótulo e ordem, não o inativa.
 */
final class ValorProtegido extends \DomainException
{
}
