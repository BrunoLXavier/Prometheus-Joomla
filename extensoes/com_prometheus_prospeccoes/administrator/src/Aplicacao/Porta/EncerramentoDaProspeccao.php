<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta;

use Prometheus\Component\Prospeccoes\Administrator\Dominio\Encerramento;

/**
 * Os campos do encerramento sem conversão gravados fora da janela da seção (a transição fora do quadro). Os métodos
 * que escrevem rodam dentro da transação de quem chama.
 */
interface EncerramentoDaProspeccao
{
    /**
     * Se o código é um valor ativo do domínio motivo_nao_conversao.
     */
    public function causaAtiva(string $codigo): bool;

    /**
     * @return  array<string, mixed>  A causa, a data da decisão e as lições como estavam, para a auditoria.
     */
    public function gravar(int $id, Encerramento $encerramento, int $usuarioId): array;
}
