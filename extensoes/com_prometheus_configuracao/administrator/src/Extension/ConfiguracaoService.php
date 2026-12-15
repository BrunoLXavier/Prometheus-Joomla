<?php

namespace Prometheus\Component\Configuracao\Administrator\Extension;

use Prometheus\Biblioteca\Joomla\Campo\FonteDosCampos;
use Prometheus\Biblioteca\Traducao\TextoNosIdiomas;
use Prometheus\Biblioteca\Valor\Cotacao;
use Prometheus\Biblioteca\Valor\Moeda;

/**
 * Serviço público do com_prometheus_configuracao para os outros componentes, que o alcançam por
 * bootComponent('com_prometheus_configuracao') (ADR 0005): valores dos domínios, rótulos, moedas, a moeda base e a
 * cotação salva de uma data (RD-15 a RD-17, RD-19), os textos gravados nos três idiomas (RF-I18N-004) e os grupos
 * dos perfis de que o código depende (RF-ADM-006). A classe Extension do componente o implementa.
 */
interface ConfiguracaoService extends FonteDosCampos
{
    /**
     * @param   Moeda               $moeda  Moeda cotada, fora da base.
     * @param   \DateTimeImmutable  $data   Dia da cotação.
     *
     * @return  Cotacao|null  A cotação ativa salva para a moeda naquele dia, na moeda base (RD-17); null se não há.
     *
     * @throws  \DomainException  Moeda base indefinida.
     */
    public function cotacao(Moeda $moeda, \DateTimeImmutable $data): ?Cotacao;

    /**
     * @return  bool  Se há alguma cotação gravada, de qualquer moeda e situação: com ela, a moeda base não se troca
     *                (trava da RD-15).
     */
    public function haCotacaoSalva(): bool;

    /**
     * @return  list<TextoNosIdiomas>  O rótulo de cada valor ativo de domínio ativo e o nome de cada moeda ativa, nos
     *                                 três idiomas, com a ficha onde se traduzem (Traduções pendentes do
     *                                 com_prometheus_termos).
     */
    public function textosNosIdiomas(): array;

    /**
     * @return  array{administrador: int, coordenacao: int, empresa: int}  O grupo de cada perfil de que o código
     *          depende, como escolhido nas Opções (RF-ADM-006); 0 no perfil sem grupo escolhido.
     */
    public function gruposDosPerfis(): array;

    /**
     * Busca nos valores ativos de um domínio, para a seleção com busca no servidor (por exemplo, a CNAE da empresa).
     *
     * @param   string  $dominio  Código do domínio.
     * @param   string  $texto    Começo do código, com ou sem máscara, ou parte do rótulo.
     * @param   int     $limite   Quantos no máximo.
     *
     * @return  array<string, string>  Código => rótulo no idioma de quem vê.
     */
    public function buscarValores(string $dominio, string $texto, int $limite): array;

    /**
     * Semente de um domínio de outro componente (RD-19; cada componente semeia os seus): cria o domínio se o código
     * não existe; o que existe fica como está. Quem semeia anota o que já semeou e não pede de novo.
     *
     * @param   ItemDaSemente  $dominio  Código e nome nos três idiomas.
     * @param   string         $usadoEm  Onde o domínio é usado, para a ficha dele.
     *
     * @throws  \RuntimeException  Domínio que não gravou.
     */
    public function semearDominio(ItemDaSemente $dominio, string $usadoEm): void;

    /**
     * Semente dos valores de um domínio de outro componente: cria os que faltam pelo código.
     *
     * @param   string               $dominio  Código do domínio, já semeado.
     * @param   list<ItemDaSemente>  $valores  Código, rótulo nos três idiomas, ordem e proteção de cada valor.
     *
     * @throws  \RuntimeException  Domínio que não existe ou valor que não gravou.
     */
    public function semearValores(string $dominio, array $valores): void;

    /**
     * Marca protegido (RD-19) um valor que já existe, quando o código passa a depender dele depois da semente: a marca
     * de semeado impede regravar o valor pela semente. Idempotente; não muda o rótulo nem a situação. O valor que não
     * existe (excluído pelo Administrador) fica como está.
     *
     * @throws  \RuntimeException  Domínio que não existe ou valor que não gravou.
     */
    public function protegerValor(string $dominio, string $codigo): void;

    /**
     * Um valor novo num domínio, criado fora do cadastro por quem grava outro registro (a tag nova da prospecção,
     * RD-19), com a mesma auditoria da criação pelo cadastro. Quem chama confere a permissão e o bloqueio e o chama
     * dentro da transação da própria gravação, para o valor sumir se ela for recusada. O código que já existe fica
     * como está.
     *
     * @param   string         $dominio  Código do domínio, que já existe.
     * @param   ItemDaSemente  $valor    Código e rótulo nos três idiomas.
     *
     * @throws  \RuntimeException  Domínio que não existe ou valor que não gravou.
     */
    public function criarValor(string $dominio, ItemDaSemente $valor): void;
}
