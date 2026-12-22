<?php

namespace Prometheus\Component\Delegacao\Administrator\Extension;

use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Bloqueio\GravacaoSimultanea;
use Prometheus\Biblioteca\Evento\AbaDaFicha;
use Prometheus\Biblioteca\Evento\AbasDaFichaEvent;
use Prometheus\Biblioteca\Evento\CargaDoColaboradorEvent;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Evento\OuveAbasDaFicha;
use Prometheus\Biblioteca\Evento\OuveCargaDoColaborador;
use Prometheus\Biblioteca\Evento\OuveQualificacaoGravada;
use Prometheus\Biblioteca\Evento\OuveRegistroMudou;
use Prometheus\Biblioteca\Evento\OuveRequisitosDaTransicao;
use Prometheus\Biblioteca\Evento\QualificacaoGravadaEvent;
use Prometheus\Biblioteca\Evento\RegistroMudouEvent;
use Prometheus\Biblioteca\Evento\RequisitoDaTransicao;
use Prometheus\Biblioteca\Evento\RequisitosDaTransicaoEvent;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Biblioteca\Joomla\Email\ModeloDoComMails;
use Prometheus\Biblioteca\Joomla\Instalacao\SementeDoComponente;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Delegacao\Administrator\Dominio\Delegacao;
use Prometheus\Component\Delegacao\Administrator\Dominio\DelegacaoRecusada;
use Prometheus\Component\Delegacao\Administrator\Infraestrutura\AvisosPorEmail;
use Prometheus\Component\Delegacao\Administrator\Infraestrutura\Tabelas;
use Psr\Container\ContainerInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Componente da Delegação (RF-DEL-001 a 009, RN-34 a 38, RN-78): a delegação da condução e da execução pela fila da
 * área, a resposta do designado, que troca o Líder ou grava o responsável pela execução pelas Prospecções, e o
 * redirecionamento quando a área da qualificação não é a do Líder. Responde as cargas de cada colaborador, o requisito
 * "Líder com delegação aceita", o aviso do redirecionamento no alto da ficha e a execução pendente na Aceita.
 */
class DelegacaoComponent extends MVCComponent implements
    BootableExtensionInterface,
    SementeDoComponente,
    OuveCargaDoColaborador,
    OuveRequisitosDaTransicao,
    OuveAbasDaFicha,
    OuveQualificacaoGravada,
    OuveRegistroMudou
{
    /** O Joomla deduziria com_delegacao do namespace; controladores e modelos a repassam na constante OPCAO. */
    public const OPCAO = 'com_prometheus_delegacao';

    public const LIDER_COM_DELEGACAO_ACEITA = 'lider_com_delegacao_aceita';

    /** Onde o controlador guarda o que foi digitado em Delegar, para a tela o devolver depois de uma recusa. */
    public const DIGITADO = self::OPCAO . '.delegar.digitado';

    private ContainerInterface $container;

    public function boot(ContainerInterface $container): void
    {
        $this->container = $container;
    }

    public function casos(): CasosDoComponente
    {
        return $this->container->get(CasosDoComponente::class);
    }

    public function tela(): TelaDaDelegacao
    {
        return new TelaDaDelegacao($this->casos());
    }

    /**
     * A carga de condução (as prospecções a partir da Apresentação em que é Líder, mais as delegações de condução
     * pendentes, RN-34, RN-78) e a de execução (as execuções aceitas, mais as pendentes, RN-35).
     */
    public function cargaDoColaborador(CargaDoColaboradorEvent $event): void
    {
        $filas  = $this->casos()->filas();
        $cargas = [];

        foreach (Delegacao::TIPOS as $tipo) {
            foreach ($filas->cargas($event->getIds(), false, $tipo) as $id => $quantas) {
                $cargas[$id][$tipo] = $quantas;
            }
        }

        $event->addResult($cargas);
    }

    /**
     * "Líder com delegação aceita": o Líder atual recebeu a condução por uma delegação aceita ou assumiu o
     * redirecionamento. O "Escolher" leva a Delegar a condução, para quem pode delegar.
     */
    public function requisitosDaTransicao(RequisitosDaTransicaoEvent $event): void
    {
        if ($event->getContexto() !== Contexto::PROSPECCOES_PROSPECCAO) {
            return;
        }

        $this->carregarIdioma();
        $id         = $event->getIdDoRegistro();
        $prospeccao = $this->casos()->vizinhos()->prospeccao($id);
        $cumprido   = $prospeccao !== null && $prospeccao['liderId'] > 0
            && $this->casos()->repositorio()->aceitaPara($id, $prospeccao['liderId']);
        $delegar    = Factory::getApplication()->getIdentity()?->authorise('prometheus.delegar', self::OPCAO)
            ? 'index.php?option=' . self::OPCAO . '&view=delegar&prospeccao=' . $id : '';

        foreach ($event->codigosDe(self::OPCAO) as $codigo) {
            if ($codigo === self::LIDER_COM_DELEGACAO_ACEITA) {
                $event->addResult((new RequisitoDaTransicao(
                    $codigo,
                    Text::_('COM_PROMETHEUS_DELEGACAO_REQUISITO_LIDER_COM_DELEGACAO_ACEITA'),
                    $cumprido,
                    $delegar
                ))->comDica(Text::_('COM_PROMETHEUS_DELEGACAO_REQUISITO_LIDER_COM_DELEGACAO_ACEITA_DICA'))
                    ->comExplicacao(
                        Text::_('COM_PROMETHEUS_DELEGACAO_REQUISITO_LIDER_COM_DELEGACAO_ACEITA_EXPLICACAO')
                    ));
            }
        }
    }

    /**
     * No alto da ficha da prospecção, o redirecionamento sugerido, com "Assumir a condução" para quem pode. Na Aceita,
     * a delegação da execução pendente, para o quadro e o cabeçalho (sem botão próprio na ficha).
     */
    public function abasDaFicha(AbasDaFichaEvent $event): void
    {
        if ($event->getContexto() !== Contexto::PROSPECCOES_PROSPECCAO) {
            return;
        }

        $usuario  = Factory::getApplication()->getIdentity();
        $id       = $event->getIdDoRegistro();
        $sugestao = $this->casos()->redirecionar()->aberta($id);

        if ($sugestao !== null) {
            $this->carregarIdioma();
            $html = (new AvisoDoRedirecionamento($this->casos()))->html($sugestao, $usuario);
            $event->addResult(new AbaDaFicha('aviso_redirecionamento', 'COM_PROMETHEUS_DELEGACAO', 0, $html));
        }

        $execucao = $this->casos()->repositorio()->aberta($id, false, Delegacao::EXECUCAO);

        if ($execucao !== null) {
            $this->carregarIdioma();
            $event->addResult((new ExecucaoPendenteNaFicha($this->casos()))->aba($execucao, $usuario));
        }
    }

    public function qualificacaoGravada(QualificacaoGravadaEvent $event): void
    {
        $this->casos()->redirecionar()->depoisDoQuestionario(
            $event->getProspeccaoId(),
            (int) Factory::getApplication()->getIdentity()?->id
        );
    }

    /**
     * A prospecção mudou de status ou de área: fecha a pendente da encerrada e a sugestão que já não vale, na transação
     * e em nome de quem gravou.
     *
     * @throws  GravacaoSimultanea  Outra transação respondeu à delegação aberta no meio desta, que o banco desfez.
     */
    public function registroMudou(RegistroMudouEvent $event): void
    {
        if ($event->getContexto() !== Contexto::PROSPECCOES_PROSPECCAO) {
            return;
        }

        $usuario = (int) Factory::getApplication()->getIdentity()?->id;

        try {
            foreach ($event->getIds() as $id) {
                $this->casos()->redirecionar()->depoisDaMudanca($id, $usuario);
            }
        } catch (DelegacaoRecusada $e) {
            throw $e->codigo === DelegacaoRecusada::SIMULTANEA ? new GravacaoSimultanea($e->codigo, 0, $e) : $e;
        }
    }

    /**
     * @throws  \RuntimeException  Sem a Configuração, ou domínio ou valor que não gravou.
     */
    public function semear(): void
    {
        $configuracao = Factory::getApplication()->bootComponent('com_prometheus_configuracao');
        $db           = $this->container->get(DatabaseInterface::class);

        if (!$configuracao instanceof ConfiguracaoService) {
            throw new \RuntimeException(self::OPCAO . ': a semente exige a Configuração');
        }

        (new SementeDaDelegacao($configuracao, $db, new CodigosSemeadosJoomla($db, Tabelas::SEMEADOS)))->semear();
        (new ModeloDoComMails($db))->acertarMarcas(self::OPCAO, AvisosPorEmail::MARCAS);
    }

    public function carregarIdioma(): void
    {
        Factory::getApplication()->getLanguage()->load(self::OPCAO, JPATH_ADMINISTRATOR . '/components/' . self::OPCAO);
    }
}
