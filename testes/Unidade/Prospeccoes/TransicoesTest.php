<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Prospeccoes;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\Valor\Motivo;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada as R;

final class TransicoesTest extends TestCase
{
    private const ID = CenarioDaProspeccao::ID;

    private const USUARIO = CenarioDaProspeccao::USUARIO;

    private CenarioDaProspeccao $cenario;

    protected function setUp(): void
    {
        $this->cenario = new CenarioDaProspeccao();
    }

    #[Test]
    #[TestDox('RN-71: a transição do quadro muda o status, encerra as dispensas e recalcula a temperatura')]
    public function muda(): void
    {
        $this->cenario->mudar()->executar(self::ID, 1, self::USUARIO);

        self::assertSame(Etapas::APRESENTACAO, $this->cenario->prospeccoes->status[self::ID]);
        self::assertSame([self::ID], $this->cenario->fluxo->dispensasEncerradas);
        self::assertSame(Etapas::APRESENTACAO, $this->cenario->prospeccoes->avaliacoes[self::ID]['momento']);
        self::assertSame(['temperatura' => 'quente', 'temperatura_pontos' => '12.000'], $this->cenario->portas
            ->auditoria->unico()->depois());
    }

    #[Test]
    #[TestDox('RN-71: recusa a transição negada à pessoa, a que não sai do status atual e a de exceção')]
    public function recusaTransicaoInvalida(): void
    {
        $this->cenario->fluxo->negadas = [1];
        $mudar                         = $this->cenario->mudar();

        Recusa::esperar($this, R::TRANSICAO_NEGADA, fn () => $mudar->executar(self::ID, 1, self::USUARIO));
        Recusa::esperar($this, R::TRANSICAO_INVALIDA, fn () => $mudar->executar(self::ID, 4, self::USUARIO));
        Recusa::esperar($this, R::TRANSICAO_INVALIDA, fn () => $mudar->executar(self::ID, 3, self::USUARIO));
        Recusa::esperar($this, R::TRANSICAO_INVALIDA, fn () => $mudar->executar(self::ID, 9, self::USUARIO));
        $this->cenario->portas->abrir(8, self::USUARIO);
        Recusa::esperar($this, R::INEXISTENTE, fn () => $mudar->executar(8, 2, self::USUARIO));
        self::assertSame(Etapas::TRIAGEM, $this->cenario->prospeccoes->status[self::ID]);
    }

    #[Test]
    #[TestDox('RN-71: a transição recusada pelos requisitos não muda nada')]
    public function recusadaPelosRequisitos(): void
    {
        $this->cenario->fluxo->recusar = true;

        Recusa::esperar($this, R::TRANSICAO_RECUSADA, fn () => $this->mudarPara1());
        self::assertSame([], $this->cenario->fluxo->dispensasEncerradas);
        self::assertSame([], $this->cenario->portas->auditoria->eventos);
    }

    #[Test]
    #[TestDox('RF-BAS-007: mudar o status exige o bloqueio de edição de quem muda')]
    public function exigeBloqueio(): void
    {
        $this->expectException(SemBloqueio::class);

        $this->cenario->mudar()->executar(self::ID, 1, 99);
    }

    #[Test]
    #[TestDox('RN-70: a temperatura com parâmetro fora do formato segura a transição comum')]
    public function reguaInvalidaSeguraTransicaoComum(): void
    {
        $this->cenario->vizinhos->faixas = 'x';

        Recusa::esperar($this, R::REGUA_INVALIDA, fn () => $this->mudarPara1());
        self::assertSame(Etapas::TRIAGEM, $this->cenario->prospeccoes->status[self::ID]);
    }

    #[Test]
    #[TestDox('RF-PRO-012: a transição fora do quadro muda o status com motivo, auditada como exceção')]
    public function foraDoQuadro(): void
    {
        $motivo = new Motivo('pedido da Coordenação');
        $this->cenario->foraDoQuadro()->executar(self::ID, Etapas::EM_AVALIACAO, $motivo, self::USUARIO);

        self::assertSame(Etapas::EM_AVALIACAO, $this->cenario->prospeccoes->status[self::ID]);
        $evento = $this->cenario->portas->auditoria->eventos[1];
        self::assertSame(AcaoAuditada::EXCECAO_DE_STATUS, $evento->acao);
        self::assertSame(['status' => 'triagem'], $evento->antes());
        self::assertSame(['status' => 'em_avaliacao'], $evento->depois());
        self::assertSame('pedido da Coordenação', $evento->motivo());
        self::assertSame([self::ID], $this->cenario->fluxo->dispensasEncerradas);
    }

    #[Test]
    #[TestDox('RF-PRO-012: fora do quadro, o parâmetro fora do formato vai para o log e não segura o status')]
    public function foraDoQuadroComReguaInvalida(): void
    {
        $this->cenario->vizinhos->pontosDasRespostas = 'x';

        $this->cenario->foraDoQuadro()->executar(self::ID, Etapas::EM_AVALIACAO, new Motivo('m'), self::USUARIO);

        self::assertSame(Etapas::EM_AVALIACAO, $this->cenario->prospeccoes->status[self::ID]);
        self::assertCount(1, $this->cenario->fluxo->falhas);
        self::assertStringContainsString('prospecção 7 foi para em_avaliacao', $this->cenario->fluxo->falhas[0]);
    }

    #[Test]
    #[TestDox('RF-PRO-012: recusa ir ao mesmo status, a status sem exceção, a partir de encerrada ou recusada')]
    public function foraDoQuadroRecusado(): void
    {
        $fora = fn (string $para, int $id = self::ID) => fn () => $this->cenario->foraDoQuadro()
            ->executar($id, $para, new Motivo('m'), self::USUARIO);

        Recusa::esperar($this, R::TRANSICAO_INVALIDA, $fora(Etapas::TRIAGEM));
        Recusa::esperar($this, R::TRANSICAO_INVALIDA, $fora(Etapas::ACEITA));
        $this->cenario->fluxo->recusar = true;
        Recusa::esperar($this, R::TRANSICAO_RECUSADA, $fora(Etapas::EM_AVALIACAO));
        $this->cenario->prospeccoes->status[self::ID] = Etapas::DESISTENCIA;
        Recusa::esperar($this, R::JA_ENCERRADA, $fora(Etapas::EM_AVALIACAO));
        $this->cenario->portas->abrir(8, self::USUARIO);
        Recusa::esperar($this, R::INEXISTENTE, $fora(Etapas::EM_AVALIACAO, 8));
    }

    private function mudarPara1(): void
    {
        $this->cenario->mudar()->executar(self::ID, 1, self::USUARIO);
    }
}
