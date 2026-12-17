<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao;

use Prometheus\Biblioteca\Bloqueio\Bloqueio;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\AvisosDoTicket;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\RegistroDeFalhas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;

/**
 * O aviso à Coordenação da faixa máxima acima do ticket médio de referência (RN-11, RF-TEC-003, decisão 6B), em dois
 * passos: na transação da gravação da Solução técnica, só decide se a faixa pede o aviso; depois da gravação
 * confirmada, manda o e-mail e, se saiu a todas as pessoas da Coordenação, grava a faixa como a última avisada e o
 * aviso na trilha, numa transação, com o bloqueio de quem gravou. Falha no envio não marca nada: a próxima gravação
 * da Solução técnica com a faixa ainda acima tenta de novo. O envio nunca fica dentro da transação, e a falha dele
 * nunca desfaz a gravação da prospecção.
 */
final class AvisarTicket
{
    public function __construct(
        private readonly AvisosDoTicket $avisos,
        private readonly PortasDaProspeccao $portas,
        private readonly Bloqueio $bloqueio,
        private readonly RegistroDeFalhas $falhas
    ) {
    }

    /**
     * Na transação da gravação: não marca nada.
     *
     * @return  bool  Se a faixa pede o aviso (a máxima passa do ticket e é diferente da última avisada).
     */
    public function pedeAviso(int $id): bool
    {
        return $this->avisos->situacao($id)->avisar();
    }

    /**
     * Depois da gravação confirmada, com o bloqueio de quem gravou já pego (PosseTemporaria).
     *
     * @return  ?bool  null: não havia o que mandar (outra gravação já avisou a faixa, ou ela deixou de pedir o aviso);
     *                 true: o e-mail saiu a todas as pessoas ativas da Coordenação; false: o envio falhou. Saindo, a
     *                 marca que falhar depois (outra pessoa abriu a prospecção, o banco recusou) vai ao registro de
     *                 falhas: a próxima gravação manda de novo.
     */
    public function enviar(int $id, int $usuarioId): ?bool
    {
        $aviso = $this->avisos->situacao($id);

        if (!$aviso->avisar()) {
            return null;
        }

        if (!$this->avisos->enviar($id, $aviso)) {
            return false;
        }

        try {
            $this->portas->trilha->transacao->executar(function () use ($id, $usuarioId, $aviso): void {
                $this->portas->prospeccoes->travar($id)
                    ?? throw new ProspeccaoRecusada(ProspeccaoRecusada::INEXISTENTE);
                $this->bloqueio->exigir($this->portas->trilha->contexto, $id, $usuarioId);

                // Outra gravação pode ter avisado a mesma faixa no meio: a marca e a trilha vão uma vez só.
                if ($this->avisos->situacao($id)->avisar()) {
                    $this->avisos->marcar($id, (string) $aviso->maxima);
                    $this->avisos->registrarEnvio($id, $aviso);
                }
            });
        } catch (\DomainException | \RuntimeException $erro) {
            $this->falhas->registrar('aviso do ticket da prospecção ' . $id . ' saiu, mas não ficou marcado: '
                . $erro->getMessage());
        }

        return true;
    }
}
