<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Biblioteca\Inativacao\Transacao;

/**
 * Dublê da transação: roda o trabalho, conta o que confirmou e o que desfez e, ao desfazer, devolve os
 * participantes ao estado de antes, como o banco faria.
 */
final class TransacaoEmMemoria implements Transacao
{
    public int $confirmadas = 0;

    public int $desfeitas = 0;

    /** @var list<ParticipaDaTransacao> */
    private array $participantes = [];

    public function participar(ParticipaDaTransacao ...$participantes): void
    {
        array_push($this->participantes, ...$participantes);
    }

    public function executar(\Closure $trabalho): void
    {
        $estados = array_map(fn (ParticipaDaTransacao $p) => $p->estado(), $this->participantes);

        try {
            $trabalho();
            $this->confirmadas++;
        } catch (\Throwable $e) {
            foreach ($this->participantes as $i => $participante) {
                $participante->restaurar($estados[$i]);
            }

            $this->desfeitas++;

            throw $e;
        }
    }
}
