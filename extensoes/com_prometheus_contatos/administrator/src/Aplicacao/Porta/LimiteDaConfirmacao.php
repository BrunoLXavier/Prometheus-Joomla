<?php

namespace Prometheus\Component\Contatos\Administrator\Aplicacao\Porta;

use Prometheus\Component\Contatos\Administrator\Dominio\LimiteDeTentativas;

/**
 * Porta dos parâmetros do limite de tentativas (privacidade.tentativas e privacidade.tentativas_minutos).
 */
interface LimiteDaConfirmacao
{
    /**
     * @throws  \RuntimeException  Sem os parâmetros: a página recusa, porque sem limite não há confirmação segura.
     */
    public function em(\DateTimeImmutable $instante): LimiteDeTentativas;
}
