<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\LimiteDaConfirmacao;
use Prometheus\Component\Contatos\Administrator\Dominio\LimiteDeTentativas;

/**
 * Dublê dos parâmetros do limite de tentativas; sem limite, falha como a porta sem os parâmetros.
 */
final class LimiteFixo implements LimiteDaConfirmacao
{
    public function __construct(private readonly ?LimiteDeTentativas $limite)
    {
    }

    public function em(\DateTimeImmutable $instante): LimiteDeTentativas
    {
        return $this->limite ?? throw new \RuntimeException('sem parâmetros');
    }
}
