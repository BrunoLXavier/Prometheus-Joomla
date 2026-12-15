<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Prometheus\Component\Prospeccoes\Administrator\Dominio\Qualificacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RegistroDaApresentacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A linha da prospecção no banco, lida como os valores do domínio: a qualificação e o registro da apresentação.
 */
final class LinhaDaFicha
{
    public static function qualificacao(object $linha): Qualificacao
    {
        $apoio = array_values(array_filter(explode(',', (string) $linha->areas_apoio)));

        return (new Qualificacao(
            (string) $linha->resultado_aderencia,
            (string) $linha->area,
            array_values(array_diff($apoio, [(string) $linha->area])),
            (string) $linha->natureza
        ))->comDecisao(
            (string) $linha->resultado_aderencia === Qualificacao::AVALIAR ? (string) $linha->decisao_aderencia : ''
        );
    }

    public static function registroDaApresentacao(object $linha): RegistroDaApresentacao
    {
        $em = $linha->percepcoes_registradas_em ?? null;

        return new RegistroDaApresentacao([
            'formato'      => (string) $linha->formato_apresentacao,
            'data'         => (string) $linha->data_apresentacao,
            'percepcoes'   => (string) $linha->percepcoes_oportunidades,
            'percepcoesEm' => $em === null ? null : new \DateTimeImmutable((string) $em, new \DateTimeZone('UTC')),
            'visita'       => (string) $linha->data_visita,
            'ambientes'    => (string) $linha->ambientes_visitados,
            'resumo'       => (string) $linha->data_resumo_cliente,
        ]);
    }
}
