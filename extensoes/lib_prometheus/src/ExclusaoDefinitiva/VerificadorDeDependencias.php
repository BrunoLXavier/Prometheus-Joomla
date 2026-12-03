<?php

namespace Prometheus\Biblioteca\ExclusaoDefinitiva;

/**
 * Porta que cada componente implementa: chaves estrangeiras e referências por código ao registro (RD-14). Quem está
 * abaixo pergunta a quem está acima pelo evento, nunca lendo a tabela alheia.
 */
interface VerificadorDeDependencias
{
    /**
     * @return  list<Dependencia>  Vazia se nada depende do registro.
     */
    public function dependencias(int $id): array;
}
