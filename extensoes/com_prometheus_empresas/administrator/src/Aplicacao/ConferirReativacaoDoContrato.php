<?php

namespace Prometheus\Component\Empresas\Administrator\Aplicacao;

use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\CadastroDeEmpresas;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\ContratosAnteriores;
use Prometheus\Component\Empresas\Administrator\Dominio\ContratoRecusado;

/**
 * Antes de reativar um contrato anterior (manual 7.4): com a empresa inativa, o contrato inativo não se reativa.
 */
final class ConferirReativacaoDoContrato
{
    public function __construct(
        private readonly CadastroDeEmpresas $empresas,
        private readonly ContratosAnteriores $contratos
    ) {
    }

    /**
     * @throws  ContratoRecusado  EMPRESA_INATIVA. Contrato que não existe passa: o caso de uso comum o recusa.
     */
    public function executar(int $contratoId): void
    {
        $empresa = $this->contratos->empresaDe($contratoId);

        if ($empresa !== null && $this->empresas->ativa($empresa) === false) {
            throw new ContratoRecusado(ContratoRecusado::EMPRESA_INATIVA);
        }
    }
}
