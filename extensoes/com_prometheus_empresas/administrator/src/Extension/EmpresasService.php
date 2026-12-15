<?php

namespace Prometheus\Component\Empresas\Administrator\Extension;

/**
 * Serviço público do com_prometheus_empresas para os Contatos e para a entrega 3, que o alcançam por
 * bootComponent('com_prometheus_empresas') (ADR 0005), sem ler as tabelas. A classe Extension do componente o
 * implementa.
 */
interface EmpresasService
{
    /**
     * @return  array{id: int, cnpj: string, raiz: string, matriz: bool, razaoSocial: string, nomeFantasia: string,
     *                sigla: string, uf: string, porte: string, situacao: string}|null  A empresa (CNPJ em 14
     *                posições, UF e porte pelo código do domínio); null se não existe.
     */
    public function empresa(int $id): ?array;

    /**
     * As empresas de uma vez (uma consulta), para as listas que as mostram.
     *
     * @param   list<int>  $ids  Empresas.
     *
     * @return  array<int, array{id: int, cnpj: string, raiz: string, matriz: bool, razaoSocial: string,
     *          nomeFantasia: string, sigla: string, uf: string, porte: string, situacao: string}>  Id => empresa; as
     *          que não existem não entram.
     */
    public function empresas(array $ids): array;

    /**
     * Se a empresa existe e está ativa.
     */
    public function ativa(int $id): bool;

    /**
     * Busca nas empresas ativas por razão social, nome fantasia, CNPJ (com ou sem máscara) ou sigla.
     *
     * @param   string  $texto   O que se digitou.
     * @param   int     $limite  Quantas no máximo.
     *
     * @return  list<array{id: int, rotulo: string}>  Rótulo: razão social, sigla e o CNPJ com máscara.
     */
    public function buscar(string $texto, int $limite = 20): array;

    /**
     * @param   string  $raiz  As 8 primeiras posições do CNPJ.
     *
     * @return  string|null  A sigla da raiz (RF-ORG-006); null se a raiz não tem.
     */
    public function sigla(string $raiz): ?string;

    /**
     * @param   string  $raiz  As 8 primeiras posições do CNPJ.
     *
     * @return  list<int>  As empresas da raiz, ativas e inativas (RF-DEM-007).
     */
    public function daRaiz(string $raiz): array;

    /**
     * Empresa nova (RN-25), para o bloco da empresa no registro da demanda.
     *
     * @param   string  $raiz  As 8 primeiras posições do CNPJ.
     *
     * @return  array{nova: bool, contrato: string|null, anos: int}|null  O contrato que a faz não ser nova (AAAA-MM-DD;
     *          null se não há); null só quando o período da empresa nova não tem valor vigente nos parâmetros (as
     *          outras recusas do cálculo saem como exceção, com a mensagem delas).
     *
     * @throws  \DomainException  Outra recusa do cálculo.
     */
    public function empresaNova(string $raiz): ?array;

    /**
     * Para a lista dos Contatos ordenar a coluna Empresas pela razão social, sem ler a tabela das Empresas.
     *
     * @param   list<int>  $ids  Empresas, ativas ou inativas.
     *
     * @return  list<int>  As mesmas empresas, em ordem alfabética da razão social (a da matriz, se empata).
     */
    public function ordemPelaRazaoSocial(array $ids): array;
}
