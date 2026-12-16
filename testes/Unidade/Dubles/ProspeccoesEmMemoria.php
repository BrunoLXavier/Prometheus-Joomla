<?php

declare(strict_types=1);

namespace Prometheus\Testes\Unidade\Dubles;

use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\NovaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\RepositorioDeProspeccoes;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\AvaliacaoDaTemperatura;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\FotoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Qualificacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RegistroDaApresentacao;

/**
 * Dublê das prospecções gravadas (RF-PRO-001): o status, a foto que os requisitos leem, a apresentação, as respostas
 * da temperatura e o que se gravou nelas. Desfaz-se com a transação em memória.
 */
final class ProspeccoesEmMemoria implements RepositorioDeProspeccoes, ParticipaDaTransacao
{
    /** @var array<int, string> */
    public array $status = [];

    /** @var array<int, NovaProspeccao> */
    public array $criadas = [];

    /** @var array<string, int> Escopo#ano => último sequencial. */
    public array $sequenciais = [];

    /** @var array<int, FotoDaProspeccao> */
    public array $fotos = [];

    /** @var array<int, array<string, mixed>> Prospecção => qualificação como estava. */
    public array $qualificacoes = [];

    /** @var array<int, int> */
    public array $lideres = [];

    /** @var array<int, RegistroDaApresentacao> */
    public array $apresentacoes = [];

    /** @var array<int, string|null> */
    public array $percepcoesEm = [];

    /** @var array<int, array{respostas: array<string, string|null>, abertura: string, avaliada: bool}> */
    public array $temperaturas = [];

    /** @var array<int, array{temperatura: string|null, temperatura_pontos: string|null, momento: ?string,
     *       quando: ?\DateTimeImmutable}> */
    public array $avaliacoes = [];

    public function proximoSequencial(string $escopo, int $ano): int
    {
        $chave = $escopo . '#' . $ano;

        return $this->sequenciais[$chave] = ($this->sequenciais[$chave] ?? 0) + 1;
    }

    public function criar(NovaProspeccao $nova): int
    {
        $id                 = 100 + \count($this->criadas) + 1;
        $this->criadas[$id] = $nova;
        $this->status[$id]  = 'triagem';

        return $id;
    }

    public function travar(int $id): ?string
    {
        return $this->status[$id] ?? null;
    }

    public function foto(int $id): ?FotoDaProspeccao
    {
        return $this->fotos[$id] ?? null;
    }

    public function gravarQualificacao(int $id, Qualificacao $qualificacao): array
    {
        $antes                    = $this->qualificacoes[$id] ?? [];
        $this->qualificacoes[$id] = [
            'resultado_aderencia' => $qualificacao->resultado,
            'trl_inicial'         => $antes['trl_inicial'] ?? $qualificacao->trlInicial(),
        ];

        return $antes;
    }

    public function trocarLider(int $id, int $colaboradorId): int
    {
        $anterior           = $this->lideres[$id] ?? 0;
        $this->lideres[$id] = $colaboradorId;

        return $anterior;
    }

    public function apresentacao(int $id): ?RegistroDaApresentacao
    {
        return $this->apresentacoes[$id] ?? null;
    }

    public function marcarPercepcoes(int $id, \DateTimeImmutable $quando): ?string
    {
        $anterior                = $this->percepcoesEm[$id] ?? null;
        $this->percepcoesEm[$id] = $quando->format('Y-m-d H:i:s');

        return $anterior;
    }

    public function respostasDaTemperatura(int $id): ?array
    {
        return $this->temperaturas[$id] ?? null;
    }

    public function gravarTemperatura(
        int $id,
        ?AvaliacaoDaTemperatura $avaliacao,
        ?string $momento,
        ?\DateTimeImmutable $quando
    ): array {
        $antes                 = $this->avaliacoes[$id] ?? ['temperatura' => null, 'temperatura_pontos' => null,
            'momento' => null, 'quando' => null];
        $this->avaliacoes[$id] = [
            'temperatura'        => $avaliacao?->temperatura(),
            'temperatura_pontos' => $avaliacao?->pontos,
            'momento'            => $momento ?? $antes['momento'],
            'quando'             => $quando ?? $antes['quando'],
        ];

        return ['temperatura' => $antes['temperatura'], 'temperatura_pontos' => $antes['temperatura_pontos']];
    }

    public function estado(): array
    {
        return get_object_vars($this);
    }

    public function restaurar(array $estado): void
    {
        foreach ($estado as $campo => $valor) {
            $this->$campo = $valor;
        }
    }
}
