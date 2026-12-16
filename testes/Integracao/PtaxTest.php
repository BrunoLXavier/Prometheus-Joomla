<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Biblioteca\Joomla\Cotacao\BuscaDaPtax;

/**
 * "Buscar na PTAX" de ponta a ponta (RD-16, RD-17; tarefa 3.13): o pedido do com_ajax (BuscaDaPtax) e o adaptador
 * do serviço Olinda (PtaxDoBancoCentral) pelo HttpFactory do Joomla, contra um servidor https falso com certificado
 * próprio (servidor-ptax.php), sem rede de verdade. O endereço do serviço vem do parâmetro cotacao.ptax_url.
 */
final class PtaxTest extends TesteComBanco
{
    use ServidorDaPtax;

    #[Test]
    #[TestDox('RD-16: a busca devolve a venda do último fechamento até a data, como o serviço a entregou')]
    public function buscaOFechamento(): void
    {
        $this->apontarPara('ok');

        $resposta = $this->buscar(['moeda' => 'usd', 'data' => '2026-12-11']);

        self::assertSame('5.4321', $resposta['cotacao']['valor'] ?? null);
        self::assertSame(['2026-12-10', 'PTAX'], [$resposta['cotacao']['data'], $resposta['cotacao']['fonte']]);
        // O endereço que o adaptador montou: a moeda, a janela de dez dias e a data final, no formato do serviço.
        self::assertStringContainsString(
            "/ok/CotacaoMoedaPeriodo(moeda=@moeda,dataInicial=@dataInicial,dataFinalCotacao=@dataFinalCotacao)"
            . "?@moeda='USD'&@dataInicial='12-01-2026'&@dataFinalCotacao='12-11-2026'&\$format=json",
            urldecode($this->ultimoPedido())
        );
    }

    #[Test]
    #[TestDox('RD-16: cada falha da fonte volta como o motivo para a tela, sem o detalhe técnico')]
    public function falhasDaFonte(): void
    {
        $casos = [
            'erro'     => Text::_('LIB_PROMETHEUS_PTAX_ERRO_HTTP'),
            'invalido' => Text::_('LIB_PROMETHEUS_PTAX_ERRO_RESPOSTA_INVALIDA'),
            'vazio'    => Text::sprintf('LIB_PROMETHEUS_PTAX_ERRO_SEM_BOLETIM', 'USD'),
        ];

        foreach ($casos as $caminho => $mensagem) {
            $this->apontarPara($caminho);
            $resposta = $this->buscar(['moeda' => 'USD', 'data' => '2026-12-11']);
            self::assertSame(['erro' => $mensagem], $resposta, $caminho);
        }

        $this->apontarPara('ok', 'http://127.0.0.1:' . self::$porta);
        $this->recusado('LIB_PROMETHEUS_PTAX_ERRO_CONFIGURACAO', ['moeda' => 'USD']);

        // Porta fechada: o serviço fora do ar.
        $this->apontarPara('ok', 'https://localhost:1');
        $this->recusado('LIB_PROMETHEUS_PTAX_ERRO_FORA_DO_AR', ['moeda' => 'USD']);
    }

    #[Test]
    #[TestDox('RD-16: o serviço que demora mais que a espera do adaptador volta como tempo esgotado')]
    public function tempoEsgotado(): void
    {
        $this->apontarPara('lento');

        self::assertSame(
            ['erro' => Text::_('LIB_PROMETHEUS_PTAX_ERRO_TEMPO_ESGOTADO')],
            $this->buscar(['moeda' => 'USD', 'data' => '2026-12-11'])
        );
    }

    #[Test]
    #[TestDox('RD-16, RD-17: pedido sem POST, sem acesso, mal formado, da base ou com a busca desligada: recusado')]
    public function pedidosRecusados(): void
    {
        $this->apontarPara('ok');
        $casos = [
            'JINVALID_TOKEN_NOTICE'              => ['moeda' => 'USD', 'metodo' => 'GET'],
            'LIB_PROMETHEUS_PTAX_ERRO_ACESSO'    => ['moeda' => 'USD', 'opcao' => 'com_content'],
            'LIB_PROMETHEUS_PTAX_ERRO_PEDIDO'    => ['moeda' => 'US'],
            'LIB_PROMETHEUS_PTAX_ERRO_DA_BASE'   => ['moeda' => 'BRL'],
        ];

        foreach ($casos as $chave => $pedido) {
            $this->recusado($chave, $pedido);
        }

        $this->recusado('LIB_PROMETHEUS_PTAX_ERRO_PEDIDO', ['moeda' => 'USD', 'data' => '2026-02-30']);

        $this->vigencia('cotacao.ptax_ligada', '0');
        $this->recusado('LIB_PROMETHEUS_PTAX_ERRO_INDISPONIVEL', ['moeda' => 'USD']);
    }

    /**
     * @param   array<string, string>  $pedido
     */
    private function recusado(string $chave, array $pedido): void
    {
        self::assertSame(['erro' => Text::_($chave)], $this->buscar($pedido), $chave);
    }

    /**
     * @param   array<string, string>  $pedido  moeda, data, opcao (padrão: as Empresas) e metodo (padrão: POST).
     *
     * @return  array<string, mixed>
     */
    private function buscar(array $pedido): array
    {
        $entrada = Factory::getApplication()->getInput();
        $entrada->server->set('REQUEST_METHOD', $pedido['metodo'] ?? 'POST');
        $entrada->server->set('HTTP_X_CSRF_TOKEN', Session::getFormToken());

        foreach (['opcao' => 'com_prometheus_empresas', 'moeda' => '', 'data' => ''] as $campo => $padrao) {
            $entrada->set($campo, $pedido[$campo] ?? $padrao);
        }

        // O "disponível" vale por requisição; cada busca do teste é uma requisição nova.
        (new \ReflectionProperty(BuscaDaPtax::class, 'disponivelNaRequisicao'))->setValue(null, null);

        return (new BuscaDaPtax())->responder(Factory::getApplication());
    }

    private function apontarPara(string $caminho, string $base = ''): void
    {
        $this->vigencia('cotacao.ptax_url', ($base ?: 'https://localhost:' . self::$porta) . '/' . $caminho);
    }

    private function vigencia(string $codigo, string $valor): void
    {
        $this->db->setQuery(
            'UPDATE #__prometheus_regras_vigencia SET valor = ' . $this->db->quote($valor)
            . ' WHERE parametro_id = (SELECT id FROM #__prometheus_regras_parametro WHERE codigo = '
            . $this->db->quote($codigo) . ')'
        )->execute();
    }

    protected function tearDown(): void
    {
        $entrada = Factory::getApplication()->getInput();
        $entrada->server->set('REQUEST_METHOD', null);
        $entrada->server->set('HTTP_X_CSRF_TOKEN', null);
        parent::tearDown();
    }
}
