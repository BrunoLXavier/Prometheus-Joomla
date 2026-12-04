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
}
