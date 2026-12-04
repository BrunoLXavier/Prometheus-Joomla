<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Auditoria;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Auditoria\Administrator\Aplicacao\RegistrarMudanca;
use Prometheus\Component\Auditoria\Administrator\Dominio\CelulaDoCsv;
use Prometheus\Component\Auditoria\Administrator\Dominio\Diferenca;
use Prometheus\Testes\Unidade\Dubles\AuditoriaEmMemoria;

final class DiferencaTest extends TestCase
{
    #[Test]
    #[TestDox('RD-12: a alteração guarda antes e depois só dos campos que mudaram')]
    public function soOsCamposQueMudaram(): void
    {
        $diferenca = Diferenca::entre(
            ['rotulo' => 'A', 'ordem' => 1, 'descricao' => null],
            ['rotulo' => 'B', 'ordem' => '1', 'descricao' => 'nova']
        );

        self::assertSame(['rotulo' => 'A', 'descricao' => null], $diferenca->antes);
        self::assertSame(['rotulo' => 'B', 'descricao' => 'nova'], $diferenca->depois);
    }

    #[Test]
    #[TestDox('RD-12: campos técnicos do Joomla (check-out, datas, autor, asset) não entram na diferença')]
    public function ignoraCamposTecnicos(): void
    {
        $diferenca = Diferenca::entre(
            ['checked_out' => 7, 'modified' => '2026-12-03', 'asset_id' => 10],
            ['checked_out' => null, 'modified' => '2026-12-04', 'asset_id' => 11]
        );

        self::assertTrue($diferenca->vazia());
    }

    #[Test]
    #[TestDox('RD-12: na criação não há antes; na exclusão não há depois')]
    public function criacaoEExclusao(): void
    {
        $criacao  = Diferenca::entre([], ['codigo' => 'novo', 'vazio' => null]);
        $exclusao = Diferenca::entre(['codigo' => 'velho'], []);

        self::assertSame([], $criacao->antes);
        self::assertSame(['codigo' => 'novo'], $criacao->depois);
        self::assertSame(['codigo' => 'velho'], $exclusao->antes);
        self::assertSame([], $exclusao->depois);
    }

    #[Test]
    #[TestDox('RD-12: listas comparam pelo conteúdo')]
    public function comparaListas(): void
    {
        self::assertTrue(Diferenca::entre(['grupos' => [1, 2]], ['grupos' => [1, 2]])->vazia());
        self::assertSame(['grupos' => [1, 3]], Diferenca::entre(['grupos' => [1, 2]], ['grupos' => [1, 3]])->depois);
    }

    #[Test]
    #[TestDox('RD-12: a gravação sem mudança não entra na trilha; a com mudança entra só com o que mudou')]
    public function registraSoAMudanca(): void
    {
        $auditoria = new AuditoriaEmMemoria();
        $caso      = new RegistrarMudanca($auditoria);
        $evento    = new EventoDeAuditoria('com_prometheus_configuracao.valor', 3, AcaoAuditada::ALTERACAO, 7);

        $caso->executar($evento->comValores(['rotulo' => 'A', 'ordem' => 1], ['rotulo' => 'A', 'ordem' => 1]));
        self::assertSame([], $auditoria->eventos);

        $caso->executar($evento->comValores(['rotulo' => 'A', 'ordem' => 1], ['rotulo' => 'B', 'ordem' => 1]));
        self::assertSame(['rotulo' => 'A'], $auditoria->unico()->antes());
        self::assertSame(['rotulo' => 'B'], $auditoria->unico()->depois());
    }

    #[Test]
    #[TestDox('RS-08: a exportação da trilha neutraliza fórmula de planilha no início da célula')]
    public function celulaDoCsvSegura(): void
    {
        foreach (['=SOMA(A1)', '+1', '-1', '@x', "\tx", "\rx"] as $perigoso) {
            self::assertSame("'" . $perigoso, CelulaDoCsv::segura($perigoso));
        }

        self::assertSame('Fulano', CelulaDoCsv::segura('Fulano'));
        self::assertSame('', CelulaDoCsv::segura(''));
    }
}
