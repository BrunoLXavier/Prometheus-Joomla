<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Bloqueio\Bloqueio;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\ContratoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * O responsável pela execução e a data da delegação (C31, RN-35): só pelo aceite da delegação da execução, que chama
 * pelo serviço, na transação dela. Só na Aceita e com a passagem à execução completa (RN-30); o colaborador precisa
 * estar ativo. Exige o bloqueio de quem grava; o anterior e o novo vão para a auditoria.
 */
final class GravarResponsavelPelaExecucao
{
    public function __construct(
        private readonly ContratoDaProspeccao $contrato,
        private readonly PortasDaProspeccao $portas,
        private readonly Bloqueio $bloqueio,
        private readonly MarcarItemDoHandoff $marcar
    ) {
    }

    /**
     * @param   string  $data  A data da delegação, AAAA-MM-DD.
     *
     * @throws  ProspeccaoRecusada  Prospecção inexistente ou fora da Aceita, passagem incompleta (RN-30), colaborador
     *                              inválido ou inativo, data inválida.
     */
    public function executar(int $id, int $colaboradorId, string $data, int $usuarioId): void
    {
        $lida = \DateTimeImmutable::createFromFormat('!Y-m-d', $data);

        if ($lida === false || $lida->format('Y-m-d') !== $data) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::DATA_INVALIDA);
        }

        if ($colaboradorId <= 0 || $this->portas->vizinhos->pessoas->colaboradores([$colaboradorId]) === []) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::PESSOA_INATIVA);
        }

        $this->bloqueio->exigir($this->portas->trilha->contexto, $id, $usuarioId);

        $this->portas->trilha->transacao->executar(function () use ($id, $colaboradorId, $data, $usuarioId): void {
            $this->marcar->naAceita($id);

            if (!$this->contrato->passagem($id)?->completa()) {
                throw new ProspeccaoRecusada(ProspeccaoRecusada::PASSAGEM_INCOMPLETA);
            }

            $antes = $this->contrato->responsavel($id);
            $this->contrato->gravarResponsavel($id, $colaboradorId, $data);
            $this->portas->trilha->auditoria->registrar(
                (new EventoDeAuditoria($this->portas->trilha->contexto, $id, AcaoAuditada::ALTERACAO, $usuarioId))
                    ->comValores([
                        'responsavel_execucao_id' => $antes['colaborador'],
                        'data_delegacao_execucao' => $antes['data'],
                    ], ['responsavel_execucao_id' => $colaboradorId, 'data_delegacao_execucao' => $data])
            );
        });
    }
}
