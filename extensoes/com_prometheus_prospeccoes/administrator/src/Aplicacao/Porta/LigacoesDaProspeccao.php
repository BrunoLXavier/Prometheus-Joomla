<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta;

/**
 * As pessoas (C02, C09) e as empresas vinculadas (C10) da prospecção, em tabelas próprias, e o que se lê para
 * conferi-las. Os métodos que escrevem rodam dentro da transação de quem chama.
 */
interface LigacoesDaProspeccao
{
    /**
     * @return  array{empresa: int, lider: int, agente: int}  A empresa principal, o Líder e o Agente de negócios.
     */
    public function cabeca(int $id): array;

    /**
     * @return  list<array{colaborador: int, contato: int, grupo: string, pontoFocal: bool}>
     */
    public function pessoas(int $id): array;

    /**
     * @param   list<array{colaborador: int, contato: int, grupo: string, pontoFocal: bool}>  $pessoas
     */
    public function gravarPessoas(int $id, array $pessoas): void;

    /**
     * @return  list<array{empresa: int, papel: string}>
     */
    public function empresas(int $id): array;

    /**
     * @param   list<array{empresa: int, papel: string}>  $empresas
     */
    public function gravarEmpresas(int $id, array $empresas): void;

    /**
     * @return  list<int>  As empresas parceiras de PD&I ativas da Proposta (C21).
     */
    public function parceiros(int $id): array;

    /**
     * @param   list<int>  $contatos
     *
     * @return  array<int, list<int>>  Contato => as empresas a que se liga.
     */
    public function empresasDosContatos(array $contatos): array;
}
