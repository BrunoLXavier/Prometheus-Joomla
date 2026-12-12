<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Inativacao\Transacao;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ChaveDaFila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaRecusada;

/**
 * A designação de um colaborador (RF-DEL-005, RN-37): ele vai para o fim da fila da área, com a data da última
 * designação, e perde o ajuste manual. Grava e audita (a ordem e a última designação, antes e depois) numa transação
 * só, a de quem designa (a delegação da condução).
 */
final class DesignarNaFila
{
    public function __construct(
        private readonly PortasDasFilas $portas,
        private readonly Transacao $transacao
    ) {
    }

    /**
     * @throws  FilaRecusada  FILA_INEXISTENTE, ORDEM_INVALIDA (o colaborador não está na fila) ou VERSAO_DESATUALIZADA.
     */
    public function executar(int $colaboradorId, ChaveDaFila $chave, int $usuarioId): void
    {
        $this->transacao->executar(function () use ($colaboradorId, $chave, $usuarioId): void {
            $fila  = $this->portas->filas->existente($chave) ?? throw new FilaRecusada(FilaRecusada::FILA_INEXISTENTE);
            $agora = $this->portas->relogio->agora();
            $nova  = $fila->designado($colaboradorId, $agora);
            $antes = $fila->posicoes[(int) $fila->posicaoDe($colaboradorId) - 1]->ultimaDesignacao;

            $this->portas->filas->gravar($nova);
            $contexto = $this->portas->reserva->contexto;
            $this->portas->auditoria->registrar(
                (new EventoDeAuditoria($contexto, $fila->id, AcaoAuditada::ALTERACAO, $usuarioId))
                    ->comValores(
                        ['ordem' => OrdemComoTexto::de($fila), 'ultima_designacao' => $antes?->format('Y-m-d H:i:s')],
                        ['ordem' => OrdemComoTexto::de($nova), 'ultima_designacao' => $agora->format('Y-m-d H:i:s')]
                    )
            );
        });
    }
}
