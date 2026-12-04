<?php

namespace Prometheus\Component\Empresas\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Empresas\Administrator\Aplicacao\Porta\SiglasDasRaizes;
use Prometheus\Component\Empresas\Administrator\Dominio\EmpresaRecusada;
use Prometheus\Component\Empresas\Administrator\Dominio\GeradorDeSigla;

/**
 * Sigla da raiz (RF-ORG-006, decisão 6B): gerada na gravação da primeira empresa da raiz, na mesma transação, e
 * auditada na trilha dessa empresa. A raiz que já tem sigla (a unidade gravada antes da matriz, ponto de atenção 3)
 * fica com ela. Na corrida de duas raízes que gerariam a mesma sigla, o índice único decide e a segunda tenta o
 * algarismo seguinte, sem erro para quem grava (ponto de atenção 2).
 */
final class GerarSiglaDaRaiz
{
    /**
     * @param   string  $contexto  Contexto da empresa na trilha (com_prometheus_empresas.empresa).
     */
    public function __construct(
        private readonly SiglasDasRaizes $siglas,
        private readonly Auditoria $auditoria,
        private readonly string $contexto
    ) {
    }

    /**
     * @return  string  A sigla da raiz, a que já existia ou a gerada agora.
     *
     * @throws  EmpresaRecusada  SEM_SIGLA: a razão social não dá sigla, ou nenhuma tentativa ficou livre.
     */
    public function executar(PedidoDeSigla $pedido): string
    {
        $existente = $this->siglas->daRaiz($pedido->raiz);

        if ($existente !== null) {
            return $existente;
        }

        foreach (GeradorDeSigla::candidatas($pedido->razaoSocial) as $sigla) {
            $reserva = $this->siglas->reservar($pedido->raiz, $sigla);

            if ($reserva === SiglasDasRaizes::RESERVADA) {
                $this->auditar($pedido, $sigla);

                return $sigla;
            }

            // Outra gravação deu a sigla a esta mesma raiz: a leitura comum veria a foto da transação, sem ela. Com a
            // sigla de outra raiz, tenta a seguinte.
            if ($reserva === SiglasDasRaizes::RAIZ_OCUPADA) {
                return $this->siglas->daRaizConfirmada($pedido->raiz)
                    ?? throw new EmpresaRecusada(EmpresaRecusada::SEM_SIGLA);
            }
        }

        throw new EmpresaRecusada(EmpresaRecusada::SEM_SIGLA);
    }

    private function auditar(PedidoDeSigla $pedido, string $sigla): void
    {
        $this->auditoria->registrar(
            (new EventoDeAuditoria($this->contexto, $pedido->empresaId, AcaoAuditada::CRIACAO, $pedido->usuarioId))
                ->comValores([], ['sigla' => $sigla, 'raiz' => $pedido->raiz])
        );
    }
}
