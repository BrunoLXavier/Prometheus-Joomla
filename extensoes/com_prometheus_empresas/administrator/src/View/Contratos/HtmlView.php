<?php

namespace Prometheus\Component\Empresas\Administrator\View\Contratos;

use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;
use Prometheus\Component\Empresas\Administrator\View\ListaDoCadastro;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista dos contratos anteriores (RF-ORG-004), com as permissões de quem mantém contratos.
 */
class HtmlView extends ListaDoCadastro
{
    protected const string TITULO = 'COM_PROMETHEUS_EMPRESAS_CONTRATOS_TITULO';
    protected const string LISTA  = 'contratos';
    protected const string FICHA  = 'contrato';

    protected function podeCriar(): bool
    {
        return $this->getCurrentUser()->authorise(EmpresasComponent::ACAO_DO_CONTRATO, EmpresasComponent::OPCAO);
    }

    protected function acoes(): array
    {
        return EmpresasComponent::ACOES_DO_CONTRATO;
    }
}
