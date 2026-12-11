<?php

namespace Prometheus\Component\Demandas\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;
use Prometheus\Component\Demandas\Administrator\Dominio\Questionario;

/**
 * Publica o rascunho (RF-DEM-008): confere as perguntas, põe a versão em uso e arquiva a anterior, numa transação só,
 * com o bloqueio de edição de quem publica. As respostas já gravadas guardam o texto da versão em que foram dadas.
 */
final class PublicarVersao
{
    public function __construct(private readonly PortasDaDemanda $portas)
    {
    }

    /**
     * @throws  DemandaRecusada  Versão que não é rascunho, ou que não passa na conferência.
     */
    public function executar(int $id, int $usuarioId): void
    {
        $trilha = $this->portas->trilha;
        $trilha->bloqueio->exigir(Contextos::VERSAO, $id, $usuarioId);

        $trilha->transacao->executar(function () use ($id, $usuarioId, $trilha): void {
            $repositorio = $this->portas->questionario;

            if ($repositorio->travar($id) !== Questionario::RASCUNHO) {
                throw new DemandaRecusada(DemandaRecusada::NAO_E_RASCUNHO);
            }

            $regras = $this->portas->vizinhos->regras;
            ($repositorio->versao($id) ?? throw new DemandaRecusada(DemandaRecusada::INEXISTENTE))
                ->conferirParaPublicar(
                    fn (string $dimensao, string $resultado) => $regras->aceitaResultado($dimensao, $resultado),
                    fn (string $papel) => $regras->aceitaPapel($papel)
                );

            $arquivada = $repositorio->publicar($id, $usuarioId, $trilha->relogio->agora());
            $this->auditar($id, $usuarioId, Questionario::RASCUNHO, Questionario::PUBLICADA);

            if ($arquivada > 0) {
                $this->auditar($arquivada, $usuarioId, Questionario::PUBLICADA, Questionario::ARQUIVADA);
            }
        });
    }

    private function auditar(int $id, int $usuarioId, string $antes, string $depois): void
    {
        $this->portas->trilha->auditoria->registrar(
            (new EventoDeAuditoria(Contextos::VERSAO, $id, AcaoAuditada::ALTERACAO, $usuarioId))
                ->comValores(['situacao' => $antes], ['situacao' => $depois])
        );
    }
}
