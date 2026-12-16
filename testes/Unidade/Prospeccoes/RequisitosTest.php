<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Prospeccoes;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\DecisaoDaCoordenacao as Decisao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\GrupoDaPessoa;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Qualificacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaApresentacao as Apresentacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaTriagem as Triagem;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDoEncerramento as Encerramento;

final class RequisitosTest extends TestCase
{
    #[Test]
    #[TestDox('RN-60: a prospecção completa cumpre todos os requisitos da Triagem')]
    public function triagemCompleta(): void
    {
        self::assertSame(array_fill_keys(array_keys(Triagem::SECOES), true), Triagem::cumpridos(Fotos::de()));
    }

    #[Test]
    #[TestDox('RN-26: sem porte, UF, ponto focal da empresa, questionário, área ou natureza a Triagem não sai')]
    public function triagemIncompleta(): void
    {
        $foto = Fotos::de([
            'uf'           => '',
            'pessoas'      => [
                ['grupo' => GrupoDaPessoa::ISI_SVP, 'pontoFocal' => true],
                ['grupo' => GrupoDaPessoa::EMPRESA_PARCEIROS, 'pontoFocal' => false],
            ],
            'qualificacao' => new Qualificacao('', '', [], 'pdi'),
        ]);

        self::assertSame([
            Triagem::EMPRESA_PORTE_UF        => false,
            Triagem::PONTO_FOCAL_DA_EMPRESA  => false,
            Triagem::QUESTIONARIO_RESPONDIDO => false,
            Triagem::AREA_E_NATUREZA         => false,
            Triagem::DECISAO_DA_COORDENACAO  => true,
        ], Triagem::cumpridos($foto));
    }

    #[Test]
    #[TestDox('RN-60: com o resultado "Avaliar na reunião semanal", só a decisão "Seguir com a prospecção" cumpre')]
    public function soSeguirCumpre(): void
    {
        $avaliar = new Qualificacao(Qualificacao::AVALIAR, 'dados', [], 'pdi');
        $cumpre  = fn (Qualificacao $q) => Triagem::cumpridos(Fotos::de(['qualificacao' => $q]))
            [Triagem::DECISAO_DA_COORDENACAO];

        self::assertFalse($cumpre($avaliar));
        self::assertTrue($cumpre($avaliar->comDecisao(Decisao::SEGUIR)));
        self::assertFalse($cumpre($avaliar->comDecisao(Decisao::FORA)));
        self::assertFalse($cumpre($avaliar->comDecisao(Decisao::ENCAMINHAR)));
    }

    #[Test]
    #[TestDox('RN-39: "Encaminhar ou coexecutar" só encerra com o encaminhamento registrado na justificativa')]
    public function encerramento(): void
    {
        $chave   = Encerramento::ENCAMINHAMENTO_NA_JUSTIFICATIVA;
        $cumpre  = fn (string $decisao, string $justificativa) => Encerramento::cumpridos(
            Fotos::de(['decisao' => $decisao, 'justificativa' => $justificativa])
        )[$chave];

        self::assertFalse($cumpre(Decisao::ENCAMINHAR, '  '));
        self::assertTrue($cumpre(Decisao::ENCAMINHAR, 'Encaminhada ao ISI Química'));
        self::assertTrue($cumpre(Decisao::FORA, ''));
        self::assertSame('justificativa_aderencia', Encerramento::CAMPOS[$chave]);
        self::assertSame('triagem', Encerramento::SECOES[$chave]);
    }

    #[Test]
    #[TestDox('RN-39: só "Fora do perfil" e "Encaminhar ou coexecutar" encerram, como Não aderente')]
    public function decisaoQueEncerra(): void
    {
        self::assertFalse(Decisao::encerra(Decisao::SEGUIR));
        self::assertFalse(Decisao::encerra(''));
        self::assertTrue(Decisao::encerra(Decisao::FORA));
        self::assertTrue(Decisao::encerra(Decisao::ENCAMINHAR));
        self::assertSame('nao_aderente', Decisao::STATUS_DO_ENCERRAMENTO);
    }

    #[Test]
    #[TestDox('RF-APR-001: a prospecção completa cumpre todos os requisitos da Apresentação')]
    public function apresentacaoCompleta(): void
    {
        self::assertSame(array_fill_keys(array_keys(Apresentacao::SECOES), true), Apresentacao::cumpridos(Fotos::de()));
    }

    #[Test]
    #[TestDox('RN-53: o resumo à empresa, a pasta e o canal, o Líder e a temperatura são requisitos à parte')]
    public function apresentacaoIncompleta(): void
    {
        $foto = Fotos::de([
            'apresentacao' => Fotos::apresentacao(['resumo' => '']),
            'linkCanal'    => '',
            'liderId'      => 0,
            'temperatura'  => '',
        ]);

        self::assertSame([
            Apresentacao::APRESENTACAO_REGISTRADA => true,
            Apresentacao::RESUMO_A_EMPRESA        => false,
            Apresentacao::PASTA_E_CANAL           => false,
            Apresentacao::LIDER_DESIGNADO         => false,
            Apresentacao::TEMPERATURA_CALCULADA   => false,
            Apresentacao::VISITA_E_AMBIENTES      => true,
        ], Apresentacao::cumpridos($foto));
    }

    #[Test]
    #[TestDox('RF-APR-001: a apresentação presencial sem a visita deixa a visita e os ambientes por fazer')]
    public function presencialSemVisita(): void
    {
        $foto = Fotos::de(['apresentacao' => Fotos::apresentacao(['ambientes' => ' '])]);

        self::assertTrue(Apresentacao::cumpridos($foto)[Apresentacao::APRESENTACAO_REGISTRADA]);
        self::assertFalse(Apresentacao::cumpridos($foto)[Apresentacao::VISITA_E_AMBIENTES]);
    }
}
