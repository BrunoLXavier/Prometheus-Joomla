<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao;

use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\RepositorioDeDispensas;
use Prometheus\Component\Regras\Administrator\Dominio\Encerramento;
use Prometheus\Component\Regras\Administrator\Dominio\RegistroDispensado;

/**
 * Encerra as dispensas ativas de um registro que sai da etapa (decisão 5B): a dispensa vale só até a mudança de
 * etapa. Quem chama é a transição do componente do registro, dentro da transação dela; cada encerramento entra na
 * trilha, sem motivo (o motivo é a própria mudança de etapa, que tem o histórico de status).
 */
final class EncerrarDispensasDaEtapa
{
    public function __construct(
        private readonly RepositorioDeDispensas $dispensas,
        private readonly PortasDaDispensa $portas
    ) {
    }

    /**
     * @param   int  $usuarioId  Quem fez a transição.
     *
     * @return  int  Quantas encerrou.
     */
    public function executar(RegistroDispensado $registro, int $usuarioId): int
    {
        $encerradas = 0;

        $this->portas->transacao->executar(function () use ($registro, $usuarioId, &$encerradas): void {
            $encerramento = new Encerramento($usuarioId, $this->portas->relogio->agora());

            foreach ($this->dispensas->ativasDoRegistro($registro) as $dispensa) {
                if ($this->dispensas->encerrar($dispensa->id, $encerramento)) {
                    $this->portas->auditoria->registrar(
                        Trilha::encerramento($this->portas->contexto, $dispensa->id, $encerramento)
                    );
                    $encerradas++;
                }
            }
        });

        return $encerradas;
    }
}
