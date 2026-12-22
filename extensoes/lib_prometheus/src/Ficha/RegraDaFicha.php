<?php

namespace Prometheus\Biblioteca\Ficha;

/**
 * A regra que abre a ficha de um registro, no controlador do componente dono: a mesma que o controlador aplica ao abrir
 * a ficha e a que responde à Auditoria antes de mostrar o Histórico (LeituraDoRegistroEvent), para as duas não
 * divergirem.
 */
interface RegraDaFicha
{
    /**
     * Se quem pede abre a ficha do registro (para leitura ou para edição). O registro tem de existir.
     */
    public function abreAFicha(int $id): bool;
}
