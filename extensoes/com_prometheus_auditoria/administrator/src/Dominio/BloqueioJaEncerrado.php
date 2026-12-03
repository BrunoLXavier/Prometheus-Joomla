<?php

namespace Prometheus\Component\Auditoria\Administrator\Dominio;

/**
 * O registro não está mais em edição por ninguém (ou passou a outra pessoa) quando o encerramento chegou.
 */
final class BloqueioJaEncerrado extends \DomainException
{
    public function __construct()
    {
        parent::__construct('BLOQUEIO_JA_ENCERRADO');
    }
}
