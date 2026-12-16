<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Prospeccoes;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\DecisaoDaCoordenacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\GrupoDaPessoa;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Identificacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Qualificacao;

final class EtapasEQualificacaoTest extends TestCase
{
    #[Test]
    #[TestDox('RF-PRO-002: os quatro status finais ficam na etapa 7, Encerramento; os outros são a própria etapa')]
    public function etapas(): void
    {
        self::assertSame(Etapas::ENCERRAMENTO, Etapas::etapa(Etapas::NAO_ADERENTE));
        self::assertSame(7, Etapas::numero(Etapas::ACEITA));
        self::assertSame(1, Etapas::numero(Etapas::TRIAGEM));
        self::assertSame(Etapas::APRESENTACAO, Etapas::principal(Etapas::TRIAGEM));
        self::assertSame(Etapas::ACEITA, Etapas::principal(Etapas::EM_AVALIACAO));
        self::assertNull(Etapas::principal(Etapas::DESISTENCIA));
        self::assertTrue(Etapas::final(Etapas::RECUSADA));
        self::assertFalse(Etapas::final(Etapas::EM_AVALIACAO));

        $this->expectException(\InvalidArgumentException::class);
        Etapas::etapa('rascunho');
    }

    #[Test]
    #[TestDox('RN-72: na prospecção encerrada só as Observações se editam; antes, todas as seções')]
    public function fichaEncerrada(): void
    {
        foreach (Etapas::FINAIS as $final) {
            self::assertTrue(Etapas::secaoEditavel($final, 'observacoes'));
            self::assertFalse(Etapas::secaoEditavel($final, 'temperatura'));
            self::assertFalse(Etapas::secaoEditavel($final, 'triagem'));
        }

        self::assertTrue(Etapas::secaoEditavel(Etapas::APRESENTACAO, 'temperatura'));
    }

    #[Test]
    #[TestDox('RN-04: o código interno é PROS-AAAA-NNNN e a identificação exibida, SIGLA-NNN/AAAA')]
    public function identificacao(): void
    {
        self::assertSame('PROS-2026-0007', Identificacao::codigo(2026, 7));
        self::assertSame('ACME-012/2026', Identificacao::exibida('ACME', 12, 2026));
        self::assertSame('012/2026', Identificacao::exibida('', 12, 2026));

        foreach ([[999, 1], [2026, 0], [2026, 10000]] as [$ano, $sequencial]) {
            try {
                Identificacao::codigo($ano, $sequencial);
                self::fail('aceitou ' . $ano . '/' . $sequencial);
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    #[Test]
    #[TestDox('RF-PRO-001, C02: colaborador é do ISI SVP; contato de empresa da prospecção, de Empresa e parceiros')]
    public function grupoDaPessoa(): void
    {
        self::assertSame(GrupoDaPessoa::ISI_SVP, GrupoDaPessoa::de(true, [], [1]));
        self::assertSame(GrupoDaPessoa::EMPRESA_PARCEIROS, GrupoDaPessoa::de(false, [3, 2], [1, 2]));
        self::assertSame(GrupoDaPessoa::OUTROS, GrupoDaPessoa::de(false, [3], [1, 2]));
    }

    #[Test]
    #[TestDox('RF-DEM-014: o TRL inicial vale só na escala de 1 a 9')]
    public function trlInicial(): void
    {
        $q = new Qualificacao('aderente', 'dados', ['simulacao'], 'pdi');

        self::assertNull($q->trlInicial());
        self::assertSame(9, $q->comTrlInicial(9)->trlInicial());
        self::assertNull($q->comTrlInicial(10)->trlInicial());
        self::assertNull($q->comTrlInicial(0)->trlInicial());
        self::assertNull($q->comTrlInicial(5)->comTrlInicial(null)->trlInicial());
    }

    #[Test]
    #[TestDox('RN-33: a área principal não se repete nas áreas de apoio')]
    public function areaPrincipalNoApoio(): void
    {
        $this->expectExceptionObject(new ProspeccaoRecusada(ProspeccaoRecusada::RESULTADO_INVALIDO));

        new Qualificacao('aderente', 'dados', ['dados'], 'pdi');
    }

    #[Test]
    #[TestDox('RN-60: a decisão da Coordenação só cabe quando o resultado pede a reunião semanal')]
    public function decisaoSoQuandoPedida(): void
    {
        $avaliar = new Qualificacao(Qualificacao::AVALIAR, 'dados', [], 'pdi');

        self::assertTrue($avaliar->pedeDecisao());
        self::assertTrue($avaliar->comDecisao(DecisaoDaCoordenacao::SEGUIR)->decidida());
        self::assertFalse($avaliar->decidida());
        $aderente = new Qualificacao('aderente', 'dados', [], 'pdi');
        self::assertFalse($aderente->comDecisao('')->decidida());

        $this->expectExceptionObject(new ProspeccaoRecusada(ProspeccaoRecusada::RESULTADO_INVALIDO));
        $aderente->comDecisao(DecisaoDaCoordenacao::SEGUIR);
    }
}
