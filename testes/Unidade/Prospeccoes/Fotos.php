<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Prospeccoes;

use Prometheus\Component\Prospeccoes\Administrator\Dominio\FotoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\GrupoDaPessoa;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Qualificacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RegistroDaApresentacao;

/**
 * Fotos de prospecção para os requisitos das transições: a completa, que cumpre tudo, e as variações dela.
 */
final class Fotos
{
    /**
     * @param   array<string, mixed>  $troca  Campos a trocar: os de $campos, pessoas, qualificacao e apresentacao.
     */
    public static function de(array $troca = []): FotoDaProspeccao
    {
        $campos = [
            'porte'         => 'grande',
            'uf'            => 'RJ',
            'liderId'       => 30,
            'temperatura'   => 'quente',
            'linkPasta'     => 'https://exemplo.invalid/pasta',
            'linkCanal'     => 'https://exemplo.invalid/canal',
            'decisao'       => '',
            'justificativa' => '',
        ];
        $campos = array_intersect_key($troca, $campos) + $campos;

        /** @var array{porte: string, uf: string, liderId: int, temperatura: string, linkPasta: string,
         *            linkCanal: string, decisao: string, justificativa: string} $campos */
        return new FotoDaProspeccao(
            $troca['pessoas'] ?? [['grupo' => GrupoDaPessoa::EMPRESA_PARCEIROS, 'pontoFocal' => true]],
            $troca['qualificacao'] ?? new Qualificacao('aderente', 'dados', [], 'pdi'),
            $campos,
            $troca['apresentacao'] ?? self::apresentacao()
        );
    }

    /**
     * @param   array<string, mixed>  $troca  Campos do registro a trocar.
     */
    public static function apresentacao(array $troca = []): RegistroDaApresentacao
    {
        /** @var array{formato: string, data: string, percepcoes: string, percepcoesEm: ?\DateTimeImmutable,
         *            visita: string, ambientes: string, resumo: string} $campos */
        $campos = $troca + [
            'formato'      => 'presencial',
            'data'         => '2026-12-10',
            'percepcoes'   => 'Boa conversa',
            'percepcoesEm' => null,
            'visita'       => '2026-12-10',
            'ambientes'    => 'Laboratório',
            'resumo'       => '2026-12-11',
        ];

        return new RegistroDaApresentacao($campos);
    }
}
