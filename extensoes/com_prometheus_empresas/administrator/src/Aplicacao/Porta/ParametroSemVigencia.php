<?php

namespace Prometheus\Component\Empresas\Administrator\Aplicacao\Porta;

/**
 * O período da empresa nova (RN-25) não tem valor vigente nas Regras, ou as Regras não respondem: a empresa nova não
 * se calcula. Separada das outras recusas do cálculo, que têm mensagem própria.
 */
final class ParametroSemVigencia extends \DomainException
{
}
