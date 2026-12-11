<?php

namespace Prometheus\Component\Demandas\Administrator\Aplicacao;

use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;

/**
 * O que registra uma demanda (RF-PRO-001, RF-DEM-001): a empresa, a porta de entrada, a prospecção anterior (só na
 * porta 4), a data do contato realizado (não futura), a descrição, as pessoas da prospecção e, se o questionário foi
 * respondido no registro, as respostas (gravadas com a prospecção, ou nenhuma das duas).
 */
final class NovaDemanda
{
    public ?\DateTimeImmutable $dataDoContato = null;

    public string $descricao = '';

    /** @var list<array<string, mixed>>  As linhas das pessoas (colaborador_id ou contato_id, ponto_focal). */
    public array $pessoas = [];

    /** A versão em que o questionário foi respondido; 0 se não foi. */
    public int $versao = 0;

    /** @var array<int, int>  Posição da pergunta => posição da opção. */
    public array $escolhas = [];

    /**
     * @throws  DemandaRecusada  Sem empresa.
     */
    public function __construct(
        public readonly int $empresaId,
        public readonly string $porta,
        public readonly int $anteriorId = 0
    ) {
        if ($empresaId <= 0) {
            throw new DemandaRecusada(DemandaRecusada::SEM_EMPRESA);
        }
    }
}
