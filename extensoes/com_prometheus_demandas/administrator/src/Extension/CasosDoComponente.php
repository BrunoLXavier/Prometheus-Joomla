<?php

namespace Prometheus\Component\Demandas\Administrator\Extension;

use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Joomla\Adaptador\AuditoriaJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\BloqueioJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\TransacaoJoomla;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Demandas\Administrator\Aplicacao\Contextos;
use Prometheus\Component\Demandas\Administrator\Aplicacao\CriarRascunho;
use Prometheus\Component\Demandas\Administrator\Aplicacao\GravarRascunho;
use Prometheus\Component\Demandas\Administrator\Aplicacao\PortasDaDemanda;
use Prometheus\Component\Demandas\Administrator\Aplicacao\PublicarVersao;
use Prometheus\Component\Demandas\Administrator\Aplicacao\RegistrarDemanda;
use Prometheus\Component\Demandas\Administrator\Aplicacao\ResponderQuestionario;
use Prometheus\Component\Demandas\Administrator\Aplicacao\TrilhaDaDemanda;
use Prometheus\Component\Demandas\Administrator\Aplicacao\VizinhosDaDemanda;
use Prometheus\Component\Demandas\Administrator\Infraestrutura\ColaboradoresJoomla;
use Prometheus\Component\Demandas\Administrator\Infraestrutura\ProspeccoesJoomla;
use Prometheus\Component\Demandas\Administrator\Infraestrutura\RegrasDoQuestionarioJoomla;
use Prometheus\Component\Demandas\Administrator\Infraestrutura\RepositorioDeDemandasJoomla;
use Prometheus\Component\Demandas\Administrator\Infraestrutura\RepositorioDoQuestionarioJoomla;
use Prometheus\Component\Demandas\Administrator\Infraestrutura\Tabelas;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Monta os casos de uso das demandas com os adaptadores do Joomla (o único lugar que liga porta e adaptador).
 */
final class CasosDoComponente
{
    public function __construct(private readonly DatabaseInterface $db, private readonly Relogio $relogio)
    {
    }

    public function registrarDemanda(): RegistrarDemanda
    {
        return new RegistrarDemanda($this->portas(), $this->responderQuestionario());
    }

    public function responderQuestionario(): ResponderQuestionario
    {
        return new ResponderQuestionario($this->portas());
    }

    public function criarRascunho(): CriarRascunho
    {
        return new CriarRascunho($this->portas());
    }

    public function gravarRascunho(): GravarRascunho
    {
        return new GravarRascunho($this->portas());
    }

    public function publicarVersao(): PublicarVersao
    {
        return new PublicarVersao($this->portas());
    }

    public function questionario(): RepositorioDoQuestionarioJoomla
    {
        return new RepositorioDoQuestionarioJoomla($this->db);
    }

    private function portas(): PortasDaDemanda
    {
        return new PortasDaDemanda(
            $this->questionario(),
            new RepositorioDeDemandasJoomla($this->db),
            new VizinhosDaDemanda(
                new ProspeccoesJoomla(),
                new RegrasDoQuestionarioJoomla(),
                new ColaboradoresJoomla()
            ),
            new TrilhaDaDemanda(
                new AuditoriaJoomla($this->db, $this->relogio),
                new TransacaoJoomla($this->db),
                $this->relogio,
                new BloqueioJoomla($this->db, [Contextos::VERSAO => Tabelas::VERSOES], $this->relogio)
            )
        );
    }
}
