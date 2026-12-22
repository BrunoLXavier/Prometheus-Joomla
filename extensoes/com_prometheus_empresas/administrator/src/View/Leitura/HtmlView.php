<?php

namespace Prometheus\Component\Empresas\Administrator\View\Leitura;

use Prometheus\Biblioteca\Joomla\Mvc\VisaoDeLeitura;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Consulta só para leitura do registro, aberta pela referência de outra lista ou ficha (ADR 0018).
 */
class HtmlView extends VisaoDeLeitura
{
    protected const string OPCAO = EmpresasComponent::OPCAO;

    protected const array FICHAS = ['empresa', 'contrato'];

    protected const string CAMPO_DO_NOME = 'razao_social';

    /**
     * O contrato não tem razão social: o título da consulta é o número dele.
     */
    protected function nomeDoRegistro(\stdClass $item): string
    {
        return parent::nomeDoRegistro($item) ?: trim((string) ($item->numero ?? ''));
    }
}
