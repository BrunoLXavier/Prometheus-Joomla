<?php

namespace Prometheus\Component\Empresas\Administrator\Aplicacao\Porta;

/**
 * Porta das empresas gravadas, para as regras do CNPJ, da matriz e dos contratos; o adaptador lê o banco.
 */
interface CadastroDeEmpresas
{
    /**
     * @param   string  $cnpj  14 posições.
     *
     * @return  int|null  A empresa com esse CNPJ, ativa ou inativa; null se não há.
     */
    public function idDoCnpj(string $cnpj): ?int;

    /**
     * @param   string  $raiz  8 posições.
     *
     * @return  int|null  A matriz (ordem 0001) da raiz, ativa ou inativa; null se não há.
     */
    public function matrizDaRaiz(string $raiz): ?int;

    /**
     * @return  bool|null  Se a empresa está ativa; null se ela não existe.
     */
    public function ativa(int $id): ?bool;

    /**
     * @return  array{raiz: string, ordem: string, razaoSocial: string}|null  null se a empresa não existe.
     */
    public function identificacao(int $id): ?array;
}
