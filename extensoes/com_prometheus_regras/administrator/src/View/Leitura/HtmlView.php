<?php

namespace Prometheus\Component\Regras\Administrator\View\Leitura;

use Joomla\CMS\Form\Form;
use Prometheus\Biblioteca\Joomla\Mvc\VisaoDeLeitura;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;
use Prometheus\Component\Regras\Administrator\Model\RotuloDoRequisito;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Consulta só para leitura do registro, aberta pela referência de outra lista ou ficha (ADR 0018). O requisito se
 * mostra pelo nome que o componente dono lhe dá, nunca pelo código (ADR 0016), que só o cadastro usa.
 */
class HtmlView extends VisaoDeLeitura
{
    protected const string OPCAO = RegrasComponent::OPCAO;

    protected const array FICHAS = ['requisito'];

    protected function nomeDoRegistro(\stdClass $item): string
    {
        return RotuloDoRequisito::nome($item);
    }

    protected function ajustarFormulario(Form $formulario): void
    {
        $formulario->removeField('codigo');
    }
}
