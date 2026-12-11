<?php

namespace Prometheus\Component\Demandas\Administrator\Controller;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Demandas\Administrator\Dominio\DemandaRecusada;
use Prometheus\Component\Demandas\Administrator\Extension\DemandasComponent;
use Prometheus\Component\Demandas\Administrator\Extension\Mensagens;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Responder o questionário (RF-DEM-009, 012, 013), na janela: "Revisar respostas" guarda as escolhas na sessão e mostra
 * o resumo; "Gravar respostas" grava a resposta da prospecção em Triagem e preenche a qualificação. No registro da
 * demanda, o resumo devolve as respostas ao formulário, que as grava junto com a prospecção.
 */
class QuestionarioController extends BaseController
{
    /**
     * Ver DemandasComponent::OPCAO.
     *
     * @var string
     */
    protected $option = DemandasComponent::OPCAO;

    public function revisar(): bool
    {
        $this->checkToken();
        $this->exigirPermissao();

        $escolhas = [];

        foreach ((array) $this->input->post->get('escolhas', [], 'array') as $pergunta => $opcao) {
            if (preg_match('/^p(\d+)$/', (string) $pergunta, $posicao) && is_numeric($opcao)) {
                $escolhas[(int) $posicao[1]] = (int) $opcao;
            }
        }

        $this->web()->setUserState($this->chave(), [
            'versao'   => $this->input->post->getInt('versao', 0),
            'escolhas' => $escolhas,
        ]);
        $this->setRedirect($this->tela('revisao'));

        return true;
    }

    public function gravar(): bool
    {
        $this->checkToken();
        $this->exigirPermissao();

        $prospeccao = $this->input->getInt('prospeccao', 0);
        $guardadas  = (array) $this->web()->getUserState($this->chave(), []);

        try {
            $this->componente()->casos()->responderQuestionario()->executar(
                $prospeccao,
                (int) ($guardadas['versao'] ?? 0),
                (array) ($guardadas['escolhas'] ?? []),
                (int) $this->app->getIdentity()->id
            );
        } catch (DemandaRecusada $e) {
            $this->setRedirect($this->tela('revisao'), Mensagens::de($e), 'error');

            return false;
        } catch (\DomainException $e) {
            $this->setRedirect($this->tela('revisao'), $e->getMessage(), 'error');

            return false;
        }

        $this->web()->setUserState($this->chave(), null);
        $this->setRedirect(
            Route::_(
                'index.php?option=com_prometheus_prospeccoes&view=ficha&layout=fechar&tmpl=component&id=' . $prospeccao,
                false
            ),
            Text::_('COM_PROMETHEUS_DEMANDAS_RESPOSTAS_GRAVADAS')
        );

        return true;
    }

    /**
     * @throws  \Exception  403 sem core.create (a mesma permissão de registrar a demanda).
     */
    private function exigirPermissao(): void
    {
        if (!$this->app->getIdentity()->authorise('core.create', $this->option)) {
            throw new \Exception(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    /**
     * As escolhas guardadas: uma por prospecção, e uma para o registro da demanda.
     */
    private function chave(): string
    {
        $prospeccao = $this->input->getInt('prospeccao', 0);

        return $this->option . '.questionario.' . ($prospeccao > 0 ? $prospeccao : 'registro');
    }

    private function tela(string $layout): string
    {
        $prospeccao = $this->input->getInt('prospeccao', 0);
        $destino    = $prospeccao > 0 ? '&prospeccao=' . $prospeccao : '&registro=1';

        return Route::_(
            'index.php?option=' . $this->option . '&view=questionario&layout=' . $layout . $destino . '&tmpl=component',
            false
        );
    }

    private function web(): CMSWebApplicationInterface
    {
        return $this->app instanceof CMSWebApplicationInterface ? $this->app
            : throw new \LogicException(self::class . ': só na aplicação web');
    }

    private function componente(): DemandasComponent
    {
        /** @var DemandasComponent */
        return $this->app->bootComponent($this->option);
    }
}
