<?php

namespace Prometheus\Component\Regras\Administrator\View;

use Prometheus\Biblioteca\Joomla\Tela\Dica;
use Prometheus\Component\Regras\Administrator\Model\RotuloDaRegra;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Nome com o ⓘ, nunca o código da documentação (ADR 0016): a regra de origem de um parâmetro, pelo RotuloDaRegra. O
 * nome do requisito de uma transição vem do RotuloDoRequisito.
 */
final class RegraNaTela
{
    /**
     * @return  string  HTML: o nome da regra com o ⓘ; a regra fora da lista sai como gravada, escapada.
     */
    public static function regra(string $regra): string
    {
        $chave = RotuloDaRegra::chave($regra);
        $nome  = htmlspecialchars(RotuloDaRegra::nome($regra), ENT_QUOTES, 'UTF-8');

        return $chave === '' ? $nome : $nome . Dica::html($chave);
    }
}
