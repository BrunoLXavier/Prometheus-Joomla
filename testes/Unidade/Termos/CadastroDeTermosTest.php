<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Termos;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Component\Termos\Administrator\Aplicacao\ConferirTermo;
use Prometheus\Component\Termos\Administrator\Aplicacao\GravarSinonimos;
use Prometheus\Component\Termos\Administrator\Aplicacao\PedidoDeTermo;
use Prometheus\Component\Termos\Administrator\Aplicacao\TermosAfetados;
use Prometheus\Component\Termos\Administrator\Dominio\Sinonimos;
use Prometheus\Component\Termos\Administrator\Dominio\TermoRecusado;
use Prometheus\Testes\Unidade\Dubles\DicionarioEmMemoria;
use Prometheus\Testes\Unidade\Dubles\Portas;
use Prometheus\Testes\Unidade\Dubles\Termos;

final class CadastroDeTermosTest extends TestCase
{
    private const CONTEXTO = 'com_prometheus_termos.termo';

    private Portas $portas;

    private DicionarioEmMemoria $dicionario;

    private int $empresa;

    protected function setUp(): void
    {
        $this->portas     = new Portas(self::CONTEXTO);
        $this->dicionario = new DicionarioEmMemoria($this->portas->bloqueio, self::CONTEXTO);
        $this->empresa    = $this->dicionario->guardar(Termos::termo('empresa', 'Empresa', ['cliente']));
    }

    #[Test]
    #[TestDox('RF-I18N-006: aceita o termo que não usa sinônimo proibido e devolve os sinônimos limpos')]
    public function aceitaOTermo(): void
    {
        $sinonimos = (new ConferirTermo($this->dicionario))->executar(
            $this->pedido(0, 'Prospecção', 'Busca de projeto com a empresa', ' sondagem , Sondagem ')
        );

        self::assertSame(['sondagem'], $sinonimos->de('pt-BR'));
    }

    #[Test]
    #[TestDox('RF-I18N-006: recusa termo ou definição que usa sinônimo proibido de outro termo ou dele mesmo')]
    public function recusaOSinonimo(): void
    {
        $pedidos = [
            $this->pedido(0, 'Contato', 'Pessoa do cliente', ''),
            $this->pedido(0, 'Contrato', 'Contrato assinado; não é um acordo verbal', 'acordo'),
        ];

        foreach ($pedidos as $pedido) {
            try {
                (new ConferirTermo($this->dicionario))->executar($pedido);
                self::fail('Aceitou ' . $pedido->termos['pt-BR']);
            } catch (TermoRecusado $e) {
                self::assertSame(TermoRecusado::USA_SINONIMO, $e->codigo);
            }
        }
    }

    #[Test]
    #[TestDox('RF-I18N-006: na edição, o termo confere com a versão nova dele mesmo, não com a gravada')]
    public function edicaoUsaAVersaoNova(): void
    {
        $sinonimos = (new ConferirTermo($this->dicionario))->executar(
            $this->pedido($this->empresa, 'Empresa', 'Cliente do instituto', 'parceiro')
        );

        self::assertSame(['parceiro'], $sinonimos->de('pt-BR'));
    }

    #[Test]
    #[TestDox('RF-I18N-006: gravar sinônimos audita só os campos que mudaram e devolve os novos')]
    public function gravaEAudita(): void
    {
        $novos = Sinonimos::deListas(['pt-BR' => ['cliente', 'freguês'], 'en-US' => ['client']]);

        $ganhos = $this->gravar()->executar($this->empresa, $novos, 7);

        self::assertSame(['pt-BR' => ['freguês'], 'en-US' => ['client'], 'es-ES' => []], $ganhos->todos());
        self::assertSame(['cliente', 'freguês'], $this->dicionario->sinonimosDe($this->empresa)->de('pt-BR'));
        $evento = $this->portas->auditoria->unico();
        self::assertSame(AcaoAuditada::ALTERACAO, $evento->acao);
        self::assertSame(['sinonimos_pt_br' => 'cliente', 'sinonimos_en_us' => ''], $evento->antes());
        self::assertSame(['sinonimos_pt_br' => 'cliente, freguês', 'sinonimos_en_us' => 'client'], $evento->depois());
    }

    #[Test]
    #[TestDox('RD-12: gravar os mesmos sinônimos não muda nada nem entra na trilha')]
    public function gravarOsMesmosNaoAudita(): void
    {
        $ganhos = $this->gravar()->executar($this->empresa, Sinonimos::deListas(['pt-BR' => ['CLIENTE']]), 7);

        self::assertTrue($ganhos->vazio());
        self::assertSame([], $this->portas->auditoria->eventos);
        self::assertSame(0, $this->portas->transacao->confirmadas);
    }

    #[Test]
    #[TestDox('RF-I18N-004: lista os outros termos que passam a usar um sinônimo novo, também na definição')]
    public function termosAfetados(): void
    {
        $contato = $this->dicionario->guardar(Termos::termo('contato', 'Contato', [], 'Pessoa da firma'));
        $this->dicionario->guardar(Termos::termo('firma_inativa', 'Firma'), false);
        $afetados = new TermosAfetados($this->dicionario);

        $novos = Sinonimos::deListas(['pt-BR' => ['firma'], 'en-US' => ['firm']]);

        self::assertSame([$contato => 'Contato'], $afetados->por($this->empresa, $novos));
        self::assertSame([], $afetados->por($this->empresa, Sinonimos::vazios()));
        self::assertSame([], $afetados->doReativado($this->empresa));
    }

    private function gravar(): GravarSinonimos
    {
        return new GravarSinonimos(
            $this->dicionario,
            $this->portas->auditoria,
            $this->portas->transacao,
            self::CONTEXTO
        );
    }

    private function pedido(int $id, string $termoPt, string $definicao, string $sinonimosPt): PedidoDeTermo
    {
        return new PedidoDeTermo(
            $id,
            ['pt-BR' => $termoPt, 'en-US' => '', 'es-ES' => ''],
            $definicao,
            ['pt-BR' => $sinonimosPt, 'en-US' => '', 'es-ES' => '']
        );
    }
}
