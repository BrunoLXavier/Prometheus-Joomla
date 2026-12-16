<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Demandas\Administrator\Aplicacao\Porta\RegrasDoQuestionario;
use Prometheus\Component\Demandas\Administrator\Aplicacao\Porta\RepositorioDoQuestionario;
use Prometheus\Component\Demandas\Administrator\Dominio\Questionario;
use Prometheus\Component\Demandas\Administrator\Dominio\RespostasDadas;
use Prometheus\Component\Demandas\Administrator\Dominio\ResultadoDoQuestionario;

/**
 * Dublê das versões do questionário, das respostas gravadas e dos domínios e do parâmetro de que ele depende
 * (RF-DEM-008, RF-DEM-009). Desfaz-se com a transação em memória.
 */
final class QuestionarioEmMemoria implements RepositorioDoQuestionario, RegrasDoQuestionario, ParticipaDaTransacao
{
    /** @var array<int, Questionario> */
    public array $versoes = [];

    /** @var list<array{prospeccao: int, respostas: RespostasDadas, resultado: ResultadoDoQuestionario}> */
    public array $respostas = [];

    /** @var array<string, list<string>> Dimensão => códigos ativos, na ordem do domínio. */
    public array $ordensDosDominios = [
        'aderencia' => ['alta', 'media', 'baixa'],
        'area'      => ['manufatura', 'simulacao', 'dados'],
        'natureza'  => ['pdi', 'servico'],
    ];

    /** @var list<string> */
    public array $papeis = ['maturidade_tecnologica', 'porte'];

    public int $minimo = 3;

    public function emUso(): ?Questionario
    {
        foreach ($this->versoes as $versao) {
            if ($versao->situacao === Questionario::PUBLICADA) {
                return $versao;
            }
        }

        return null;
    }

    public function versao(int $id): ?Questionario
    {
        return $this->versoes[$id] ?? null;
    }

    public function idDoRascunho(): int
    {
        foreach ($this->versoes as $versao) {
            if ($versao->rascunho()) {
                return $versao->id;
            }
        }

        return 0;
    }

    public function travar(int $id): ?string
    {
        return $this->versoes[$id]->situacao ?? null;
    }

    public function criarRascunho(Questionario $base, int $usuarioId, \DateTimeImmutable $quando): int
    {
        $id                 = \count($this->versoes) + 1;
        $numero             = max([0, ...array_map(fn (Questionario $q) => $q->numero, $this->versoes)]) + 1;
        $this->versoes[$id] = new Questionario($id, $numero, Questionario::RASCUNHO, $base->perguntas);

        return $id;
    }

    public function gravarPerguntas(int $id, array $perguntas, int $usuarioId, \DateTimeImmutable $quando): void
    {
        $this->versoes[$id] = $this->versoes[$id]->comPerguntas($perguntas);
    }

    public function publicar(int $id, int $usuarioId, \DateTimeImmutable $quando): int
    {
        $arquivada = $this->emUso();

        if ($arquivada !== null) {
            $this->versoes[$arquivada->id] = $this->com($arquivada, Questionario::ARQUIVADA);
        }

        $this->versoes[$id] = $this->com($this->versoes[$id], Questionario::PUBLICADA);

        return $arquivada->id ?? 0;
    }

    public function gravarResposta(
        int $prospeccaoId,
        RespostasDadas $respostas,
        ResultadoDoQuestionario $resultado,
        int $usuarioId
    ): int {
        $this->respostas[] = ['prospeccao' => $prospeccaoId, 'respostas' => $respostas, 'resultado' => $resultado];

        return \count($this->respostas);
    }

    public function minimoApoio(): int
    {
        return $this->minimo;
    }

    public function ordens(): array
    {
        return $this->ordensDosDominios;
    }

    public function aceitaResultado(string $dimensao, string $resultado): bool
    {
        return \in_array($resultado, $this->ordensDosDominios[$dimensao] ?? [], true);
    }

    public function aceitaPapel(string $papel): bool
    {
        return \in_array($papel, $this->papeis, true);
    }

    public function estado(): array
    {
        return ['versoes' => $this->versoes, 'respostas' => $this->respostas];
    }

    public function restaurar(array $estado): void
    {
        $this->versoes   = $estado['versoes'];
        $this->respostas = $estado['respostas'];
    }

    private function com(Questionario $q, string $situacao): Questionario
    {
        return new Questionario($q->id, $q->numero, $situacao, $q->perguntas);
    }
}
