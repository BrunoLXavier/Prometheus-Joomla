<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

use Prometheus\Biblioteca\ExclusaoDefinitiva\ExcluirDefinitivamente;
use Prometheus\Biblioteca\Inativacao\Inativar;
use Prometheus\Biblioteca\Inativacao\Reativar;

/**
 * Serviço público do componente (a classe Extension) que dá ao controlador base os casos de uso comuns de cada
 * contexto; o provider.php do componente os monta com os adaptadores.
 */
interface CasosDeUsoComuns
{
    /**
     * @param   string  $contexto  com_prometheus_<capacidade>.<entidade>.
     */
    public function inativar(string $contexto): Inativar;

    public function reativar(string $contexto): Reativar;

    public function excluirDefinitivamente(string $contexto): ExcluirDefinitivamente;
}
