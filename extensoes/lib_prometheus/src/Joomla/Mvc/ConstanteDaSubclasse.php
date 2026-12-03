<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

/**
 * Confere as constantes que as classes-base do MVC leem da subclasse.
 */
final class ConstanteDaSubclasse
{
    /**
     * @param   string  $valor   Valor da constante na subclasse.
     * @param   string  $classe  Subclasse, para a mensagem ao desenvolvedor.
     *
     * @return  string
     *
     * @throws  \LogicException  A subclasse não declarou a constante.
     */
    public static function exigir(string $valor, string $classe): string
    {
        if ($valor === '') {
            throw new \LogicException($classe);
        }

        return $valor;
    }
}
