<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\ExclusaoDefinitiva\ExclusaoRecusada;
use Prometheus\Biblioteca\Inativacao\ComandoComMotivo;
use Prometheus\Biblioteca\Inativacao\InativacaoRecusada;
use Prometheus\Biblioteca\Valor\Dinheiro;
use Prometheus\Biblioteca\Valor\Moeda;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoComponent;

/**
 * Domínios, valores, moedas e cotações do com_prometheus_configuracao, pelos casos de uso do serviço do componente
 * e os adaptadores do banco.
 */
final class ConfiguracaoTest extends TesteComBanco
{
    private const DOMINIOS = '#__prometheus_configuracao_dominio';
    private const VALORES  = '#__prometheus_configuracao_dominio_valor';
    private const MOEDAS   = '#__prometheus_configuracao_moeda';
    private const VALOR    = 'com_prometheus_configuracao.valor';

    private int $dominio;

    /** @var array<string, int> */
    private array $valores = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->dominio = $this->inserir(self::DOMINIOS, ['codigo' => 'porte_teste', 'nome_pt_br' => 'Porte de teste']);

        foreach (['grande' => 1, 'medio' => 0, 'pequeno' => 0] as $codigo => $protegido) {
            $this->valores[$codigo] = $this->inserir(self::VALORES, [
                'dominio_id' => $this->dominio, 'codigo' => $codigo, 'rotulo_pt_br' => ucfirst($codigo),
                'ordem' => \count($this->valores), 'protegido' => $protegido,
            ]);
        }
    }

    #[Test]
    #[TestDox('RF-BAS-001: inativar com motivo tira o valor das seleções sem apagar e a auditoria guarda o motivo')]
    public function inativaOValor(): void
    {
        $id = $this->valores['medio'];
        $this->abrir(self::VALORES, $id);

        self::componente(ConfiguracaoComponent::class)->inativar(self::VALOR)
            ->executar(new ComandoComMotivo($id, self::admin(), 'teste'));

        $linha = $this->linha(self::VALORES, $id);
        self::assertSame(
            ['inativo', 'teste', self::admin()],
            [$linha['situacao'], $linha['motivo_inativacao'], (int) $linha['modified_by']]
        );
        self::assertSame(['grande', 'pequeno'], $this->ativos());
        $evento = $this->eventos(self::VALOR, $id)[0];
        self::assertSame(['inativacao', 'teste'], [$evento->acao, $evento->motivo]);
        self::assertSame(['situacao' => 'inativo'], json_decode($evento->depois, true));
    }

    #[Test]
    #[TestDox('RF-BAS-001: reativar devolve o valor às seleções, apaga o motivo e entra na trilha')]
    public function reativaOValor(): void
    {
        $id = $this->valores['medio'];
        $this->abrir(self::VALORES, $id);
        $configuracao = self::componente(ConfiguracaoComponent::class);
        $configuracao->inativar(self::VALOR)->executar(new ComandoComMotivo($id, self::admin(), 'teste'));

        $configuracao->reativar(self::VALOR)->executar(new ComandoComMotivo($id, self::admin(), 'voltou'));

        self::assertNull($this->linha(self::VALORES, $id)['motivo_inativacao']);
        self::assertSame(['grande', 'medio', 'pequeno'], $this->ativos());
        self::assertSame(['inativacao', 'reativacao'], array_column($this->eventos(self::VALOR, $id), 'acao'));
    }

    #[Test]
    #[TestDox('RF-BAS-007: sem o registro aberto para edição por quem escreve, a inativação é recusada')]
    public function exigeOBloqueio(): void
    {
        $this->expectException(SemBloqueio::class);

        try {
            self::componente(ConfiguracaoComponent::class)->inativar(self::VALOR)
                ->executar(new ComandoComMotivo($this->valores['medio'], self::admin(), 'teste'));
        } finally {
            self::assertSame('ativo', $this->linha(self::VALORES, $this->valores['medio'])['situacao']);
        }
    }

    #[Test]
    #[TestDox('RD-19: o valor protegido, e o domínio que o tem, não se inativam nem se excluem')]
    public function protegidoNaoSai(): void
    {
        $configuracao = self::componente(ConfiguracaoComponent::class);
        $this->abrir(self::VALORES, $this->valores['grande']);
        $this->abrir(self::DOMINIOS, $this->dominio);
        $comando = new ComandoComMotivo($this->valores['grande'], self::admin(), 'teste');

        $recusas = [
            fn () => $configuracao->inativar(self::VALOR)->executar($comando),
            fn () => $configuracao->excluirDefinitivamente(self::VALOR)->executar($comando),
            fn () => $configuracao->inativar('com_prometheus_configuracao.dominio')
                ->executar(new ComandoComMotivo($this->dominio, self::admin(), 'teste')),
        ];

        foreach ($recusas as $recusa) {
            try {
                $recusa();
                self::fail('Aceitou mexer no protegido');
            } catch (InativacaoRecusada | ExclusaoRecusada $e) {
                self::assertSame('PROTEGIDO', $e->codigo);
            }
        }

        self::assertSame(['grande', 'medio', 'pequeno'], $this->ativos());
    }

    #[Test]
    #[TestDox('RF-BAS-002: sem dependência, a exclusão definitiva apaga o valor e audita os dados de antes')]
    public function excluiOValorSemUso(): void
    {
        $id = $this->valores['pequeno'];
        $this->abrir(self::VALORES, $id);

        self::componente(ConfiguracaoComponent::class)->excluirDefinitivamente(self::VALOR)
            ->executar(new ComandoComMotivo($id, self::admin(), 'criado por engano'));

        self::assertNull($this->linha(self::VALORES, $id));
        $evento = $this->eventos(self::VALOR, $id)[0];
        self::assertSame(['exclusao_definitiva', 'criado por engano'], [$evento->acao, $evento->motivo]);
        self::assertSame('pequeno', json_decode($evento->antes, true)['codigo']);
    }

    #[Test]
    #[TestDox('RF-BAS-002: o domínio com valores não se exclui; a recusa diz quantos dependem dele')]
    public function dominioComValoresNaoSeExclui(): void
    {
        $this->db->setQuery('UPDATE ' . self::VALORES . ' SET protegido = 0')->execute();
        $this->abrir(self::DOMINIOS, $this->dominio);

        try {
            self::componente(ConfiguracaoComponent::class)
                ->excluirDefinitivamente('com_prometheus_configuracao.dominio')
                ->executar(new ComandoComMotivo($this->dominio, self::admin(), 'teste'));
            self::fail('Excluiu o domínio com valores');
        } catch (ExclusaoRecusada $e) {
            self::assertSame(ExclusaoRecusada::TEM_DEPENDENCIAS, $e->codigo);
            self::assertSame(3, $e->dependencias[0]->quantidade);
        }

        self::assertNotNull($this->linha(self::DOMINIOS, $this->dominio));
    }

    #[Test]
    #[TestDox('RD-15: a moeda base não se inativa; outra moeda se inativa com motivo')]
    public function moedaBaseProtegida(): void
    {
        $configuracao = self::componente(ConfiguracaoComponent::class);
        $ids          = $this->db->setQuery('SELECT codigo, id FROM ' . self::MOEDAS)->loadAssocList('codigo', 'id');
        $this->abrir(self::MOEDAS, (int) $ids['BRL']);
        $this->abrir(self::MOEDAS, (int) $ids['EUR']);

        try {
            $configuracao->inativar('com_prometheus_configuracao.moeda')
                ->executar(new ComandoComMotivo((int) $ids['BRL'], self::admin(), 'teste'));
            self::fail('Inativou a moeda base');
        } catch (InativacaoRecusada $e) {
            self::assertSame(InativacaoRecusada::PROTEGIDO, $e->codigo);
        }

        $configuracao->inativar('com_prometheus_configuracao.moeda')
            ->executar(new ComandoComMotivo((int) $ids['EUR'], self::admin(), 'sem uso'));
        self::assertSame(['BRL', 'USD'], array_map(fn ($m) => $m->codigoIso, $configuracao->moedasAtivas()));
    }

    #[Test]
    #[TestDox('RD-17: a cotação salva do dia é a que o valor em outra moeda usa para a moeda base')]
    public function cotacaoDoDia(): void
    {
        $this->inserir('#__prometheus_configuracao_cotacao', [
            'moeda' => 'USD', 'data' => '2026-12-04', 'valor' => '5.12345678', 'fonte' => 'manual',
        ]);
        $configuracao = self::componente(ConfiguracaoComponent::class);

        $cotacao = $configuracao->cotacao($configuracao->moeda('USD'), new \DateTimeImmutable('2026-12-04'));

        self::assertNotNull($cotacao);
        self::assertTrue($configuracao->haCotacaoSalva());
        self::assertNull($configuracao->cotacao($configuracao->moeda('USD'), new \DateTimeImmutable('2026-12-05')));
        $reais = Dinheiro::fromString('100', $configuracao->moeda('USD'), $cotacao)->convertido(new Moeda('BRL', 2));
        self::assertSame('512.3457', $reais->valor());
    }

    /**
     * @return  list<string>
     */
    private function ativos(): array
    {
        $valores = self::componente(ConfiguracaoComponent::class)->valoresAtivos('porte_teste');

        return array_map(fn ($v) => $v->codigo(), $valores);
    }
}
