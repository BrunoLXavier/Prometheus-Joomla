<?php

namespace Prometheus\Component\Regras\Administrator\View\Parametro;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Component\Regras\Administrator\Extension\RegrasComponent;
use Prometheus\Component\Regras\Administrator\Model\IdiomaDoNome;
use Prometheus\Component\Regras\Administrator\Model\ParametroModel;
use Prometheus\Component\Regras\Administrator\View\FichaDasRegras;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do parâmetro (RD-07, RF-REG-001, RF-REG-003): a nova vigência, a tabela das vigências, o cancelamento da
 * agendada e o quadro com código, regra, tipo e o valor de hoje.
 */
class HtmlView extends FichaDasRegras
{
    protected const string FICHA         = 'parametro';
    protected const string CONTEXTO      = Contexto::REGRAS_PARAMETRO;
    protected const string TITULO_EDITAR = 'COM_PROMETHEUS_REGRAS_PARAMETRO_EDITAR';

    /**
     * @var list<object>
     */
    public array $vigencias = [];

    /**
     * Formulário de cancelar a vigência agendada; null se nenhuma ainda vai começar.
     */
    public ?Form $cancelamento = null;

    /**
     * Agora, em UTC, no formato do banco: separa as vigências passadas, a de hoje e as agendadas.
     */
    public string $agora = '';

    /**
     * O valor que vale agora; null sem vigência.
     */
    public ?string $valorDeHoje = null;

    protected function prepararDados(): void
    {
        /** @var ParametroModel $model */
        $model              = $this->getModel();
        $this->agora        = Factory::getDate()->toSql();
        $this->vigencias    = $model->vigencias((int) $this->item->id);
        $this->cancelamento = $model->formularioDoCancelamento(
            $this->vigencias,
            $this->agora,
            [
                'tipo'    => (string) $this->item->tipo,
                'moeda'   => $this->item->moeda,
                'unidade' => $this->item->unidade,
            ]
        );
        $app = Factory::getApplication();

        if ($app instanceof CMSWebApplicationInterface) {
            $digitado = (array) $app->getUserState(RegrasComponent::CANCELAMENTO_DIGITADO, []);
            $app->setUserState(RegrasComponent::CANCELAMENTO_DIGITADO, null);
            $this->cancelamento?->bind($digitado);
        }

        /** @var RegrasComponent $regras */
        $regras = Factory::getApplication()->bootComponent(RegrasComponent::OPCAO);

        try {
            $this->valorDeHoje = $regras->valor((string) $this->item->codigo);
        } catch (\DomainException) {
            $this->valorDeHoje = null;
        }
    }

    protected function titulo(bool $novo): string
    {
        IdiomaDoNome::carregar((string) $this->item->nome);

        return Text::sprintf(self::TITULO_EDITAR, Text::_((string) $this->item->nome));
    }
}
