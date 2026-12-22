<?php

namespace Prometheus\Component\Contatos\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Inativacao\PortasComuns;
use Prometheus\Biblioteca\Inativacao\Transacao;
use Prometheus\Biblioteca\Joomla\Adaptador\AuditoriaJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\BloqueioJoomla;
use Prometheus\Biblioteca\Joomla\Adaptador\TransacaoJoomla;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Anonimizar;
use Prometheus\Component\Contatos\Administrator\Aplicacao\ApagarTentativasVencidas;
use Prometheus\Component\Contatos\Administrator\Aplicacao\ConferirContato;
use Prometheus\Component\Contatos\Administrator\Aplicacao\ConferirReativacaoDoContato;
use Prometheus\Component\Contatos\Administrator\Aplicacao\ConfirmarPedidoDePrivacidade;
use Prometheus\Component\Contatos\Administrator\Aplicacao\EfeitosDaConfirmacao;
use Prometheus\Component\Contatos\Administrator\Aplicacao\GravarLigacoes;
use Prometheus\Component\Contatos\Administrator\Aplicacao\PortasDaConfirmacao;
use Prometheus\Component\Contatos\Administrator\Aplicacao\VincularContato;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\AvisoDaConfirmacaoJoomla;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\CadastroDeContatosJoomla;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\CodigoDoPedidoJoomla;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\EmpresasAtivasJoomla;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\LigacoesDosContatosJoomla;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\LimiteDaConfirmacaoJoomla;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\PedidosDePrivacidadeJoomla;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\Tabelas;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\TentativasDeConfirmacaoJoomla;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\TrilhaDaConfirmacaoJoomla;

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
     * A confirmação do pedido de privacidade pelo titular sem conta (a página do site). O segredo do site chaveia o
     * HMAC das tentativas.
     */
    public function confirmarPedidoDePrivacidade(): ConfirmarPedidoDePrivacidade
    {
        return new ConfirmarPedidoDePrivacidade(
            new PortasDaConfirmacao(
                new PedidosDePrivacidadeJoomla($this->db),
                $this->tentativas(),
                new CodigoDoPedidoJoomla(),
                new LimiteDaConfirmacaoJoomla()
            ),
            new EfeitosDaConfirmacao(
                new TransacaoJoomla($this->db),
                new TrilhaDaConfirmacaoJoomla(new AuditoriaJoomla($this->db, $this->relogio)),
                new AvisoDaConfirmacaoJoomla($this->db)
            ),
            $this->relogio
        );
    }

    /**
     * A retenção das tentativas, pela rotina diária do plg_system_prometheusficha.
     */
    public function apagarTentativasVencidas(): ApagarTentativasVencidas
    {
        return new ApagarTentativasVencidas($this->tentativas(), new LimiteDaConfirmacaoJoomla(), $this->relogio);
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

    private function tentativas(): TentativasDeConfirmacaoJoomla
    {
        return new TentativasDeConfirmacaoJoomla($this->db, (string) Factory::getApplication()->get('secret'));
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
