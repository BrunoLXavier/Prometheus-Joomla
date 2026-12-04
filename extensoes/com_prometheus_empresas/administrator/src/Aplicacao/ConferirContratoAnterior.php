<?php

namespace Prometheus\Component\Empresas\Administrator\Aplicacao;

use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\CadastroDeEmpresas;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\ContratosAnteriores;
use Prometheus\Component\Empresas\Administrator\Dominio\ContratoRecusado;
use Prometheus\Component\Empresas\Administrator\Dominio\DataDoContrato;

/**
 * Antes de gravar um contrato anterior (RF-ORG-004): a data não é futura; o número não se repete na mesma empresa e
 * origem entre os ativos; contrato novo só em empresa ativa. O índice único do banco segura a corrida do número.
 */
final class ConferirContratoAnterior
{
    public function __construct(
        private readonly CadastroDeEmpresas $empresas,
        private readonly ContratosAnteriores $contratos,
        private readonly Relogio $relogio
    ) {
    }

    /**
     * @param   int               $id      O contrato que se grava; 0 se é novo.
     * @param   PedidoDeContrato  $pedido  Os campos que se conferem.
     *
     * @throws  ContratoRecusado  SEM_EMPRESA, EMPRESA_INATIVA, DATA_INVALIDA, DATA_FUTURA ou NUMERO_REPETIDO.
     */
    public function executar(int $id, PedidoDeContrato $pedido): void
    {
        // A empresa do contrato não muda depois de criado (campo imutável): na edição vale a gravada.
        $empresaId = $id > 0 ? ($this->contratos->empresaDe($id) ?? 0) : $pedido->empresaId;
        $ativa     = $this->empresas->ativa($empresaId);

        if ($ativa === null) {
            throw new ContratoRecusado(ContratoRecusado::SEM_EMPRESA);
        }

        if ($id === 0 && !$ativa) {
            throw new ContratoRecusado(ContratoRecusado::EMPRESA_INATIVA);
        }

        DataDoContrato::de($pedido->data, $this->relogio->agora());

        $repetido = $this->contratos->ativoComNumero($empresaId, $pedido->origem, trim($pedido->numero), $id);

        if ($repetido !== null) {
            throw new ContratoRecusado(ContratoRecusado::NUMERO_REPETIDO, $repetido);
        }
    }
}
