<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Demandas;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Component\Demandas\Administrator\Aplicacao\CriarRascunho;
use Prometheus\Component\Demandas\Administrator\Aplicacao\GravarRascunho;
use Prometheus\Component\Demandas\Administrator\Aplicacao\PublicarVersao;
use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;
use Prometheus\Component\Demandas\Administrator\Dominio\Opcao;
use Prometheus\Component\Demandas\Administrator\Dominio\Pergunta;
use Prometheus\Component\Demandas\Administrator\Dominio\Ponto;
use Prometheus\Component\Demandas\Administrator\Dominio\Questionario;

final class VersoesDoQuestionarioTest extends TestCase
{
    private const ADMIN = 42;

    private CenarioDaDemanda $cenario;

    protected function setUp(): void
    {
        $this->cenario = new CenarioDaDemanda();
    }

    #[Test]
    #[TestDox('RF-DEM-008: o rascunho novo começa como cópia da versão em uso, com o número seguinte, e é auditado')]
    public function criaRascunhoDaVersaoEmUso(): void
    {
        $id = (new CriarRascunho($this->cenario->portasDaDemanda))->executar(self::ADMIN);

        $rascunho = $this->cenario->questionario->versao($id);
        self::assertSame([2, Questionario::RASCUNHO], [$rascunho?->numero, $rascunho?->situacao]);
        self::assertEquals(CenarioDaDemanda::perguntas(), $rascunho?->perguntas);
        $depois = $this->cenario->portas->auditoria->unico()->depois();
        self::assertSame(['situacao' => 'rascunho', 'perguntas' => 2], $depois);
        $criar = new CriarRascunho($this->cenario->portasDaDemanda);
        Recusa::esperar($this, DemandaRecusada::JA_HA_RASCUNHO, fn () => $criar->executar(self::ADMIN));
    }

    #[Test]
    #[TestDox('RF-DEM-008: sem versão publicada, o rascunho começa vazio')]
    public function criaRascunhoVazio(): void
    {
        $this->cenario->questionario->versoes = [];

        $id = (new CriarRascunho($this->cenario->portasDaDemanda))->executar(self::ADMIN);

        self::assertSame([], $this->cenario->questionario->versao($id)?->perguntas);
    }

    #[Test]
    #[TestDox('RF-DEM-008: grava as perguntas do rascunho e audita só as que mudaram, antes e depois')]
    public function gravaRascunho(): void
    {
        $id        = $this->rascunho();
        $perguntas = CenarioDaDemanda::perguntas();
        $perguntas = [$perguntas[0], new Pergunta('Porte', [new Opcao('G'), new Opcao('P')]), new Pergunta('Nova', [])];

        (new GravarRascunho($this->cenario->portasDaDemanda))->executar($id, $perguntas, self::ADMIN);

        self::assertCount(3, $this->cenario->questionario->versao($id)->perguntas ?? []);
        $evento = $this->cenario->portas->auditoria->eventos[1];
        self::assertSame(['pergunta_2', 'pergunta_3'], array_keys($evento->depois()));
        self::assertSame('', $evento->antes()['pergunta_3']);
        self::assertStringContainsString('"enunciado":"Natureza"', $evento->antes()['pergunta_2']);
        self::assertStringContainsString('"enunciado":"Porte"', $evento->depois()['pergunta_2']);
    }

    #[Test]
    #[TestDox('RF-DEM-008: a pergunta que sai do rascunho fica vazia depois, na auditoria')]
    public function perguntaQueSai(): void
    {
        $id = $this->rascunho();

        (new GravarRascunho($this->cenario->portasDaDemanda))->executar($id, [], self::ADMIN);

        $evento = $this->cenario->portas->auditoria->eventos[1];
        self::assertSame(['pergunta_1' => '', 'pergunta_2' => ''], $evento->depois());
    }

    #[Test]
    #[TestDox('RF-BAS-007: gravar e publicar o rascunho exigem o bloqueio de edição de quem grava')]
    public function exigeBloqueio(): void
    {
        $id = (new CriarRascunho($this->cenario->portasDaDemanda))->executar(self::ADMIN);

        try {
            (new GravarRascunho($this->cenario->portasDaDemanda))->executar($id, [], self::ADMIN);
            self::fail('gravou sem o bloqueio');
        } catch (SemBloqueio) {
            self::assertCount(2, $this->cenario->questionario->versao($id)->perguntas ?? []);
        }

        $this->expectException(SemBloqueio::class);
        (new PublicarVersao($this->cenario->portasDaDemanda))->executar($id, self::ADMIN);
    }

    #[Test]
    #[TestDox('RF-DEM-008: só o rascunho muda; o domínio recusa resultado fora dele e nada se grava')]
    public function recusaGravacao(): void
    {
        $id = $this->rascunho();
        $this->cenario->portas->abrir(1, self::ADMIN);
        $this->cenario->portas->abrir(9, self::ADMIN);
        $gravar = new GravarRascunho($this->cenario->portasDaDemanda);
        $fora   = [new Pergunta('a', [new Opcao('x', [new Ponto(Ponto::AREA, 'sumiu', 1)])])];

        Recusa::esperar($this, DemandaRecusada::NAO_E_RASCUNHO, fn () => $gravar->executar(1, [], self::ADMIN));
        Recusa::esperar($this, DemandaRecusada::INEXISTENTE, fn () => $gravar->executar(9, [], self::ADMIN));
        Recusa::esperar(
            $this,
            DemandaRecusada::RESULTADO_DESCONHECIDO,
            fn () => $gravar->executar($id, $fora, self::ADMIN)
        );
        self::assertCount(2, $this->cenario->questionario->versao($id)->perguntas ?? []);
    }

    #[Test]
    #[TestDox('RF-DEM-008: publicar põe o rascunho em uso e arquiva a versão anterior, cada mudança auditada')]
    public function publica(): void
    {
        $id = $this->rascunho();

        (new PublicarVersao($this->cenario->portasDaDemanda))->executar($id, self::ADMIN);

        self::assertSame($id, $this->cenario->questionario->emUso()?->id);
        self::assertSame(Questionario::ARQUIVADA, $this->cenario->questionario->versao(1)?->situacao);
        $eventos = $this->cenario->portas->auditoria->eventos;
        self::assertSame([$id, 1], [$eventos[1]->registroId, $eventos[2]->registroId]);
        self::assertSame(['situacao' => 'publicada'], $eventos[1]->depois());
        self::assertSame(['situacao' => 'arquivada'], $eventos[2]->depois());
    }

    #[Test]
    #[TestDox('RF-DEM-008: a primeira versão publicada não arquiva nada; publicar recusa o que não passa')]
    public function publicaPrimeira(): void
    {
        $this->cenario->questionario->versoes = [];
        $id                                   = $this->rascunho();
        $publicar                             = new PublicarVersao($this->cenario->portasDaDemanda);

        Recusa::esperar($this, DemandaRecusada::SEM_PERGUNTAS, fn () => $publicar->executar($id, self::ADMIN));
        $gravar = new GravarRascunho($this->cenario->portasDaDemanda);
        $gravar->executar($id, CenarioDaDemanda::perguntas(), self::ADMIN);
        $publicar->executar($id, self::ADMIN);

        self::assertCount(3, $this->cenario->portas->auditoria->eventos);
        $this->cenario->portas->abrir(9, self::ADMIN);
        Recusa::esperar($this, DemandaRecusada::NAO_E_RASCUNHO, fn () => $publicar->executar($id, self::ADMIN));
        Recusa::esperar($this, DemandaRecusada::NAO_E_RASCUNHO, fn () => $publicar->executar(9, self::ADMIN));
    }

    private function rascunho(): int
    {
        $id = (new CriarRascunho($this->cenario->portasDaDemanda))->executar(self::ADMIN);
        $this->cenario->portas->abrir($id, self::ADMIN);

        return $id;
    }
}
