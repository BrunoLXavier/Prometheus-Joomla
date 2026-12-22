<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\Database\DatabaseDriver;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Inativacao\Transacao;
use Prometheus\Biblioteca\Joomla\Adaptador\AuditoriaJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\BloqueioJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\TransacaoJoomla;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\AvaliarTemperatura;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\AvisarTicket;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\ConsultaDaTemperatura;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\CriarProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\DecidirAderencia;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\DesmarcarItemDoHandoff;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Encerrar;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\EnvioDoTicket;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\GravarLigacoes;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\GravarResponsavelPelaExecucao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\MarcarItemDoHandoff;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\MudarDeStatus;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\PortasDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Qualificar;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\RegistrarApresentacao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\RegistrarComercial;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\RegistrarContrato;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\RegistrarEstimativa;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\RegistrarProposta;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\TransicaoForaDoQuadro;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\TrilhaDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\TrocarLider;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\VizinhosDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\AvisosDoTicketJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\ComercialJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\ContratoJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\DispensasJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\EmpresasJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\EncerramentoJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\EstagiosDoFluxo;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\FluxoJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\HandoffJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\LigacoesDaProspeccaoJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\ParametrosDaTemperaturaJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\ParceirosJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\RegistroDeFalhasJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\PessoasAtivasJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\PosseTemporaria;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\RepositorioDeProspeccoesJoomla;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\Tabelas;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os casos de uso da prospecção, montados com os adaptadores do Joomla, para os controladores e o serviço.
 */
final class CasosDoComponente
{
    public function __construct(
        private readonly DatabaseDriver $db,
        private readonly Relogio $relogio,
        private readonly EstagiosDoFluxo $estagios
    ) {
    }

    public function criarProspeccao(): CriarProspeccao
    {
        return new CriarProspeccao($this->portas());
    }

    public function qualificar(): Qualificar
    {
        return new Qualificar($this->portas(), $this->bloqueio());
    }

    public function mudarDeStatus(): MudarDeStatus
    {
        return new MudarDeStatus($this->portas(), $this->bloqueio(), $this->avaliarTemperatura());
    }

    public function decidirAderencia(): DecidirAderencia
    {
        return new DecidirAderencia($this->portas(), $this->mudarDeStatus());
    }

    public function encerrar(): Encerrar
    {
        return new Encerrar($this->portas(), $this->mudarDeStatus(), new EncerramentoJoomla($this->db));
    }

    public function transicaoForaDoQuadro(): TransicaoForaDoQuadro
    {
        return new TransicaoForaDoQuadro($this->portas(), $this->bloqueio(), $this->avaliarTemperatura());
    }

    public function trocarLider(): TrocarLider
    {
        return new TrocarLider($this->portas(), $this->bloqueio(), new PessoasAtivasJoomla());
    }

    public function avaliarTemperatura(): AvaliarTemperatura
    {
        return new AvaliarTemperatura($this->portas(), new RegistroDeFalhasJoomla());
    }

    public function consultaDaTemperatura(): ConsultaDaTemperatura
    {
        return new ConsultaDaTemperatura(new ParametrosDaTemperaturaJoomla());
    }

    public function registrarApresentacao(): RegistrarApresentacao
    {
        return new RegistrarApresentacao($this->portas());
    }

    public function registrarEstimativa(): RegistrarEstimativa
    {
        return new RegistrarEstimativa($this->portas());
    }

    public function registrarComercial(): RegistrarComercial
    {
        return new RegistrarComercial(new ComercialJoomla($this->db), $this->portas());
    }

    public function registrarProposta(): RegistrarProposta
    {
        return new RegistrarProposta(
            new ParceirosJoomla($this->db),
            new LigacoesDaProspeccaoJoomla($this->db),
            $this->portas()
        );
    }

    public function registrarContrato(): RegistrarContrato
    {
        return new RegistrarContrato(new ContratoJoomla($this->db), $this->portas());
    }

    public function marcarItemDoHandoff(): MarcarItemDoHandoff
    {
        return new MarcarItemDoHandoff(new HandoffJoomla($this->db), $this->portas(), $this->bloqueio());
    }

    public function desmarcarItemDoHandoff(): DesmarcarItemDoHandoff
    {
        return new DesmarcarItemDoHandoff(
            new HandoffJoomla($this->db),
            $this->portas(),
            $this->bloqueio()
        );
    }

    public function gravarResponsavelPelaExecucao(): GravarResponsavelPelaExecucao
    {
        return new GravarResponsavelPelaExecucao(
            new ContratoJoomla($this->db),
            $this->portas(),
            $this->bloqueio(),
            new PessoasAtivasJoomla()
        );
    }

    public function avisarTicket(): AvisarTicket
    {
        return new AvisarTicket(
            new AvisosDoTicketJoomla($this->db),
            $this->portas(),
            $this->bloqueio(),
            new RegistroDeFalhasJoomla()
        );
    }

    /**
     * O e-mail do ticket depois da gravação confirmada, com o bloqueio de quem gravou pego de novo: o save() do núcleo
     * já o devolveu, e a marca da faixa avisada é uma escrita na prospecção.
     *
     * @return  ?EnvioDoTicket  null: nada a mandar (a faixa já estava avisada a todos); senão, para quantas pessoas
     *                          da Coordenação o e-mail não saiu.
     */
    public function avisarTicketDepoisDaGravacao(int $id, int $usuarioId): ?EnvioDoTicket
    {
        $enviou = (new PosseTemporaria($this->db))->executar(
            $id,
            $usuarioId,
            fn () => $this->avisarTicket()->enviar($id, $usuarioId)
        );

        return $enviou instanceof EnvioDoTicket ? $enviou : null;
    }

    public function gravarLigacoes(): GravarLigacoes
    {
        return new GravarLigacoes(new LigacoesDaProspeccaoJoomla($this->db), $this->portas());
    }

    /**
     * A gravação da seção e das ligações dela numa transação só.
     */
    public function transacao(): Transacao
    {
        return new TransacaoJoomla($this->db);
    }

    public function repositorio(): RepositorioDeProspeccoesJoomla
    {
        return new RepositorioDeProspeccoesJoomla($this->db, new EmpresasJoomla(), $this->estagios);
    }

    public function fluxo(): FluxoJoomla
    {
        return new FluxoJoomla($this->db, $this->estagios);
    }

    private function portas(): PortasDaProspeccao
    {
        return new PortasDaProspeccao(
            $this->repositorio(),
            $this->fluxo(),
            new VizinhosDaProspeccao(
                new DispensasJoomla(),
                new EmpresasJoomla(),
                new PessoasAtivasJoomla(),
                new ParametrosDaTemperaturaJoomla()
            ),
            new TrilhaDaProspeccao(
                new AuditoriaJoomla($this->db, $this->relogio),
                new TransacaoJoomla($this->db),
                $this->relogio,
                Contexto::PROSPECCOES_PROSPECCAO
            )
        );
    }

    private function bloqueio(): BloqueioJoomla
    {
        return new BloqueioJoomla(
            $this->db,
            [Contexto::PROSPECCOES_PROSPECCAO => Tabelas::PROSPECCOES],
            $this->relogio
        );
    }
}
