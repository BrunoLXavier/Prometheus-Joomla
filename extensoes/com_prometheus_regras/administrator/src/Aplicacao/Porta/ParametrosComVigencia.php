<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao\Porta;

use Prometheus\Biblioteca\Inativacao\RegistroInexistente;
use Prometheus\Biblioteca\Parametro\RepositorioDeParametros;
use Prometheus\Component\Regras\Administrator\Dominio\TipoDoParametro;

/**
 * Os parâmetros com vigência (RD-07) como os casos de uso do componente os leem e gravam: a porta da biblioteca, mais
 * o que a tela pede pelo id e o cancelamento, que guarda a vigência cancelada com o motivo (nada se apaga).
 */
interface ParametrosComVigencia extends RepositorioDeParametros
{
    /**
     * @throws  RegistroInexistente
     */
    public function codigoDe(int $parametroId): string;

    public function tipoDe(string $codigo): TipoDoParametro;

    /**
     * @return  string|null  A moeda do parâmetro em dinheiro; null se não tem.
     */
    public function moedaDe(string $codigo): ?string;

    /**
     * @return  bool  Se o parâmetro vale por ano civil e se renova sozinho (RN-11).
     */
    public function renovacaoAnual(string $codigo): bool;

    /**
     * @param   int  $vigenciaId   Vigência que vale (não cancelada).
     * @param   int  $parametroId  Parâmetro dela.
     *
     * @return  \DateTimeImmutable  O início dela, em UTC.
     *
     * @throws  RegistroInexistente  A vigência não existe, já foi cancelada ou é de outro parâmetro.
     */
    public function inicioDaVigencia(int $vigenciaId, int $parametroId): \DateTimeImmutable;

    /**
     * Marca a vigência como cancelada, com o motivo; gravar() já não a vê.
     */
    public function cancelar(int $vigenciaId, string $motivo): void;
}
