<?php

namespace Prometheus\Plugin\System\Ficha\Extension;

use Prometheus\Biblioteca\Evento\CargaDoColaboradorEvent;
use Prometheus\Biblioteca\Evento\DependenciasDoRegistroEvent;
use Prometheus\Biblioteca\Evento\DinheiroEmOutraMoedaEvent;
use Prometheus\Biblioteca\Evento\LeituraDoRegistroEvent;
use Prometheus\Biblioteca\Evento\OuveCargaDoColaborador;
use Prometheus\Biblioteca\Evento\OuveDependenciasDoRegistro;
use Prometheus\Biblioteca\Evento\OuveDinheiroEmOutraMoeda;
use Prometheus\Biblioteca\Evento\OuveLeituraDoRegistro;
use Prometheus\Biblioteca\Evento\OuveProspeccoesAceitasDaRaiz;
use Prometheus\Biblioteca\Evento\OuveRegistroMudou;
use Prometheus\Biblioteca\Evento\OuveUsoDoValor;
use Prometheus\Biblioteca\Evento\ProspeccoesAceitasDaRaizEvent;
use Prometheus\Biblioteca\Evento\RegistroMudouEvent;
use Prometheus\Biblioteca\Evento\UsoDoValorEvent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As perguntas que a ponte (Ficha::repassarPergunta()) repassa aos componentes.
 */
final class PerguntasDaPonte
{
    /** Evento de pergunta => a interface de quem responde e o método dela. */
    public const MAPA = [
        UsoDoValorEvent::NOME               => [OuveUsoDoValor::class, 'usoDoValor'],
        DinheiroEmOutraMoedaEvent::NOME     => [OuveDinheiroEmOutraMoeda::class, 'dinheiroEmOutraMoeda'],
        DependenciasDoRegistroEvent::NOME   => [OuveDependenciasDoRegistro::class, 'dependenciasDoRegistro'],
        ProspeccoesAceitasDaRaizEvent::NOME => [OuveProspeccoesAceitasDaRaiz::class, 'prospeccoesAceitasDaRaiz'],
        CargaDoColaboradorEvent::NOME       => [OuveCargaDoColaborador::class, 'cargaDoColaborador'],
        RegistroMudouEvent::NOME            => [OuveRegistroMudou::class, 'registroMudou'],
        LeituraDoRegistroEvent::NOME        => [OuveLeituraDoRegistro::class, 'leituraDoRegistro'],
    ];
}
