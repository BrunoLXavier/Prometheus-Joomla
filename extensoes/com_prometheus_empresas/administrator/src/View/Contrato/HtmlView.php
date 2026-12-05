<?php

namespace Prometheus\Component\Empresas\Administrator\View\Contrato;

use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;
use Prometheus\Component\Empresas\Administrator\View\FichaDoCadastro;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do contrato anterior (RF-ORG-004).
 */
class HtmlView extends FichaDoCadastro
{
    protected const string FICHA         = 'contrato';
    protected const string LISTA         = 'contratos';
    protected const string CONTEXTO      = Contexto::EMPRESAS_CONTRATO;
    protected const string AVISO_INATIVO = 'COM_PROMETHEUS_EMPRESAS_CONTRATO_INATIVO_DESDE';
    protected const string TITULO_NOVO   = 'COM_PROMETHEUS_EMPRESAS_CONTRATO_NOVO';
    protected const string TITULO_EDITAR = 'COM_PROMETHEUS_EMPRESAS_CONTRATO_EDITAR';

    protected function podeGravar(bool $novo): bool
    {
        return $this->getCurrentUser()->authorise(EmpresasComponent::ACAO_DO_CONTRATO, EmpresasComponent::OPCAO);
    }

    /**
     * @return  array<string, string>
     */
    protected function acoesComMotivo(): array
    {
        return EmpresasComponent::ACOES_DO_CONTRATO;
    }

    public function nomeDoRegistro(): string
    {
        return (string) $this->item->numero;
    }
}
