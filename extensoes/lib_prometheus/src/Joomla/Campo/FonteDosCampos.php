<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

use Prometheus\Biblioteca\Dominio\RepositorioDeDominios;
use Prometheus\Biblioteca\Valor\Moeda;

/**
 * O que os campos DominioField e DinheiroField leem: domínios, moedas e a moeda base. A classe Extension do
 * com_prometheus_configuracao a implementa (tarefa 1.5); a biblioteca a alcança pelo bootComponent(), sem ler tabela.
 */
interface FonteDosCampos extends RepositorioDeDominios
{
    /**
     * @param   string  $dominio  Código do domínio.
     * @param   string  $codigo   Código do valor, ativo ou inativo.
     * @param   string  $idioma   Tag do idioma (o e-mail sai no de quem recebe); vazio, o de quem vê.
     *
     * @return  string  Rótulo no idioma pedido.
     */
    public function rotulo(string $dominio, string $codigo, string $idioma = ''): string;

    /**
     * @param   string  $dominio  Código do domínio.
     * @param   string  $idioma   Tag do idioma; vazio, o de quem vê.
     *
     * @return  list<string>  Os códigos de todos os valores do domínio, ativos e inativos (um registro antigo pode
     *                        guardar um já inativo), na ordem alfabética do rótulo no idioma pedido (com a queda para
     *                        o pt-BR). Para as listas ordenarem a coluna de domínio pelo texto exibido.
     */
    public function ordemDosRotulos(string $dominio, string $idioma = ''): array;

    /**
     * @return  list<Moeda>  As moedas ativas, na ordem do cadastro.
     */
    public function moedasAtivas(): array;

    /**
     * @param   string  $codigo  Código ISO 4217, de moeda ativa ou inativa.
     *
     * @throws  \DomainException  Moeda fora do cadastro.
     */
    public function moeda(string $codigo): Moeda;

    /**
     * Moeda base de hoje (parâmetro moeda_base, RD-15).
     */
    public function moedaBase(): Moeda;
}
