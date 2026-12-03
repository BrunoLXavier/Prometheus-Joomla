<?php

namespace Prometheus\Component\Poc\Administrator\Dominio;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Recusa de uma regra. Leva um código, que a camada MVC traduz numa chave de idioma.
 */
final class RegraViolada extends \DomainException
{
    public const ITEM_NAO_ENCONTRADO          = 'ITEM_NAO_ENCONTRADO';
    public const ITEM_SEM_BLOQUEIO_DO_USUARIO = 'ITEM_SEM_BLOQUEIO_DO_USUARIO';
    public const TRANSICAO_RECUSADA           = 'TRANSICAO_RECUSADA';

    /**
     * @param   string  $codigo  Uma das constantes desta classe.
     */
    public function __construct(public readonly string $codigo)
    {
        parent::__construct($codigo);
    }
}
