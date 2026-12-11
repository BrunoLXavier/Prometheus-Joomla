<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\PessoasDaDispensa;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\RepositorioDeDispensas;
use Prometheus\Component\Regras\Administrator\Dominio\DispensaRecusada;
use Prometheus\Component\Regras\Administrator\Dominio\SituacaoDaDispensa;

/**
 * Concede a dispensa de um requisito da transição para um registro (RN-71, decisão 5B): só quem está no grupo de
 * dispensa do requisito, com motivo, e uma dispensa ativa por registro e requisito. A concessão entra na trilha.
 */
final class ConcederDispensa
{
    public function __construct(
        private readonly RepositorioDeDispensas $dispensas,
        private readonly PessoasDaDispensa $pessoas,
        private readonly PortasDaDispensa $portas
    ) {
    }

    /**
     * Se a pessoa pode dispensar o requisito: ele está ativo, tem grupo de dispensa e ela está nesse grupo.
     */
    public function pode(int $requisitoId, int $usuarioId): bool
    {
        $grupo = $this->dispensas->grupoDoRequisito($requisitoId);

        return $grupo !== null && $grupo > 0 && $usuarioId > 0 && $this->pessoas->estaNoGrupo($usuarioId, $grupo);
    }

    /**
     * @return  int  O número da dispensa concedida.
     *
     * @throws  \DomainException  MotivoVazio ou DispensaRecusada (NAO_DISPENSAVEL, FORA_DO_GRUPO, JA_DISPENSADO).
     */
    public function executar(PedidoDeDispensa $pedido): int
    {
        $motivo = new Motivo($pedido->motivo);
        $grupo  = $this->dispensas->grupoDoRequisito($pedido->requisitoId);

        if ($grupo === null || $grupo === 0) {
            throw new DispensaRecusada(DispensaRecusada::NAO_DISPENSAVEL);
        }

        if (!$this->pode($pedido->requisitoId, $pedido->usuarioId)) {
            throw new DispensaRecusada(DispensaRecusada::FORA_DO_GRUPO);
        }

        $id = 0;

        $this->portas->transacao->executar(function () use ($pedido, $motivo, &$id): void {
            if ($this->dispensas->temAtiva($pedido->requisitoId, $pedido->registro)) {
                throw new DispensaRecusada(DispensaRecusada::JA_DISPENSADO);
            }

            $id = $this->dispensas->conceder($pedido, $motivo->texto, $this->portas->relogio->agora());

            $this->portas->auditoria->registrar(
                (new EventoDeAuditoria($this->portas->contexto, $id, AcaoAuditada::CRIACAO, $pedido->usuarioId))
                    ->comValores([], [
                        'requisito_id' => $pedido->requisitoId,
                        'contexto'     => $pedido->registro->contexto,
                        'registro_id'  => $pedido->registro->id,
                        'situacao'     => SituacaoDaDispensa::Ativa->value,
                    ])
                    ->comMotivo($motivo->texto)
            );
        });

        return $id;
    }
}
