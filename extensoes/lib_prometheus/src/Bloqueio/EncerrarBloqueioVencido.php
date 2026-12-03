<?php

namespace Prometheus\Biblioteca\Bloqueio;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\Auditoria;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Inativacao\Transacao;

/**
 * Encerra a posse que ficou sem sinal de vida além do prazo (RF-BAS-005): tira o check-out e grava na trilha, como
 * ação do sistema, quem editava, desde quando e o último sinal, tudo numa transação. Posse viva, ou que já passou a
 * outra pessoa, fica como está; a liberação só vale se a posse não mudou desde a leitura (um sinal de vida que
 * chegue no meio-tempo a mantém).
 */
final class EncerrarBloqueioVencido
{
    public function __construct(
        private readonly Bloqueio $bloqueio,
        private readonly LiberacaoDoBloqueio $liberacao,
        private readonly Auditoria $auditoria,
        private readonly Transacao $transacao
    ) {
    }

    /**
     * @param   string           $contexto  com_prometheus_<capacidade>.<entidade>.
     * @param   int              $id        Registro.
     * @param   PrazoDoBloqueio  $prazo     O prazo de agora.
     * @param   string           $motivo    O texto que a trilha mostra como motivo.
     *
     * @return  bool  Se encerrou.
     */
    public function executar(string $contexto, int $id, PrazoDoBloqueio $prazo, string $motivo): bool
    {
        $posse = $this->bloqueio->de($contexto, $id);

        if ($posse === null || !$prazo->venceu($posse)) {
            return false;
        }

        $evento = (new EventoDeAuditoria($contexto, $id, AcaoAuditada::ENCERRAMENTO_DE_BLOQUEIO, 0))
            ->comValores(
                [
                    'em_edicao_por' => $posse->usuarioId,
                    'desde'         => $posse->desde?->format('Y-m-d H:i:s'),
                    'ultimo_sinal'  => $posse->ultimoSinal?->format('Y-m-d H:i:s'),
                ],
                ['em_edicao_por' => null, 'desde' => null, 'ultimo_sinal' => null]
            )
            ->comMotivo($motivo);
        $encerrou = false;

        $this->transacao->executar(function () use ($contexto, $id, $posse, $evento, &$encerrou): void {
            $encerrou = $this->liberacao->liberar($contexto, $id, $posse);

            if ($encerrou) {
                $this->auditoria->registrar($evento);
            }
        });

        return $encerrou;
    }
}
