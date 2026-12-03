<?php

namespace Prometheus\Component\Termos\Administrator\Aplicacao\Porta;

use Prometheus\Component\Termos\Administrator\Dominio\Sinonimos;
use Prometheus\Component\Termos\Administrator\Dominio\TermoDoDicionario;

/**
 * O cadastro dos termos do dicionário, como os casos de uso o leem e gravam (RF-I18N-006).
 */
interface Dicionario
{
    /**
     * @return  array<int, TermoDoDicionario>  Id => termo, só os ativos (o dicionário em vigor), na ordem do cadastro.
     */
    public function ativos(): array;

    /**
     * @return  array<string, TermoDoDicionario>  Código => termo, de qualquer situação.
     */
    public function porCodigo(): array;

    public function idDe(string $codigo): ?int;

    public function sinonimosDe(int $id): Sinonimos;

    public function trocarSinonimos(int $id, Sinonimos $sinonimos): void;

    /**
     * Cria o termo que veio do dicionario.json (origem "arquivo"), com os sinônimos.
     *
     * @return  int  O id criado.
     */
    public function criarDoArquivo(TermoDoDicionario $termo): int;

    /**
     * @return  array<string, true>  Os códigos que a semente já criou ou achou no cadastro alguma vez.
     */
    public function semeados(): array;

    /**
     * @param   list<string>  $codigos  Códigos que a semente não deve tratar de novo.
     */
    public function marcarSemeados(array $codigos): void;

    /**
     * Abre o termo para edição de quem escreve (check-out), se ninguém o tem aberto.
     *
     * @return  bool  Se pegou agora; false se já estava aberto (por quem escreve ou por outra pessoa).
     */
    public function pegar(int $id, int $usuarioId): bool;

    /**
     * Fecha o termo, se ainda está aberto por quem escreve.
     */
    public function devolver(int $id, int $usuarioId): void;
}
