<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Termos;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Termos\Administrator\Dominio\ArquivoDoDicionario;
use Prometheus\Component\Termos\Administrator\Dominio\ArquivoRecusado;

final class ArquivoDoDicionarioTest extends TestCase
{
    #[Test]
    #[TestDox('RF-I18N-005: lê o dicionário versionado, com termos, sinônimos e detalhes')]
    public function leOArquivo(): void
    {
        $termos = ArquivoDoDicionario::ler([
            [
                'codigo'             => 'empresa',
                'termo'              => ['pt-BR' => ' Empresa ', 'en-US' => 'Company'],
                'sinonimosProibidos' => ['pt-BR' => ['cliente']],
                'definicao'          => 'Pessoa jurídica fictícia',
                'nomeNoCodigo'       => 'Empresa',
            ],
            ['codigo' => 'prospeccao', 'termo' => ['pt-BR' => 'Prospecção']],
        ]);

        self::assertCount(2, $termos);
        self::assertSame('empresa', $termos[0]->codigo);
        self::assertSame(['pt-BR' => 'Empresa', 'en-US' => 'Company', 'es-ES' => ''], $termos[0]->termos);
        self::assertSame(['cliente'], $termos[0]->sinonimos->de('pt-BR'));
        self::assertSame('Pessoa jurídica fictícia', $termos[0]->definicao());
        self::assertSame('Empresa', $termos[0]->detalhes['nome_no_codigo']);
    }

    /**
     * @return  array<string, array{mixed, string}>
     */
    public static function arquivosRecusados(): array
    {
        $valido = ['codigo' => 'empresa', 'termo' => ['pt-BR' => 'Empresa']];
        $termo  = fn (array $textos, string $codigo = 'empresa') => [['codigo' => $codigo, 'termo' => $textos]];
        $com    = fn (array $sinonimos) => [$valido + ['sinonimosProibidos' => $sinonimos]];

        return [
            'raiz que não é lista'  => [['empresa' => $valido], ArquivoRecusado::RAIZ],
            'texto na raiz'         => ['empresa', ArquivoRecusado::RAIZ],
            'vazio'                 => [[], ArquivoRecusado::VAZIO],
            'termos demais'         => [array_fill(0, 2001, $valido), ArquivoRecusado::DEMAIS_TERMOS],
            'item que não é objeto' => [[['empresa']], ArquivoRecusado::ITEM],
            'campo desconhecido'    => [[$valido + ['cor' => 'azul']], ArquivoRecusado::CAMPO],
            'código inválido'       => [$termo(['pt-BR' => 'E'], 'Empresa X'), ArquivoRecusado::CODIGO],
            'sem pt-BR'             => [$termo(['en-US' => 'Company']), ArquivoRecusado::CAMPO],
            'idioma desconhecido'   => [$termo(['fr-FR' => 'E']), ArquivoRecusado::CAMPO],
            'caractere de controle' => [$termo(['pt-BR' => "E\x07"]), ArquivoRecusado::CAMPO],
            'código repetido'       => [[$valido, $valido], ArquivoRecusado::CODIGO_REPETIDO],
            'sinônimo sem letra'    => [$com(['pt-BR' => ['42']]), ArquivoRecusado::SINONIMO],
            'sinônimos sem lista'   => [$com(['pt-BR' => 'x']), ArquivoRecusado::CAMPO],
        ];
    }

    #[Test]
    #[DataProvider('arquivosRecusados')]
    #[TestDox('RF-I18N-005: recusa o arquivo do dicionário fora do formato ($codigo)')]
    public function recusaOArquivo(mixed $conteudo, string $codigo): void
    {
        try {
            ArquivoDoDicionario::ler($conteudo);
            self::fail('Aceitou o arquivo');
        } catch (ArquivoRecusado $e) {
            self::assertSame($codigo, $e->problemas[0][0]);
        }
    }

    #[Test]
    #[TestDox('RF-I18N-005: a recusa lista no máximo 20 problemas, com a posição de cada um')]
    public function limitaOsProblemas(): void
    {
        try {
            ArquivoDoDicionario::ler(array_fill(0, 30, ['codigo' => '1']));
            self::fail('Aceitou o arquivo');
        } catch (ArquivoRecusado $e) {
            self::assertCount(ArquivoRecusado::LIMITE, $e->problemas);
            self::assertSame([ArquivoRecusado::CODIGO, 1, ''], $e->problemas[0]);
        }
    }
}
