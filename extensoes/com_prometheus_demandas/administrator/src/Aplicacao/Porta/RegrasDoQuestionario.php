<?php

namespace Prometheus\Component\Demandas\Administrator\Aplicacao\Porta;

/**
 * Os domínios e o parâmetro de que o questionário depende (RD-19, RF-REG-005).
 */
interface RegrasDoQuestionario
{
    /** O parâmetro questionario.minimo_apoio. */
    public function minimoApoio(): int;

    /**
     * @return  array<string, list<string>>  Dimensão => os códigos ativos do domínio dela, na ordem do domínio.
     */
    public function ordens(): array;

    /** Se o resultado é valor ativo do domínio da dimensão. */
    public function aceitaResultado(string $dimensao, string $resultado): bool;

    /** Se o papel é valor ativo do domínio papel_da_pergunta. */
    public function aceitaPapel(string $papel): bool;
}
