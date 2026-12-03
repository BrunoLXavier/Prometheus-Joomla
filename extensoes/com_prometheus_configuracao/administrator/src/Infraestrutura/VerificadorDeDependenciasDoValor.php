<?php

namespace Prometheus\Component\Configuracao\Administrator\Infraestrutura;

use Prometheus\Biblioteca\ExclusaoDefinitiva\VerificadorDeDependencias;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que usa um valor de domínio (RD-14, RF-BAS-002): os registros dos outros componentes que guardam o código dele,
 * pelo evento onPrometheusUsoDoValor.
 */
final class VerificadorDeDependenciasDoValor implements VerificadorDeDependencias
{
    public function __construct(private readonly RepositorioDeDominiosJoomla $dominios)
    {
    }

    public function dependencias(int $id): array
    {
        $codigos = $this->dominios->codigosDoValor($id);

        return $codigos === null ? [] : PerguntaDeUso::usos(...$codigos);
    }
}
