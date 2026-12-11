<?php

namespace Prometheus\Component\Demandas\Administrator\Extension;

use Prometheus\Component\Demandas\Administrator\Dominio\Opcao;
use Prometheus\Component\Demandas\Administrator\Dominio\Pergunta;
use Prometheus\Component\Demandas\Administrator\Dominio\Ponto;
use Prometheus\Component\Demandas\Administrator\Dominio\Questionario;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A versão do questionário como o formulário a mostra (perguntas e opções, com os pontos de cada dimensão em dois
 * campos: o resultado e quantos pontos) e de volta.
 */
final class FormularioDaVersao
{
    /**
     * @return  array{perguntas: array<string, array<string, mixed>>}
     */
    public static function dados(Questionario $versao): array
    {
        $perguntas = [];

        foreach ($versao->perguntas as $i => $pergunta) {
            $opcoes = [];

            foreach ($pergunta->opcoes as $j => $opcao) {
                $linha = ['texto' => $opcao->texto, 'sigla' => $opcao->sigla, 'ajuda' => $opcao->ajuda];

                foreach ($opcao->pontos as $ponto) {
                    $linha[$ponto->dimensao]             = $ponto->resultado;
                    $linha[$ponto->dimensao . '_pontos'] = $ponto->pontos;
                }

                $opcoes['opcoes' . $j] = $linha;
            }

            $perguntas['perguntas' . $i] = [
                'enunciado' => $pergunta->enunciado,
                'ajuda'     => $pergunta->ajuda,
                'papel'     => $pergunta->papel,
                'opcoes'    => $opcoes,
            ];
        }

        return ['perguntas' => $perguntas];
    }

    /**
     * @param   array<string, mixed>  $dados  O formulário validado.
     *
     * @return  list<Pergunta>
     */
    public static function perguntas(array $dados): array
    {
        return array_values(array_map(fn (array $p) => new Pergunta(
            trim((string) ($p['enunciado'] ?? '')),
            array_values(array_map([self::class, 'opcao'], (array) ($p['opcoes'] ?? []))),
            trim((string) ($p['ajuda'] ?? '')),
            (string) ($p['papel'] ?? '')
        ), (array) ($dados['perguntas'] ?? [])));
    }

    /**
     * @param   array<string, mixed>  $linha
     */
    private static function opcao(array $linha): Opcao
    {
        $pontos = [];

        foreach (array_keys(Ponto::DOMINIOS) as $dimensao) {
            $resultado = (string) ($linha[$dimensao] ?? '');

            if ($resultado !== '') {
                $pontos[] = new Ponto($dimensao, $resultado, (int) ($linha[$dimensao . '_pontos'] ?? 0));
            }
        }

        return new Opcao(
            trim((string) ($linha['texto'] ?? '')),
            $pontos,
            trim((string) ($linha['sigla'] ?? '')),
            trim((string) ($linha['ajuda'] ?? ''))
        );
    }
}
