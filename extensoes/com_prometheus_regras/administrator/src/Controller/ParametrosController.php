<?php

namespace Prometheus\Component\Regras\Administrator\Controller;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Lista dos parâmetros: só desbloquear. O parâmetro não se inativa nem se exclui: existe porque o código o lê.
 */
class ParametrosController extends ListaDasRegras
{
    protected const string LISTA = 'parametros';

    protected const string FICHA = 'Parametro';
}
