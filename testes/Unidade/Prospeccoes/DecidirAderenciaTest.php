<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Prospeccoes;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\DecisaoDaCoordenacao as Decisao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada as R;

final class DecidirAderenciaTest extends TestCase
{
    private const ID = CenarioDaProspeccao::ID;

    private const USUARIO = CenarioDaProspeccao::USUARIO;

    private CenarioDaProspeccao $cenario;

    protected function setUp(): void
    {
        $this->cenario = new CenarioDaProspeccao();
        $this->decisao(Decisao::FORA);
    }

    #[Test]
    #[TestDox('RN-60: a decisão como estava antes da gravação da seção; vazia sem prospecção')]
    public function antes(): void
    {
        self::assertSame(Decisao::FORA, $this->cenario->decidir()->antes(self::ID));
        self::assertSame('', $this->cenario->decidir()->antes(8));
    }

    #[Test]
    #[TestDox('RN-39: a decisão que encerra leva a prospecção da Triagem a Não aderente pela transição do quadro')]
    public function encerra(): void
    {
        self::assertTrue($this->cenario->decidir()->executar(self::ID, '', self::USUARIO));

        self::assertSame(Etapas::NAO_ADERENTE, $this->cenario->prospeccoes->status[self::ID]);
        self::assertSame([[self::ID, 2]], $this->cenario->fluxo->executadas);
        self::assertSame([self::ID], $this->cenario->fluxo->dispensasEncerradas);
    }

    #[Test]
    #[TestDox('RN-60: "Seguir com a prospecção" não muda o status')]
    public function seguirNaoEncerra(): void
    {
        $this->decisao(Decisao::SEGUIR);

        self::assertFalse($this->cenario->decidir()->executar(self::ID, '', self::USUARIO));
        self::assertSame(Etapas::TRIAGEM, $this->cenario->prospeccoes->status[self::ID]);
    }

    #[Test]
    #[TestDox('RN-39: com requisito pendente, a recusa diz só que a decisão não foi gravada, e nada muda')]
    public function comPendencias(): void
    {
        $this->cenario->fluxo->recusar = true;

        Recusa::esperar($this, R::DECISAO_COM_PENDENCIAS, fn () => $this->cenario->decidir()
            ->executar(self::ID, '', self::USUARIO));
        self::assertSame(Etapas::TRIAGEM, $this->cenario->prospeccoes->status[self::ID]);
    }

    #[Test]
    #[TestDox('RN-71: a transição negada à pessoa recusa a decisão que encerra com o próprio motivo')]
    public function negada(): void
    {
        $this->cenario->fluxo->negadas = [2];

        Recusa::esperar($this, R::TRANSICAO_NEGADA, fn () => $this->cenario->decidir()
            ->executar(self::ID, '', self::USUARIO));
    }

    #[Test]
    #[TestDox('RN-60: fora da Triagem a decisão não muda; igual à de antes, segue sem transição')]
    public function foraDaTriagem(): void
    {
        $this->cenario->prospeccoes->status[self::ID] = Etapas::APRESENTACAO;

        self::assertFalse($this->cenario->decidir()->executar(self::ID, Decisao::FORA, self::USUARIO));
        Recusa::esperar($this, R::DECISAO_FORA_DA_TRIAGEM, fn () => $this->cenario->decidir()
            ->executar(self::ID, Decisao::SEGUIR, self::USUARIO));
    }

    #[Test]
    #[TestDox('RN-39: sem a transição Triagem → Não aderente no fluxo, ou sem a prospecção, recusa')]
    public function semTransicao(): void
    {
        unset($this->cenario->fluxo->transicoes[2]);

        Recusa::esperar($this, R::TRANSICAO_INVALIDA, fn () => $this->cenario->decidir()
            ->executar(self::ID, '', self::USUARIO));
        Recusa::esperar($this, R::INEXISTENTE, fn () => $this->cenario->decidir()->executar(8, '', self::USUARIO));
    }

    private function decisao(string $decisao): void
    {
        $this->cenario->prospeccoes->fotos[self::ID] = Fotos::de(['decisao' => $decisao]);
    }
}
