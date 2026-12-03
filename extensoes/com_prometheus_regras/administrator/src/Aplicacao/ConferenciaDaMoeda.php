<?php

namespace Prometheus\Component\Regras\Administrator\Aplicacao;

use Prometheus\Biblioteca\Parametro\Vigencia;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\CadastroDeMoedas;
use Prometheus\Component\Regras\Administrator\Aplicacao\Porta\ParametrosComVigencia;
use Prometheus\Component\Regras\Administrator\Dominio\MoedaDoParametro;
use Prometheus\Component\Regras\Administrator\Dominio\TipoDoParametro;
use Prometheus\Component\Regras\Administrator\Dominio\TrocaDaMoedaBase;

/**
 * A moeda na vigência nova (RD-15): moeda_base só com moeda ativa do cadastro, e a troca dela pela trava; parâmetro
 * em dinheiro só com a moeda dele, nas casas que ela tem no cadastro.
 */
final class ConferenciaDaMoeda
{
    public function __construct(
        private readonly ParametrosComVigencia $parametros,
        private readonly CadastroDeMoedas $moedas
    ) {
    }

    /**
     * @param   string  $valor  Já normalizado pelo tipo do parâmetro.
     *
     * @return  string  O valor como se grava (o código da moeda em maiúsculas).
     *
     * @throws  \DomainException  MoedaRecusada, CadastroIndisponivel.
     */
    public function valor(string $codigo, string $valor): string
    {
        if ($codigo === TrocaDaMoedaBase::PARAMETRO) {
            $moeda = MoedaDoParametro::codigo($valor);
            MoedaDoParametro::exigirCasas('0', $this->moedas->casasDaAtiva($moeda));

            return $moeda;
        }

        if ($this->parametros->tipoDe($codigo) === TipoDoParametro::Dinheiro) {
            $moeda = MoedaDoParametro::exigirMoeda($this->parametros->moedaDe($codigo));
            MoedaDoParametro::exigirCasas($valor, $this->moedas->casas($moeda));
        }

        return $valor;
    }

    /**
     * A trava da troca da moeda base, quando a vigência nova muda a moeda de agora.
     *
     * @throws  \DomainException  TrocaDaMoedaBaseRecusada, CadastroIndisponivel.
     */
    public function troca(string $codigo, ?string $vigente, Vigencia $nova, \DateTimeImmutable $agora): void
    {
        if (!TrocaDaMoedaBase::eTroca($codigo, $vigente === null ? null : strtoupper($vigente), $nova->valor)) {
            return;
        }

        TrocaDaMoedaBase::exigirInicioHoje($nova->inicio, $agora);
        TrocaDaMoedaBase::exigirSemValores($this->moedas->haValoresForaDaBase((string) $vigente));
    }
}
