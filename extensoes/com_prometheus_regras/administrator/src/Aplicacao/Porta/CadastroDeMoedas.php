<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao\Porta;

use Prometheus\Component\Regras\Administrator\Aplicacao\CadastroIndisponivel;

/**
 * O cadastro de moedas e os valores gravados nelas, como a trava da RD-15 e os parâmetros em dinheiro os consultam.
 * Sem resposta, lança CadastroIndisponivel: a regra não se abre por falha.
 */
interface CadastroDeMoedas
{
    /**
     * @return  int|null  Casas decimais da moeda ativa; null se ela não está no cadastro ou está inativa.
     *
     * @throws  CadastroIndisponivel
     */
    public function casasDaAtiva(string $codigo): ?int;

    /**
     * @return  int|null  Casas decimais da moeda, ativa ou inativa; null se ela não está no cadastro.
     *
     * @throws  CadastroIndisponivel
     */
    public function casas(string $codigo): ?int;

    /**
     * @param   string  $moedaBase  Código ISO 4217 da moeda base vigente.
     *
     * @return  bool  Se há valor em dinheiro gravado em moeda diferente dela ou alguma cotação salva.
     *
     * @throws  CadastroIndisponivel
     */
    public function haValoresForaDaBase(string $moedaBase): bool;
}
