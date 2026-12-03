<?php

namespace Prometheus\Component\Poc\Administrator\Extension;

use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Workflow\WorkflowServiceInterface;
use Joomla\CMS\Workflow\WorkflowServiceTrait;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\ExclusaoDefinitiva\ExcluirDefinitivamente;
use Prometheus\Biblioteca\Inativacao\Inativar;
use Prometheus\Biblioteca\Inativacao\Reativar;
use Prometheus\Biblioteca\Joomla\Mvc\CasosDeUsoComuns;
use Prometheus\Component\Poc\Administrator\Aplicacao\MudarSituacao;
use Psr\Container\ContainerInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Componente da prova de conceito: expõe os casos de uso ao MVC e liga o item ao com_workflow.
 */
class PocComponent extends MVCComponent implements
    BootableExtensionInterface,
    WorkflowServiceInterface,
    CasosDeUsoComuns
{
    use WorkflowServiceTrait;

    /**
     * O Joomla deduz a opção do namespace ("Poc" daria com_poc); controladores e modelos herdam das bases do MVC da
     * lib_prometheus (Prometheus\Biblioteca\Joomla\Mvc) e a repassam na constante OPCAO.
     */
    public const OPCAO = 'com_prometheus_poc';

    /**
     * Contexto do item no com_workflow (#__workflows.extension).
     */
    public const CONTEXTO_ITEM = Contexto::POC_ITEM;

    /**
     * Nenhuma funcionalidade do núcleo (publicar, destacar) muda junto com o estágio: a situação é só o estágio.
     *
     * @var array<string, mixed>
     */
    protected $supportedFunctionality = [];

    /**
     * Contêiner filho onde o provider.php registrou os casos de uso.
     *
     * @var ContainerInterface
     */
    private ContainerInterface $container;

    /**
     * @param   ContainerInterface  $container  Contêiner do componente.
     *
     * @return  void
     */
    public function boot(ContainerInterface $container): void
    {
        $this->container = $container;

        // Nomes do fluxo, dos estágios e das transições ficam no .sys.ini: o com_workflow mostra esses títulos
        // sem carregar o idioma do componente, mas o inicia (bootComponent) antes.
        Factory::getApplication()->getLanguage()
            ->load(self::OPCAO . '.sys', JPATH_ADMINISTRATOR . '/components/' . self::OPCAO);
    }

    /**
     * @return  MudarSituacao
     */
    public function mudarSituacao(): MudarSituacao
    {
        return $this->container->get(MudarSituacao::class);
    }

    /**
     * O item é o único contexto do componente; o provider.php monta os casos de uso comuns para ele.
     *
     * @param   string  $contexto  Contexto pedido.
     */
    public function inativar(string $contexto): Inativar
    {
        return $this->casoComum(Inativar::class, $contexto);
    }

    public function reativar(string $contexto): Reativar
    {
        return $this->casoComum(Reativar::class, $contexto);
    }

    public function excluirDefinitivamente(string $contexto): ExcluirDefinitivamente
    {
        return $this->casoComum(ExcluirDefinitivamente::class, $contexto);
    }

    /**
     * @template  T of object
     *
     * @param   class-string<T>  $classe    Caso de uso.
     * @param   string           $contexto  Contexto pedido.
     *
     * @return  T
     */
    private function casoComum(string $classe, string $contexto): object
    {
        if ($contexto !== self::CONTEXTO_ITEM) {
            throw new \InvalidArgumentException('contexto: ' . $contexto);
        }

        return $this->container->get($classe);
    }

    /**
     * @return  array<string, string>
     */
    public function getWorkflowContexts(): array
    {
        return [self::CONTEXTO_ITEM => Text::_('COM_PROMETHEUS_POC_ITEM')];
    }

    /**
     * @param   string|null  $section  Seção (não usada: há um só contexto).
     *
     * @return  string
     */
    public function getCategoryWorkflowContext(?string $section = null): string
    {
        return self::CONTEXTO_ITEM;
    }

    /**
     * @param   string|null  $section  Seção (não usada: há uma só tabela).
     *
     * @return  string
     */
    public function getWorkflowTableBySection(?string $section = null): string
    {
        return '#__prometheus_poc_itens';
    }

    /**
     * A interface do núcleo declara integer[], mas o núcleo passa as linhas da tabela das transições.
     *
     * @param   array<mixed>  $transitions  Transições candidatas.
     * @param   int           $pk           Estágio atual.
     *
     * @return  list<mixed>
     */
    public function filterTransitions(array $transitions, int $pk): array
    {
        return array_values(
            array_filter(
                $transitions,
                fn ($transicao) => \in_array((int) ($transicao['from_stage_id'] ?? 0), [-1, $pk], true)
            )
        );
    }
}
