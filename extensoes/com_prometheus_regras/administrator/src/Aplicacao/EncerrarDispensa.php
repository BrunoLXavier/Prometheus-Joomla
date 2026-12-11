<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao;

use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\PessoasDaDispensa;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\RepositorioDeDispensas;
use Prometheus\Component\Regras\Administrator\Dominio\DispensaRecusada;
use Prometheus\Component\Regras\Administrator\Dominio\Encerramento;

/**
 * Encerra à mão uma dispensa ativa, antes de o registro sair da etapa (decisão 5B): quem concedeu ou o Administrador,
 * com motivo. O encerramento entra na trilha.
 */
final class EncerrarDispensa
{
    public function __construct(
        private readonly RepositorioDeDispensas $dispensas,
        private readonly PessoasDaDispensa $pessoas,
        private readonly PortasDaDispensa $portas
    ) {
    }

    /**
     * @throws  \DomainException  MotivoVazio ou DispensaRecusada (INEXISTENTE, JA_ENCERRADA, SO_QUEM_CONCEDEU).
     */
    public function executar(PedidoDeEncerramentoDaDispensa $pedido): void
    {
        $motivo   = new Motivo($pedido->motivo);
        $dispensa = $this->dispensas->porId($pedido->dispensaId)
            ?? throw new DispensaRecusada(DispensaRecusada::INEXISTENTE);

        $dispensa->conferirEncerramentoPor($pedido->usuarioId, $this->pessoas->ehAdministrador($pedido->usuarioId));

        $encerramento = new Encerramento($pedido->usuarioId, $this->portas->relogio->agora(), $motivo->texto);

        $this->portas->transacao->executar(function () use ($pedido, $encerramento): void {
            if (!$this->dispensas->encerrar($pedido->dispensaId, $encerramento)) {
                throw new DispensaRecusada(DispensaRecusada::JA_ENCERRADA);
            }

            $this->portas->auditoria->registrar(
                Trilha::encerramento($this->portas->contexto, $pedido->dispensaId, $encerramento)
            );
        });
    }
}
