<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Delegacao;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\PedidoDeDelegacao;
use Prometheus\Component\Delegacao\Administrator\Aplicacao\RegistrarFilaEsgotada;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada as R;

final class DelegarTest extends TestCase
{
    private const P = CenarioDaDelegacao::PROSPECCAO;

    private const COORDENACAO = CenarioDaDelegacao::COORDENACAO;

    private CenarioDaDelegacao $cenario;

    protected function setUp(): void
    {
        $this->cenario = new CenarioDaDelegacao();
    }

    #[Test]
    #[TestDox('RF-DEL-002: "Designar" o sugerido da fila não pede justificativa; a delegação fica pendente e avisa')]
    public function designaOSugerido(): void
    {
        $id = $this->cenario->delegar()->executar($this->pedido(31), self::COORDENACAO);

        $linha = $this->cenario->delegacoes->linhas[$id];
        self::assertSame([Delegacao::PENDENTE, 31, 31, null, self::COORDENACAO], [
            $linha['situacao'], $linha['colaborador_id'], $linha['sugerido_id'], $linha['justificativa'],
            $linha['delegado_por'],
        ]);
        self::assertSame([32, 33, 31], $this->cenario->vizinhos->filas['dados']);
        self::assertSame(['recebida:' . $id], $this->cenario->delegacoes->avisos);
        self::assertSame(AcaoAuditada::CRIACAO, $this->cenario->auditoria->unico()->acao);
    }

    #[Test]
    #[TestDox('RN-37: "Designar" fora da ordem da fila exige justificativa, e o desvio fica gravado')]
    public function designaForaDaOrdem(): void
    {
        $semJustificativa = fn () => $this->cenario->delegar()->executar($this->pedido(32), 1);
        Recusa::esperar($this, R::SEM_JUSTIFICATIVA, $semJustificativa);

        $id = $this->cenario->delegar()->executar($this->pedido(32, 'conhece a empresa'), self::COORDENACAO);

        $linha = $this->cenario->delegacoes->linhas[$id];
        self::assertSame(['conhece a empresa', true, false, false], [
            $linha['justificativa'], $linha['desvio_da_fila'], $linha['carga_cheia'], $linha['fila_esgotada'],
        ]);
    }

    #[Test]
    #[TestDox('RN-34: "Designar" quem está com a carga cheia exige justificativa e grava a carga e o limite')]
    public function designaComCargaCheia(): void
    {
        $this->cenario->vizinhos->conducao = [31 => 1, 32 => 2];
        $this->cenario->delegacoes->linhas[90] = ['id' => 90, 'prospeccao_id' => 8, 'colaborador_id' => 31,
            'situacao' => Delegacao::PENDENTE, 'origem' => Delegacao::DELEGADA];

        $id = $this->cenario->delegar()->executar($this->pedido(31, 'urgente'), self::COORDENACAO);

        $linha = $this->cenario->delegacoes->linhas[$id];
        self::assertSame([2, 2, true, true, null], [
            $linha['carga'], $linha['limite'], $linha['carga_cheia'], $linha['fila_esgotada'], $linha['sugerido_id'],
        ]);
    }

    #[Test]
    #[TestDox('RN-34: a carga que mudou no meio, sem justificativa, desfaz a delegação')]
    public function cargaMudou(): void
    {
        $this->cenario->vizinhos->conducao            = [31 => 1];
        $this->cenario->delegacoes->pendentesDeOutros = [31 => 1];

        Recusa::esperar($this, R::CARGA_MUDOU, fn () => $this->cenario->delegar()->executar($this->pedido(31), 1));
        self::assertSame([], $this->cenario->delegacoes->linhas);
        self::assertSame([31, 32, 33], $this->cenario->vizinhos->filas['dados']);
        self::assertSame([], $this->cenario->delegacoes->avisos);
    }

    #[Test]
    #[TestDox('RF-DEL-002: recusa quem está fora da fila ou inapto, sem área, sem limite e prospecção encerrada')]
    public function recusas(): void
    {
        $delegar = $this->cenario->delegar();

        Recusa::esperar($this, R::FORA_DA_FILA, fn () => $delegar->executar($this->pedido(33, 'x'), 1));
        Recusa::esperar($this, R::FORA_DA_FILA, fn () => $delegar->executar($this->pedido(30, 'x'), 1));
        Recusa::esperar($this, R::INEXISTENTE, fn () => $delegar->executar(new PedidoDeDelegacao(8, '', 31, ''), 1));
        $this->cenario->vizinhos->limite = null;
        Recusa::esperar($this, R::SEM_LIMITE, fn () => $delegar->executar($this->pedido(31), 1));
        $this->cenario->vizinhos->prospeccaoAberta(self::P, ['area' => '']);
        Recusa::esperar($this, R::SEM_AREA, fn () => $delegar->executar($this->pedido(31), 1));
        $this->cenario->vizinhos->prospeccaoAberta(self::P, ['encerrada' => true]);
        Recusa::esperar($this, R::ENCERRADA, fn () => $delegar->executar($this->pedido(31), 1));
    }

    #[Test]
    #[TestDox('RF-DEL-009: a delegação fecha a sugestão aberta; com outra pendente, recusa')]
    public function fechaSugestao(): void
    {
        $sugestao = $this->cenario->delegacoes->inserir(['prospeccao_id' => self::P, 'area' => 'dados',
            'situacao' => Delegacao::SUGERIDA, 'origem' => Delegacao::REDIRECIONADA]);

        $this->cenario->delegar()->executar(new PedidoDeDelegacao(self::P, 'dados', 31, ''), self::COORDENACAO);

        self::assertSame(Delegacao::CANCELADA, $this->cenario->delegacoes->linhas[$sugestao]['situacao']);
        Recusa::esperar($this, R::PENDENTE_EXISTENTE, fn () => $this->cenario->delegar()
            ->executar($this->pedido(32, 'x'), self::COORDENACAO));
    }

    #[Test]
    #[TestDox('RN-38: com a fila esgotada, a gestão registra a decisão e a justificativa, sem designar ninguém')]
    public function filaEsgotada(): void
    {
        $registrar = new RegistrarFilaEsgotada($this->cenario->portas, $this->cenario->filas());

        $naoEsgotada = fn () => $registrar->executar($this->pedido(0, 'x'), 'postergar', 1);
        Recusa::esperar($this, R::FILA_NAO_ESGOTADA, $naoEsgotada);
        $this->cenario->vizinhos->conducao = [31 => 2, 32 => 5];
        Recusa::esperar($this, R::DECISAO_INVALIDA, fn () => $registrar->executar($this->pedido(0, 'x'), 'sumir', 1));
        Recusa::esperar($this, R::SEM_JUSTIFICATIVA, fn () => $registrar->executar($this->pedido(0), 'postergar', 1));

        $id = $registrar->executar($this->pedido(0, 'sem gente'), 'postergar', self::COORDENACAO);

        $linha = $this->cenario->delegacoes->linhas[$id];
        self::assertSame(
            [Delegacao::EXCECAO, 0, 'postergar'],
            [$linha['situacao'], $linha['colaborador_id'], $linha['decisao']]
        );
        self::assertSame(30, $this->cenario->vizinhos->prospeccoes[self::P]['liderId']);
        $this->cenario->vizinhos->prospeccaoAberta(self::P, ['area' => '']);
        Recusa::esperar($this, R::SEM_AREA, fn () => $registrar->executar($this->pedido(0, 'x'), 'postergar', 1));
    }

    private function pedido(int $colaborador, string $justificativa = ''): PedidoDeDelegacao
    {
        return new PedidoDeDelegacao(self::P, '', $colaborador, $justificativa);
    }
}
