<?php

namespace Prometheus\Component\Contatos\Administrator\Extension;

use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Inativacao\PortasComuns;
use Prometheus\Biblioteca\Inativacao\Transacao;
use Prometheus\Biblioteca\Joomla\Adaptador\AuditoriaJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\BloqueioJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\TransacaoJoomla;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Anonimizar;
use Prometheus\Component\Contatos\Administrator\Aplicacao\ConferirContato;
use Prometheus\Component\Contatos\Administrator\Aplicacao\ConferirReativacaoDoContato;
use Prometheus\Component\Contatos\Administrator\Aplicacao\GravarLigacoes;
use Prometheus\Component\Contatos\Administrator\Aplicacao\VincularContato;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\CadastroDeContatosJoomla;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\EmpresasAtivasJoomla;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\LigacoesDosContatosJoomla;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\Tabelas;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os casos de uso próprios dos Contatos, montados com os adaptadores do Joomla, para os controladores e o serviço.
 */
final class CasosDoComponente
{
    public function __construct(private readonly DatabaseInterface $db, private readonly Relogio $relogio)
    {
    }

    public function conferirContato(): ConferirContato
    {
        return new ConferirContato($this->contatos(), $this->ligacoes(), new EmpresasAtivasJoomla());
    }

    public function gravarLigacoes(): GravarLigacoes
    {
        return new GravarLigacoes(
            $this->ligacoes(),
            new AuditoriaJoomla($this->db, $this->relogio),
            Contexto::CONTATOS_CONTATO
        );
    }

    public function anonimizar(): Anonimizar
    {
        return new Anonimizar($this->contatos(), $this->ligacoes(), $this->portas());
    }

    public function conferirReativacaoDoContato(): ConferirReativacaoDoContato
    {
        return new ConferirReativacaoDoContato($this->ligacoes(), new EmpresasAtivasJoomla());
    }

    public function vincularContato(): VincularContato
    {
        return new VincularContato($this->contatos(), $this->ligacoes(), new EmpresasAtivasJoomla(), $this->portas());
    }

    /**
     * A gravação do contato e das empresas dele numa transação só.
     */
    public function transacao(): Transacao
    {
        return new TransacaoJoomla($this->db);
    }

    private function portas(): PortasComuns
    {
        return new PortasComuns(
            new BloqueioJoomla($this->db, [Contexto::CONTATOS_CONTATO => Tabelas::CONTATOS], $this->relogio),
            new AuditoriaJoomla($this->db, $this->relogio),
            new TransacaoJoomla($this->db),
            Contexto::CONTATOS_CONTATO
        );
    }

    private function contatos(): CadastroDeContatosJoomla
    {
        return new CadastroDeContatosJoomla($this->db);
    }

    private function ligacoes(): LigacoesDosContatosJoomla
    {
        return new LigacoesDosContatosJoomla($this->db);
    }
}
