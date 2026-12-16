<?php

declare(strict_types=1);

namespace Prometheus\Testes\Integracao;

use Joomla\CMS\Factory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresComponent;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\PedidoDeDelegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;
use Prometheus\Component\Delegacao\Administrator\Extension\DelegacaoComponent;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\DecisaoDaCoordenacao as Decisao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;

/**
 * A delegação da condução no banco: a fila das áreas (Colaboradores), a carga pelo evento, a troca do Líder pelo
 * aceite (Prospecções) e o cancelamento automático da pendente quando a prospecção encerra (RF-DEL-002 a 009,
 * RN-34, RN-37, RN-78).
 */
final class DelegacaoTest extends TesteComBanco
{
    use EntradaFicticia;

    private const DELEGACOES = '#__prometheus_delegacao_delegacao';
    private const RESPOSTAS  = '#__prometheus_delegacao_resposta';

    private int $lider;

    private int $primeiro;

    private int $segundo;

    private int $id;

    protected function setUp(): void
    {
        parent::setUp();
        self::ligarPlugins();
        // Os avisos por e-mail falham calados (vão ao log): o contêiner não tem servidor de e-mail.
        Factory::getApplication()->set('mailonline', false);
        $this->lider    = $this->colaborador('Líder Atual Fictício', 'scf');
        $this->primeiro = $this->colaborador('Primeiro da Fila', 'scf', self::admin());
        $this->segundo  = $this->colaborador('Segundo da Fila', 'scf');
        $this->naFila($this->primeiro, 'scf', 1);
        $this->naFila($this->segundo, 'scf', 2);
        $empresa  = $this->empresa('11444777000161', 'Empresa Fictícia da Delegação');
        $this->id = $this->prospeccao($empresa, $this->lider);
    }

    protected function tearDown(): void
    {
        Factory::getApplication()->set('mailonline', true);
        parent::tearDown();
    }

    #[Test]
    #[TestDox('RF-DEL-002, RN-37, RN-78: o sugerido vai ao fim da fila, e a pendente conta na carga do evento')]
    public function designarOSugerido(): void
    {
        $delegacao = $this->delegar($this->primeiro);

        $linha = $this->linha(self::DELEGACOES, $delegacao);
        self::assertSame([Delegacao::PENDENTE, $this->primeiro, $this->primeiro, null, 0], [
            $linha['situacao'], (int) $linha['colaborador_id'], (int) $linha['sugerido_id'], $linha['justificativa'],
            (int) $linha['desvio_da_fila'],
        ]);
        self::assertSame([$this->segundo, $this->primeiro], $this->fila('scf'));
        self::assertNotNull($this->posicao($this->primeiro)['ultima_designacao']);
        self::assertSame(
            [
                $this->primeiro => ['conducao' => 1, 'execucao' => null],
                $this->segundo  => ['conducao' => 0, 'execucao' => null],
            ],
            self::componente(ColaboradoresComponent::class)->cargas([$this->primeiro, $this->segundo])
        );
        self::assertSame('criacao', $this->eventos(Contexto::DELEGACAO_DELEGACAO, $delegacao)[0]->acao);
    }

    #[Test]
    #[TestDox('RN-37: designar fora da ordem exige a justificativa; com ela, o desvio fica gravado')]
    public function designarForaDaOrdem(): void
    {
        try {
            $this->delegar($this->segundo);
            self::fail('Designou fora da ordem sem justificativa');
        } catch (DelegacaoRecusada $e) {
            self::assertSame(DelegacaoRecusada::SEM_JUSTIFICATIVA, $e->codigo);
        }

        self::assertSame(0, $this->contar(self::DELEGACOES, "prospeccao_id = {$this->id}"));
        self::assertSame([$this->primeiro, $this->segundo], $this->fila('scf'));

        $linha = $this->linha(self::DELEGACOES, $this->delegar($this->segundo, 'Conhece o cliente fictício'));
        self::assertSame(['Conhece o cliente fictício', 1, $this->primeiro], [
            $linha['justificativa'], (int) $linha['desvio_da_fila'], (int) $linha['sugerido_id'],
        ]);
        self::assertSame([$this->primeiro, $this->segundo], $this->fila('scf'));
    }

    #[Test]
    #[TestDox('RF-DEL-008, RN-02: o aceite do designado troca o Líder da prospecção e fecha a delegação')]
    public function aceiteTrocaOLider(): void
    {
        $delegacao = $this->delegar($this->primeiro);

        self::componente(DelegacaoComponent::class)->casos()->aceitar()->executar($delegacao, self::admin());

        self::assertSame($this->primeiro, self::prospeccoes()->prospeccao($this->id)['liderId']);
        self::assertSame(Delegacao::ACEITA, $this->linha(self::DELEGACOES, $delegacao)['situacao']);
        self::assertTrue(self::componente(DelegacaoComponent::class)->casos()->repositorio()
            ->aceitaPara($this->id, $this->primeiro));
        self::assertTrue(self::prospeccoes()->ehLider($this->id), 'O designado ligado à conta passa a ser o Líder');
    }

    #[Test]
    #[TestDox('RF-DEL-008: a pendente se cancela sozinha ao encerrar, com o motivo todo no idioma da frase')]
    public function cancelamentoAutomatico(): void
    {
        $delegacao = $this->delegar($this->primeiro);
        $this->abrir(self::PROSPECCOES, $this->id);
        $this->gravarNaProspeccao($this->id, [
            'decisao_aderencia'   => Decisao::FORA,
            'causa_nao_conversao' => 'fora_de_perfil',
            'data_decisao'        => '2026-12-01',
        ]);

        self::assertTrue(self::prospeccoes()->decidirAderencia($this->id, ''));

        self::assertSame(Etapas::NAO_ADERENTE, $this->statusDe($this->id));
        self::assertSame(Delegacao::CANCELADA, $this->linha(self::DELEGACOES, $delegacao)['situacao']);
        // O site de teste está em en-GB, sem os arquivos do Prometheus: a frase cai para o pt-BR, e o status junto.
        self::assertSame([
            'situacao' => Delegacao::CANCELADA,
            'motivo'   => 'Cancelada pelo sistema: a prospecção foi encerrada como Não aderente.',
        ], $this->db->setQuery(
            'SELECT situacao, motivo FROM ' . self::RESPOSTAS . ' WHERE delegacao_id = ' . $delegacao
        )->loadAssoc());
    }

    private function delegar(int $colaborador, string $justificativa = ''): int
    {
        return self::componente(DelegacaoComponent::class)->casos()->delegar()->executar(
            new PedidoDeDelegacao($this->id, '', $colaborador, $justificativa),
            self::admin()
        );
    }

    /**
     * @return  array<string, mixed>
     */
    private function posicao(int $colaborador): array
    {
        return (array) $this->db->setQuery(
            'SELECT * FROM #__prometheus_colaboradores_fila_posicao WHERE colaborador_id = ' . $colaborador
        )->loadAssoc();
    }
}
