<?php

namespace Prometheus\Component\Demandas\Administrator\Aplicacao;

use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;
use Prometheus\Component\Demandas\Administrator\Dominio\PortaDeEntrada;

/**
 * Registra a demanda (RF-PRO-001, RF-DEM-001, RF-DEM-009, RN-01 a RN-03, RN-22): grava a demanda e cria a prospecção
 * em Triagem pelas Prospecções, com quem registra como Líder; respondido o questionário no registro, a resposta e a
 * qualificação entram na mesma transação, ou nada se grava.
 */
final class RegistrarDemanda
{
    private const FUSO = 'America/Sao_Paulo';

    public function __construct(
        private readonly PortasDaDemanda $portas,
        private readonly ResponderQuestionario $questionario
    ) {
    }

    /**
     * @param   int  $liderId  O colaborador de quem registra; 0 se a conta não é de um colaborador.
     *
     * @return  int  O id da prospecção criada.
     *
     * @throws  DemandaRecusada   Porta, anterior, data ou colaborador que não servem, ou o questionário recusado.
     * @throws  \DomainException  A recusa das Prospecções (empresa inativa, pessoa que não pode entrar).
     */
    public function executar(NovaDemanda $nova, int $usuarioId, int $liderId): int
    {
        $prospeccoes = $this->portas->vizinhos->prospeccoes;
        $agora       = $this->portas->trilha->relogio->agora();

        PortaDeEntrada::conferir(
            $nova->porta,
            $nova->anteriorId,
            $nova->anteriorId > 0 && $prospeccoes->anteriorValida($nova->empresaId, $nova->anteriorId)
        );

        $hoje = $agora->setTimezone(new \DateTimeZone(self::FUSO))->format('Y-m-d');

        if ($nova->dataDoContato !== null && $nova->dataDoContato->format('Y-m-d') > $hoje) {
            throw new DemandaRecusada(DemandaRecusada::CONTATO_FUTURO);
        }

        if ($liderId <= 0) {
            throw new DemandaRecusada(DemandaRecusada::SEM_COLABORADOR);
        }

        $prospeccaoId = 0;
        $this->portas->trilha->transacao->executar(
            function () use ($nova, $usuarioId, $liderId, $agora, &$prospeccaoId): void {
                $prospeccaoId = $this->gravar($nova, $usuarioId, $liderId, $agora);
            }
        );

        return $prospeccaoId;
    }

    private function gravar(NovaDemanda $nova, int $usuarioId, int $liderId, \DateTimeImmutable $agora): int
    {
        $demandaId = $this->portas->demandas->criar($nova, $usuarioId, $agora);
        $this->portas->trilha->auditoria->registrar(
            (new EventoDeAuditoria(Contextos::DEMANDA, $demandaId, AcaoAuditada::CRIACAO, $usuarioId))
                ->comValores([], [
                    'empresa_id'             => $nova->empresaId,
                    'porta_entrada'          => $nova->porta,
                    'prospeccao_anterior_id' => $nova->porta === PortaDeEntrada::REATIVACAO ? $nova->anteriorId : 0,
                    'data_contato'           => $nova->dataDoContato?->format('Y-m-d') ?? '',
                    'descricao'              => $nova->descricao,
                ])
        );

        $prospeccaoId = $this->portas->vizinhos->prospeccoes->criar([
            'empresa_id'    => $nova->empresaId,
            'porta_entrada' => $nova->porta,
            'lider_id'      => $liderId,
            'demanda_id'    => $demandaId,
            'pessoas'       => $nova->pessoas,
        ]);

        if ($nova->versao > 0) {
            $this->questionario->gravar($prospeccaoId, $nova->versao, $nova->escolhas, $usuarioId);
        }

        return $prospeccaoId;
    }
}
