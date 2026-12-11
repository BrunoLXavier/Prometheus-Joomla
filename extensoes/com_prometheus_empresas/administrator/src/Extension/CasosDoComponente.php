<?php

namespace Prometheus\Component\Empresas\Administrator\Extension;

use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Inativacao\Transacao;
use Prometheus\Biblioteca\Joomla\Adaptador\AuditoriaJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\TransacaoJoomla;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Empresas\Administrator\Aplicacao\ConferirCnpjNovo;
use Prometheus\Component\Empresas\Administrator\Aplicacao\ConferirContratoAnterior;
use Prometheus\Component\Empresas\Administrator\Aplicacao\ConferirMatrizDaUnidade;
use Prometheus\Component\Empresas\Administrator\Aplicacao\ConferirReativacaoDoContrato;
use Prometheus\Component\Empresas\Administrator\Aplicacao\ConsultarAvisoDoCnpj;
use Prometheus\Component\Empresas\Administrator\Aplicacao\ConsultarEmpresaNova;
use Prometheus\Component\Empresas\Administrator\Aplicacao\GerarSiglaDaRaiz;
use Prometheus\Component\Empresas\Administrator\Infraestrutura\AnosDeClienteNovoJoomla;
use Prometheus\Component\Empresas\Administrator\Infraestrutura\CadastroDeEmpresasJoomla;
use Prometheus\Component\Empresas\Administrator\Infraestrutura\ContratosAnterioresJoomla;
use Prometheus\Component\Empresas\Administrator\Infraestrutura\ProspeccoesAceitasPorEvento;
use Prometheus\Component\Empresas\Administrator\Infraestrutura\SiglasDasRaizesJoomla;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os casos de uso próprios das Empresas, montados com os adaptadores do Joomla, para os controladores e as telas.
 */
final class CasosDoComponente
{
    public function __construct(private readonly DatabaseInterface $db, private readonly Relogio $relogio)
    {
    }

    public function conferirCnpjNovo(): ConferirCnpjNovo
    {
        return new ConferirCnpjNovo($this->empresas());
    }

    public function consultarAvisoDoCnpj(): ConsultarAvisoDoCnpj
    {
        return new ConsultarAvisoDoCnpj($this->empresas());
    }

    public function conferirMatrizDaUnidade(): ConferirMatrizDaUnidade
    {
        return new ConferirMatrizDaUnidade($this->empresas());
    }

    public function gerarSiglaDaRaiz(int $usuarioId): GerarSiglaDaRaiz
    {
        return new GerarSiglaDaRaiz(
            $this->siglas($usuarioId),
            new AuditoriaJoomla($this->db, $this->relogio),
            EmpresasComponent::CONTEXTO_EMPRESA
        );
    }

    public function conferirContratoAnterior(): ConferirContratoAnterior
    {
        return new ConferirContratoAnterior($this->empresas(), $this->contratos(), $this->relogio);
    }

    public function conferirReativacaoDoContrato(): ConferirReativacaoDoContrato
    {
        return new ConferirReativacaoDoContrato($this->empresas(), $this->contratos());
    }

    public function consultarEmpresaNova(): ConsultarEmpresaNova
    {
        return new ConsultarEmpresaNova(
            $this->contratos(),
            new ProspeccoesAceitasPorEvento(),
            new AnosDeClienteNovoJoomla(),
            $this->relogio
        );
    }

    /**
     * A gravação da empresa nova e a sigla da raiz numa transação só (RF-ORG-006).
     */
    public function transacao(): Transacao
    {
        return new TransacaoJoomla($this->db);
    }

    public function siglas(int $usuarioId): SiglasDasRaizesJoomla
    {
        return new SiglasDasRaizesJoomla($this->db, $usuarioId);
    }

    private function empresas(): CadastroDeEmpresasJoomla
    {
        return new CadastroDeEmpresasJoomla($this->db);
    }

    private function contratos(): ContratosAnterioresJoomla
    {
        return new ContratosAnterioresJoomla($this->db);
    }
}
