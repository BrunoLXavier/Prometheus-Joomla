<?php

namespace Prometheus\Component\Colaboradores\Administrator\Aplicacao;

use Prometheus\Component\Colaboradores\Administrator\Dominio\Fila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\PosicaoNaFila;

/**
 * A ordem de uma fila como a trilha a guarda: os números dos colaboradores, da primeira posição à última, com "*" em
 * quem está com o ajuste manual ("12,7*,9"). Só números: o número segura a leitura mesmo depois de uma troca de nome,
 * e nenhum texto de interface vai para a trilha.
 */
final class OrdemComoTexto
{
    public static function de(Fila $fila): string
    {
        return implode(',', array_map(
            fn (PosicaoNaFila $p) => $p->colaboradorId . ($p->ajusteManual ? '*' : ''),
            $fila->posicoes
        ));
    }
}
