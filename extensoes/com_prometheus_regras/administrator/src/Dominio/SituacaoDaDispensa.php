<?php

namespace Prometheus\Component\Regras\Administrator\Dominio;

/**
 * Situação da dispensa de um requisito (RN-71, decisão 5B): vale enquanto está ativa; encerrada, quando o registro sai
 * da etapa ou quando quem concedeu (ou o Administrador) a encerra. Códigos do domínio situacao_dispensa, protegidos.
 */
enum SituacaoDaDispensa: string
{
    case Ativa     = 'ativa';
    case Encerrada = 'encerrada';
}
