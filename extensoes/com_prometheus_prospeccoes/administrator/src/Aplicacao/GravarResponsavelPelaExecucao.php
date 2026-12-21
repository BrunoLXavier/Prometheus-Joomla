<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Bloqueio\Bloqueio;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\ContratoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\NomesDosColaboradores;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * O responsável pela execução e a data da delegação (C31, RN-35): só pelo aceite da delegação da execução, que chama
 * pelo serviço, na transação dela. Só na Aceita e com a passagem à execução completa (RN-30); o colaborador precisa
 * estar ativo. Exige o bloqueio de quem grava. A primeira delegação vai para a auditoria como alteração do campo; a
 * troca do responsável, como uma linha só da ação própria, com o nome de quem saiu e de quem entrou e o motivo que a
 * Delegação exigiu (RN-35, decisões 4C e 5B).
 */
final class GravarResponsavelPelaExecucao
{
    public function __construct(
        private readonly ContratoDaProspeccao $contrato,
        private readonly PortasDaProspeccao $portas,
        private readonly Bloqueio $bloqueio,
        private readonly NomesDosColaboradores $nomes
    ) {
    }

    /**
     * @throws  ProspeccaoRecusada  Prospecção inexistente ou fora da Aceita, passagem incompleta (RN-30), colaborador
     *                              inválido ou inativo, data inválida.
     */
    public function executar(int $id, ResponsavelNovo $novo, int $usuarioId): void
    {
        $lida = \DateTimeImmutable::createFromFormat('!Y-m-d', $novo->data);

        if ($lida === false || $lida->format('Y-m-d') !== $novo->data) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::DATA_INVALIDA);
        }

        if (
            $novo->colaboradorId <= 0
            || $this->portas->vizinhos->pessoas->colaboradores([$novo->colaboradorId]) === []
        ) {
            throw new ProspeccaoRecusada(ProspeccaoRecusada::PESSOA_INATIVA);
        }

        $this->bloqueio->exigir($this->portas->trilha->contexto, $id, $usuarioId);

        $this->portas->trilha->transacao->executar(function () use ($id, $novo, $usuarioId): void {
            $this->portas->travarAceita($id);

            if (!$this->contrato->passagem($id)?->completa()) {
                throw new ProspeccaoRecusada(ProspeccaoRecusada::PASSAGEM_INCOMPLETA);
            }

            $antes = $this->contrato->responsavel($id);
            $this->contrato->gravarResponsavel($id, $novo->colaboradorId, $novo->data);
            $this->portas->trilha->auditoria->registrar($this->evento($id, $antes, $novo, $usuarioId));
        });
    }

    /**
     * A linha da trilha: alteração do campo na primeira delegação; na troca (havia outro responsável), a ação própria,
     * com os nomes de quem saiu e de quem entrou ao lado dos valores e o motivo da troca.
     *
     * @param   array{colaborador: int|null, data: string|null}  $antes  O responsável e a data antes do aceite.
     */
    private function evento(int $id, array $antes, ResponsavelNovo $novo, int $usuarioId): EventoDeAuditoria
    {
        $troca   = $antes['colaborador'] !== null && $antes['colaborador'] !== $novo->colaboradorId;
        $deAntes = ['responsavel_execucao_id' => $antes['colaborador'], 'data_delegacao_execucao' => $antes['data']];
        $depois  = ['responsavel_execucao_id' => $novo->colaboradorId, 'data_delegacao_execucao' => $novo->data];

        if ($troca) {
            $deAntes[EventoDeAuditoria::PESSOA] = $this->nomes->nome((int) $antes['colaborador']);
            $depois[EventoDeAuditoria::PESSOA]  = $this->nomes->nome($novo->colaboradorId);
        }

        $acao   = $troca ? AcaoAuditada::TROCA_DO_RESPONSAVEL_PELA_EXECUCAO : AcaoAuditada::ALTERACAO;
        $evento = (new EventoDeAuditoria($this->portas->trilha->contexto, $id, $acao, $usuarioId))
            ->comValores($deAntes, $depois);
        $motivo = trim($novo->motivoDaTroca);

        return $motivo === '' ? $evento : $evento->comMotivo($motivo);
    }
}
