<?php

namespace Prometheus\Component\Demandas\Administrator\Extension;

use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Evento\AbaDaFicha;
use Prometheus\Biblioteca\Evento\AbasDaFichaEvent;
use Prometheus\Biblioteca\Evento\AcaoDoRequisito;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Evento\OuveAbasDaFicha;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Biblioteca\Joomla\Instalacao\SementeDoComponente;
use Prometheus\Biblioteca\Joomla\Mvc\RegistrosComBloqueio;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Demandas\Administrator\Aplicacao\Contextos;
use Prometheus\Component\Demandas\Administrator\Aplicacao\ResponderQuestionario;
use Prometheus\Component\Demandas\Administrator\Infraestrutura\ProspeccoesJoomla;
use Prometheus\Component\Demandas\Administrator\Infraestrutura\RespostasJoomla;
use Prometheus\Component\Demandas\Administrator\Infraestrutura\Tabelas;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;
use Psr\Container\ContainerInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Componente das Demandas (RF-PRO-001, RF-DEM-001 a 014): o registro da demanda, que cria a prospecção em Triagem
 * pelas Prospecções, e o questionário de qualificação versionado, com a resposta que preenche a qualificação. Na ficha
 * da prospecção, devolve a janela "Questionário" com a última resposta (RF-DEM-014).
 */
class DemandasComponent extends MVCComponent implements
    BootableExtensionInterface,
    SementeDoComponente,
    RegistrosComBloqueio,
    OuveAbasDaFicha
{
    /** O Joomla deduziria com_demandas do namespace; controladores e modelos a repassam na constante OPCAO. */
    public const OPCAO = 'com_prometheus_demandas';

    private ContainerInterface $container;

    public function boot(ContainerInterface $container): void
    {
        $this->container = $container;
    }

    public function tabelasComBloqueio(): array
    {
        return [Contextos::VERSAO => Tabelas::VERSOES];
    }

    public function casos(): CasosDoComponente
    {
        return $this->container->get(CasosDoComponente::class);
    }

    public function respostas(): RespostasJoomla
    {
        return new RespostasJoomla($this->container->get(DatabaseInterface::class));
    }

    public function naTela(): QuestionarioNaTela
    {
        return new QuestionarioNaTela($this->casos());
    }

    public function prospeccoes(): ProspeccoesJoomla
    {
        return new ProspeccoesJoomla();
    }

    /**
     * Na ficha da prospecção, a janela "Questionário" com a última resposta, para quem consulta as prospecções.
     */
    public function abasDaFicha(AbasDaFichaEvent $event): void
    {
        if ($event->getContexto() !== Contexto::PROSPECCOES_PROSPECCAO) {
            return;
        }

        $this->carregarIdioma();
        $id       = $event->getIdDoRegistro();
        $resposta = $this->respostas()->ultima($id);
        $pasta    = JPATH_ADMINISTRATOR . '/components/' . self::OPCAO . '/layouts';
        $layout   = new FileLayout('questionario-da-ficha', $pasta);
        $responde = Factory::getApplication()->getIdentity()?->authorise('core.create', self::OPCAO)
            && $this->prospeccoes()->status($id) === ResponderQuestionario::TRIAGEM;
        $aba = (new AbaDaFicha(
            'questionario',
            'COM_PROMETHEUS_DEMANDAS_ABA_QUESTIONARIO',
            20,
            $layout->render([
                'resposta'   => $resposta,
                'prospeccao' => $id,
                'responde'   => $responde,
            ])
        ))->comAcoes($responde ? [new AcaoDoRequisito(
            'questionario_respondido',
            'index.php?option=' . self::OPCAO . '&view=questionario&prospeccao=' . $id,
            Text::_('COM_PROMETHEUS_DEMANDAS_QUESTIONARIO'),
            Text::_('COM_PROMETHEUS_DEMANDAS_RESPONDER')
        )] : [])->comFeitos($resposta === null ? [] : ['questionario_respondido' => $this->respondidoEm($resposta)]);
        // M31: o "Responder" do quadro da Triagem vem daqui, com a URL e a ACL das Demandas.
        $event->addResult($aba);
    }

    /**
     * @param   array{versao: int, quando: string, quem: int}  $resposta  A última resposta.
     *
     * @return  string  "Versão 2, em 03/12/2026 por Ana.", já escapado: o que cumpriu o requisito do questionário.
     */
    private function respondidoEm(array $resposta): string
    {
        $quem = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($resposta['quem'])->name;

        return htmlspecialchars(Text::sprintf(
            'COM_PROMETHEUS_DEMANDAS_RESPONDIDO_EM',
            $resposta['versao'],
            HTMLHelper::_('date', $resposta['quando'], Text::_('DATE_FORMAT_LC5')),
            (string) $quem
        ), ENT_QUOTES, 'UTF-8');
    }

    /**
     * @throws  \RuntimeException  Sem a Configuração, ou domínio, valor ou versão que não gravou.
     */
    public function semear(): void
    {
        $app          = Factory::getApplication();
        $configuracao = $app->bootComponent('com_prometheus_configuracao');
        $regras       = $app->bootComponent('com_prometheus_regras');
        $db           = $this->container->get(DatabaseInterface::class);
        $marcas       = new CodigosSemeadosJoomla($db, Tabelas::SEMEADOS);

        if (!$configuracao instanceof ConfiguracaoService) {
            throw new \RuntimeException(self::OPCAO . ': a semente exige a Configuração');
        }

        (new SementeDasDemandas($configuracao, $regras instanceof RegrasService ? $regras : null, $marcas))->semear();
        (new SementeDoQuestionario($db, $marcas))->semear();
    }

    public function carregarIdioma(): void
    {
        Factory::getApplication()->getLanguage()->load(self::OPCAO, JPATH_ADMINISTRATOR . '/components/' . self::OPCAO);
    }
}
