<?php

namespace Prometheus\Component\Colaboradores\Administrator\Extension;

use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\ExclusaoDefinitiva\ExcluirDefinitivamente;
use Prometheus\Biblioteca\Inativacao\CasoComMotivo;
use Prometheus\Biblioteca\Inativacao\Inativar;
use Prometheus\Biblioteca\Inativacao\PortasComuns;
use Prometheus\Biblioteca\Inativacao\Reativar;
use Prometheus\Biblioteca\Inativacao\Transacao;
use Prometheus\Biblioteca\Joomla\Adaptador\AuditoriaJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\BloqueioJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\RepositorioInativavelJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\TransacaoJoomla;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\ConferirColaborador;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\DesignarNaFila;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\GravarPerfil;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\MudancaComFilas;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\PortasDasFilas;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\ReordenarFila;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\ReservaDasFilas;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\SincronizarFilas;
use Prometheus\Component\Colaboradores\Administrator\Infraestrutura\CadastroDeColaboradoresJoomla;
use Prometheus\Component\Colaboradores\Administrator\Infraestrutura\FilasDasAreasJoomla;
use Prometheus\Component\Colaboradores\Administrator\Infraestrutura\Tabelas;
use Prometheus\Component\Colaboradores\Administrator\Infraestrutura\ValoresAtivosJoomla;
use Prometheus\Component\Colaboradores\Administrator\Infraestrutura\VerificadorDeDependenciasDoColaborador;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os casos de uso dos Colaboradores, montados com os adaptadores do Joomla, para os controladores. Inativar, reativar
 * e excluir definitivamente são os da biblioteca, junto com as filas (MudancaComFilas).
 */
final class CasosDoComponente
{
    public function __construct(private readonly DatabaseInterface $db, private readonly Relogio $relogio)
    {
    }

    public function conferirColaborador(): ConferirColaborador
    {
        return new ConferirColaborador($this->cadastro(), new ValoresAtivosJoomla(), $this->portasDasFilas());
    }

    public function gravarPerfil(): GravarPerfil
    {
        return new GravarPerfil(
            $this->cadastro(),
            new AuditoriaJoomla($this->db, $this->relogio),
            $this->sincronizarFilas(),
            Contexto::COLABORADORES_COLABORADOR
        );
    }

    public function reordenarFila(): ReordenarFila
    {
        return new ReordenarFila($this->portasDasFilas(), $this->transacao());
    }

    public function designarNaFila(): DesignarNaFila
    {
        return new DesignarNaFila($this->portasDasFilas(), $this->transacao());
    }

    /**
     * @param   string  $tarefa  inativar, reativar ou excluirDefinitivamente.
     */
    public function comMotivo(string $tarefa): CasoComMotivo
    {
        $repositorio = new RepositorioInativavelJoomla($this->db, Tabelas::COLABORADORES);
        $portas      = new PortasComuns(
            $this->bloqueio(),
            new AuditoriaJoomla($this->db, $this->relogio),
            $this->transacao(),
            Contexto::COLABORADORES_COLABORADOR
        );
        $caso        = match ($tarefa) {
            'inativar' => new Inativar($repositorio, $portas),
            'reativar' => new Reativar($repositorio, $portas),
            default    => new ExcluirDefinitivamente(
                $repositorio,
                new VerificadorDeDependenciasDoColaborador(),
                $portas
            ),
        };

        return new MudancaComFilas(
            $caso,
            $this->sincronizarFilas(),
            $this->transacao(),
            $tarefa === 'excluirDefinitivamente'
        );
    }

    /**
     * A gravação do colaborador, do perfil e das filas numa transação só.
     */
    public function transacao(): Transacao
    {
        return new TransacaoJoomla($this->db);
    }

    private function sincronizarFilas(): SincronizarFilas
    {
        return new SincronizarFilas($this->cadastro(), $this->portasDasFilas());
    }

    private function portasDasFilas(): PortasDasFilas
    {
        $bloqueio = $this->bloqueio();

        return new PortasDasFilas(
            new FilasDasAreasJoomla($this->db),
            new ReservaDasFilas($bloqueio, Contexto::COLABORADORES_FILA, $bloqueio->prazo()),
            new AuditoriaJoomla($this->db, $this->relogio),
            $this->relogio
        );
    }

    private function bloqueio(): BloqueioJoomla
    {
        return new BloqueioJoomla($this->db, ColaboradoresComponent::TABELAS, $this->relogio);
    }

    private function cadastro(): CadastroDeColaboradoresJoomla
    {
        return new CadastroDeColaboradoresJoomla($this->db);
    }
}
