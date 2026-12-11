<?php

namespace Prometheus\Component\Demandas\Administrator\Aplicacao\Porta;

use Prometheus\Component\Demandas\Administrator\Dominio\Pergunta;
use Prometheus\Component\Demandas\Administrator\Dominio\Questionario;
use Prometheus\Component\Demandas\Administrator\Dominio\RespostasDadas;
use Prometheus\Component\Demandas\Administrator\Dominio\ResultadoDoQuestionario;

/**
 * As versões do questionário e as respostas gravadas.
 */
interface RepositorioDoQuestionario
{
    /** A versão publicada, a que está em uso; null se nenhuma foi publicada. */
    public function emUso(): ?Questionario;

    public function versao(int $id): ?Questionario;

    /** O id do rascunho que existe; 0 se não há. */
    public function idDoRascunho(): int;

    /**
     * Trava a linha da versão até o fim da transação.
     *
     * @return  string|null  A situação; null se a versão não existe.
     */
    public function travar(int $id): ?string;

    /**
     * Cria o rascunho com o número seguinte ao maior e as perguntas dadas.
     *
     * @return  int  O id.
     */
    public function criarRascunho(Questionario $base, int $usuarioId, \DateTimeImmutable $quando): int;

    /**
     * Troca as perguntas do rascunho pelas dadas.
     *
     * @param   list<Pergunta>  $perguntas
     */
    public function gravarPerguntas(int $id, array $perguntas, int $usuarioId, \DateTimeImmutable $quando): void;

    /**
     * Publica a versão e arquiva a que estava em uso.
     *
     * @return  int  O id da versão arquivada; 0 se não havia.
     */
    public function publicar(int $id, int $usuarioId, \DateTimeImmutable $quando): int;

    /**
     * Grava a resposta com o texto da versão (enunciado, opção, sigla e papel) e o resultado.
     *
     * @return  int  O id da resposta.
     */
    public function gravarResposta(
        int $prospeccaoId,
        RespostasDadas $respostas,
        ResultadoDoQuestionario $resultado,
        int $usuarioId
    ): int;
}
