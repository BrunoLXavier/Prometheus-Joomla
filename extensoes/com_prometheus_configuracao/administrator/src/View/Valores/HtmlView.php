<?php

namespace Prometheus\Component\Configuracao\Administrator\View\Valores;

use Joomla\CMS\Helper\ContentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Toolbar\Toolbar;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoComponent;
use Prometheus\Component\Configuracao\Administrator\Model\ValoresModel;
use Prometheus\Component\Configuracao\Administrator\View\ListaDoCadastro;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Valores de um domínio (RF-ADM-003), com Reordenar: arrastar as linhas quando a lista está na ordem do domínio.
 */
class HtmlView extends ListaDoCadastro
{
    protected const string TITULO = 'COM_PROMETHEUS_CONFIGURACAO_VALORES_TITULO';
    protected const string LISTA  = 'valores';
    protected const string FICHA  = 'valor';

    /**
     * O domínio da lista; null se ele não existe.
     */
    public ?\stdClass $dominio = null;

    /**
     * As linhas se arrastam: quem edita, com a lista inteira dos ativos numa página, sem busca, na ordem do domínio
     * (o ValoresController renumera os ativos do domínio a partir das linhas enviadas).
     */
    public bool $reordenar = false;

    protected function prepararDados(): void
    {
        /** @var ValoresModel $model */
        $model = $this->getModel();

        $this->dominio   = $model->getDominio();
        $this->reordenar = ContentHelper::getActions(ConfiguracaoComponent::OPCAO)->get('core.edit')
            && $this->situacao === Situacao::Ativo
            && trim((string) $this->state->get('filter.search')) === ''
            && $this->pagination->pagesTotal <= 1
            && $this->state->get('list.ordering') === 'a.ordem'
            && strtoupper((string) $this->state->get('list.direction')) === 'ASC';
    }

    protected function titulo(): string
    {
        return Text::sprintf(static::TITULO, $this->dominio->nome ?? '');
    }

    protected function podeCriar(): bool
    {
        return $this->dominio !== null && $this->dominio->situacao === Situacao::Ativo->value && parent::podeCriar();
    }

    protected function botoesProprios(Toolbar $toolbar): void
    {
        $toolbar->linkButton('voltar', 'COM_PROMETHEUS_CONFIGURACAO_VOLTAR_AOS_DOMINIOS')
            ->url(Route::_('index.php?option=' . ConfiguracaoComponent::OPCAO . '&view=dominios'))
            ->icon('icon-arrow-left');
    }
}
