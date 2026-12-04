<?php

namespace Prometheus\Component\Empresas\Administrator\Model;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do contrato anterior (RF-ORG-004).
 */
class ContratoModel extends FichaDoCadastro
{
    protected const string FORMULARIO = 'contrato';

    /** A empresa do contrato não muda depois de criado (a recusa por empresa inativa vale para a de origem). */
    protected const IMUTAVEIS = ['empresa_id'];
}
