<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Termos\Administrator\Dominio\Sinonimos;
use Prometheus\Component\Termos\Administrator\Dominio\TermoDoDicionario;

/**
 * Termos fictícios do dicionário, para os testes do com_prometheus_termos.
 */
final class Termos
{
    /**
     * @param   list<string>  $sinonimosPt  Sinônimos proibidos em pt-BR.
     */
    public static function termo(
        string $codigo,
        string $termoPt,
        array $sinonimosPt = [],
        string $definicao = ''
    ): TermoDoDicionario {
        return new TermoDoDicionario(
            $codigo,
            ['pt-BR' => $termoPt, 'en-US' => '', 'es-ES' => ''],
            Sinonimos::deListas(['pt-BR' => $sinonimosPt]),
            ['definicao' => $definicao, 'nome_no_codigo' => '', 'fonte' => '']
        );
    }
}
