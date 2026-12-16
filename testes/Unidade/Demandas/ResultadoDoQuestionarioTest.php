<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Demandas;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;
use Prometheus\Component\Demandas\Administrator\Dominio\Opcao;
use Prometheus\Component\Demandas\Administrator\Dominio\Pergunta;
use Prometheus\Component\Demandas\Administrator\Dominio\Ponto;
use Prometheus\Component\Demandas\Administrator\Dominio\Questionario;
use Prometheus\Component\Demandas\Administrator\Dominio\RespostasDadas;
use Prometheus\Component\Demandas\Administrator\Dominio\ResultadoDoQuestionario;

final class ResultadoDoQuestionarioTest extends TestCase
{
    private const ORDENS = [
        Ponto::ADERENCIA => ['alta', 'media', 'baixa'],
        Ponto::AREA      => ['manufatura', 'simulacao', 'dados'],
        Ponto::NATUREZA  => ['pdi', 'servico'],
    ];

    #[Test]
    #[TestDox('RN-60: em cada dimensão vence a maior soma de pontos das respostas')]
    public function venceAMaiorSoma(): void
    {
        $resultado = ResultadoDoQuestionario::calcular([
            new Ponto(Ponto::ADERENCIA, 'baixa', 2),
            new Ponto(Ponto::ADERENCIA, 'alta', 1),
            new Ponto(Ponto::ADERENCIA, 'baixa', 1),
            new Ponto(Ponto::NATUREZA, 'servico', 4),
            new Ponto(Ponto::NATUREZA, 'pdi', 3),
            new Ponto(Ponto::AREA, 'dados', 5),
        ], self::ORDENS, 3);

        self::assertSame(
            ['resultado_aderencia' => 'baixa', 'area' => 'dados', 'areas_apoio' => [], 'natureza' => 'servico'],
            $resultado->paraProspeccao()
        );
    }

    #[Test]
    #[TestDox('RN-60: no empate vence o primeiro na ordem do domínio; o que não está nela vai depois, por código')]
    public function empatePelaOrdem(): void
    {
        $resultado = ResultadoDoQuestionario::calcular([
            new Ponto(Ponto::ADERENCIA, 'baixa', 2),
            new Ponto(Ponto::ADERENCIA, 'media', 2),
            new Ponto(Ponto::AREA, 'zz_fora', 2),
            new Ponto(Ponto::AREA, 'aa_fora', 2),
            new Ponto(Ponto::NATUREZA, 'servico', 1),
            new Ponto(Ponto::NATUREZA, '0', 1),
        ], self::ORDENS, 1);

        self::assertSame('media', $resultado->aderencia);
        self::assertSame('aa_fora', $resultado->area);
        self::assertSame(['zz_fora'], $resultado->areasDeApoio);
        self::assertSame('servico', $resultado->natureza);
    }

    #[Test]
    #[TestDox('RN-60: dimensão sem pontos, ou só com zero, fica sem resultado')]
    public function semPontos(): void
    {
        $resultado = ResultadoDoQuestionario::calcular([new Ponto(Ponto::AREA, 'dados', 0)], [], 1);

        self::assertSame(
            ['resultado_aderencia' => '', 'area' => '', 'areas_apoio' => [], 'natureza' => ''],
            $resultado->paraProspeccao()
        );
    }

    #[Test]
    #[TestDox('RN-33: as áreas de apoio são as outras áreas com ao menos o mínimo de pontos, na ordem do domínio')]
    public function areasDeApoio(): void
    {
        $resultado = ResultadoDoQuestionario::calcular([
            new Ponto(Ponto::AREA, 'dados', 3),
            new Ponto(Ponto::AREA, 'manufatura', 9),
            new Ponto(Ponto::AREA, 'simulacao', 2),
            new Ponto(Ponto::AREA, 'simulacao', 1),
            new Ponto(Ponto::AREA, 'outra', 2),
        ], self::ORDENS, 3);

        self::assertSame('manufatura', $resultado->area);
        self::assertSame(['simulacao', 'dados'], $resultado->areasDeApoio);
    }

    #[Test]
    #[TestDox('RF-DEM-009: as respostas dizem as perguntas que faltam e só gravam com todas respondidas')]
    public function faltam(): void
    {
        $respostas = new RespostasDadas($this->versao(), [1 => 0]);

        self::assertSame([1, 3], $respostas->faltam());
        self::assertSame([1 => 0], $respostas->escolhas());
        Recusa::esperar($this, DemandaRecusada::FALTA_RESPOSTA, fn () => $respostas->exigirTodas(), 1);
        (new RespostasDadas($this->versao(), [0 => 1, 1 => 0, 2 => 0]))->exigirTodas();
    }

    #[Test]
    #[TestDox('RF-DEM-009: recusa a opção que a pergunta não tem')]
    public function opcaoInexistente(): void
    {
        $versao = $this->versao();

        Recusa::esperar($this, DemandaRecusada::OPCAO_INEXISTENTE, fn () => new RespostasDadas($versao, [2 => 5]), 3);
        Recusa::esperar($this, DemandaRecusada::OPCAO_INEXISTENTE, fn () => new RespostasDadas($versao, [9 => 0]), 10);
    }

    #[Test]
    #[TestDox('RF-DEM-013: cada item guarda o texto da versão e os pontos da opção por dimensão')]
    public function itensEPontos(): void
    {
        $respostas = new RespostasDadas($this->versao(), [0 => 0, 2 => 1]);

        self::assertCount(3, $respostas->pontos());
        self::assertSame([
            0 => ['enunciado' => 'Maturidade', 'opcao' => 'Protótipo', 'sigla' => 'TRL 4',
                'papel' => 'maturidade_tecnologica',
                'pontos' => ['aderencia' => 'alta=2', 'area' => 'dados=1,simulacao=3', 'natureza' => '']],
            2 => ['enunciado' => 'Informativa', 'opcao' => 'Não', 'sigla' => '', 'papel' => '',
                'pontos' => ['aderencia' => '', 'area' => '', 'natureza' => '']],
        ], $respostas->itens());
    }

    #[Test]
    #[TestDox('RF-DEM-014: o TRL inicial é o número da sigla da opção da pergunta de maturidade tecnológica')]
    public function nivelDoTrl(): void
    {
        self::assertSame(4, (new RespostasDadas($this->versao(), [0 => 0]))->nivelDoTrl());
        self::assertNull((new RespostasDadas($this->versao(), [0 => 1]))->nivelDoTrl());
        self::assertNull((new RespostasDadas($this->versao(), [1 => 0]))->nivelDoTrl());
    }

    private function versao(): Questionario
    {
        return new Questionario(1, 2, Questionario::PUBLICADA, [
            new Pergunta('Maturidade', [
                new Opcao('Protótipo', [
                    new Ponto(Ponto::ADERENCIA, 'alta', 2),
                    new Ponto(Ponto::AREA, 'dados', 1),
                    new Ponto(Ponto::AREA, 'simulacao', 3),
                ], 'TRL 4'),
                new Opcao('Não sabe', [], 'TRL ?'),
            ], '', 'maturidade_tecnologica'),
            new Pergunta('Porte', [new Opcao('Grande'), new Opcao('Pequena')]),
            new Pergunta('Informativa', [new Opcao('Sim'), new Opcao('Não')]),
        ]);
    }
}
