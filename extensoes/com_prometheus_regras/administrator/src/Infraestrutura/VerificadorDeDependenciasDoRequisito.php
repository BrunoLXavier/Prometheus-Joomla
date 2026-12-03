<?php

namespace Prometheus\Component\Regras\Administrator\Infraestrutura;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Prometheus\Biblioteca\ExclusaoDefinitiva\Dependencia;
use Prometheus\Biblioteca\ExclusaoDefinitiva\VerificadorDeDependencias;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O requisito com dispensa concedida não se exclui: a dispensa é registro do que se decidiu (RF-BAS-002).
 */
final class VerificadorDeDependenciasDoRequisito implements VerificadorDeDependencias
{
    public function __construct(private readonly RepositorioDeRequisitosJoomla $requisitos)
    {
    }

    public function dependencias(int $id): array
    {
        $dispensas = $this->requisitos->dispensas($id);

        if ($dispensas === 0) {
            return [];
        }

        $link = Route::_('index.php?option=com_prometheus_regras&view=dispensas', false);

        return [new Dependencia(Text::_('COM_PROMETHEUS_REGRAS_DEPENDENCIA_DISPENSAS'), $dispensas, $link)];
    }
}
