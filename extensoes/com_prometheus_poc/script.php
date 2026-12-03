<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\Workflow\Workflow;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;

return new class () implements ServiceProviderInterface {
    /**
     * @param   Container  $container  Contêiner do instalador.
     *
     * @return  void
     */
    public function register(Container $container): void
    {
        $container->set(InstallerScriptInterface::class, new class () implements InstallerScriptInterface {
            /**
             * Repetido de PocComponent: na instalação o namespace do componente ainda não carrega.
             */
            private const OPCAO    = 'com_prometheus_poc';
            private const CONTEXTO = self::OPCAO . '.item';

            private const ESTAGIOS = [
                'RASCUNHO'   => 'COM_PROMETHEUS_POC_ESTAGIO_RASCUNHO',
                'EM_ANALISE' => 'COM_PROMETHEUS_POC_ESTAGIO_EM_ANALISE',
                'CONCLUIDO'  => 'COM_PROMETHEUS_POC_ESTAGIO_CONCLUIDO',
            ];

            private const TRANSICOES = [
                ['COM_PROMETHEUS_POC_TRANSICAO_ENVIAR_PARA_ANALISE', 'RASCUNHO', 'EM_ANALISE'],
                ['COM_PROMETHEUS_POC_TRANSICAO_DEVOLVER', 'EM_ANALISE', 'RASCUNHO'],
                ['COM_PROMETHEUS_POC_TRANSICAO_CONCLUIR', 'EM_ANALISE', 'CONCLUIDO'],
            ];

            public function install(InstallerAdapter $adapter): bool
            {
                return true;
            }

            public function update(InstallerAdapter $adapter): bool
            {
                return true;
            }

            /**
             * Remove o fluxo semeado e as associações dos itens; a tabela de itens fica (sem DROP de negócio).
             */
            public function uninstall(InstallerAdapter $adapter): bool
            {
                $this->removerAssociacoes();
                $this->removerFluxo();

                return true;
            }

            public function preflight(string $type, InstallerAdapter $adapter): bool
            {
                return true;
            }

            /**
             * Semeia o fluxo padrão pelas tabelas do com_workflow, que criam os ativos da ACL de cada transição.
             * Só aqui o ativo do componente já existe. Abortar o instalador nesta fase deixaria a extensão registrada
             * sem arquivos e impossível de desinstalar (o núcleo não desfaz o registro): a falha desfaz a semente,
             * avisa com erro e a próxima instalação (atualização) tenta de novo.
             */
            public function postflight(string $type, InstallerAdapter $adapter): bool
            {
                if (!\in_array($type, ['install', 'discover_install', 'update'], true)) {
                    return true;
                }

                $fabrica = $this->fabrica();

                // Idempotente: reinstalação e atualização não duplicam o fluxo.
                if ($fabrica->createTable('Workflow', 'Administrator')->load(['extension' => self::CONTEXTO])) {
                    return true;
                }

                if ($this->semearFluxo($fabrica)) {
                    return true;
                }

                $this->removerFluxo();

                $app = Factory::getApplication();
                $app->getLanguage()->load(self::OPCAO . '.sys', JPATH_ADMINISTRATOR . '/components/' . self::OPCAO);
                $app->enqueueMessage(Text::_('COM_PROMETHEUS_POC_ERRO_SEMENTE_DO_FLUXO'), 'error');

                return false;
            }

            private function fabrica(): MVCFactoryInterface
            {
                /** @var MVCComponent $workflow */
                $workflow = Factory::getApplication()->bootComponent('com_workflow');

                return $workflow->getMVCFactory();
            }

            private function semearFluxo(MVCFactoryInterface $fabrica): bool
            {
                $fluxo = $fabrica->createTable('Workflow', 'Administrator');
                $salvo = $fluxo->save([
                    'title'       => 'COM_PROMETHEUS_POC_FLUXO_PADRAO',
                    'description' => '',
                    'extension'   => self::CONTEXTO,
                    'published'   => 1,
                    'default'     => 1,
                ]);

                if (!$salvo) {
                    return false;
                }

                $estagios = $this->criarEstagios($fabrica, (int) $fluxo->id);

                return $estagios !== null && $this->criarTransicoes($fabrica, (int) $fluxo->id, $estagios);
            }

            /**
             * @return  array<string, int>|null  Id de cada estágio, pelo código; null se um não gravou.
             */
            private function criarEstagios(MVCFactoryInterface $fabrica, int $fluxoId): ?array
            {
                $ids    = [];
                $inicio = true;

                foreach (self::ESTAGIOS as $codigo => $titulo) {
                    $estagio = $fabrica->createTable('Stage', 'Administrator');
                    $salvo   = $estagio->save([
                        'workflow_id' => $fluxoId,
                        'title'       => $titulo,
                        'description' => '',
                        'published'   => 1,
                        'default'     => $inicio ? 1 : 0,
                    ]);

                    if (!$salvo) {
                        return null;
                    }

                    $ids[$codigo] = (int) $estagio->id;
                    $inicio       = false;
                }

                return $ids;
            }

            /**
             * @param  array<string, int>  $estagios  Id de cada estágio, pelo código.
             */
            private function criarTransicoes(MVCFactoryInterface $fabrica, int $fluxoId, array $estagios): bool
            {
                foreach (self::TRANSICOES as [$titulo, $de, $para]) {
                    $salvo = $fabrica->createTable('Transition', 'Administrator')->save([
                        'workflow_id'   => $fluxoId,
                        'title'         => $titulo,
                        'description'   => '',
                        'from_stage_id' => $estagios[$de],
                        'to_stage_id'   => $estagios[$para],
                        'options'       => '{}',
                        'published'     => 1,
                    ]);

                    if (!$salvo) {
                        return false;
                    }
                }

                return true;
            }

            /**
             * O WorkflowTable recusa apagar o fluxo padrão: tira o padrão antes. Apagar o fluxo leva estágios e
             * transições junto.
             */
            private function removerFluxo(): void
            {
                $fluxo = $this->fabrica()->createTable('Workflow', 'Administrator');

                while ($fluxo->load(['extension' => self::CONTEXTO])) {
                    $id = (int) $fluxo->id;

                    if ($fluxo->default) {
                        $fluxo->default = 0;
                        $fluxo->store();
                    }

                    if (!$fluxo->delete($id)) {
                        return;
                    }

                    $fluxo->reset();
                    $fluxo->id = null;
                }
            }

            private function removerAssociacoes(): void
            {
                $app = Factory::getApplication();
                $db  = Factory::getContainer()->get(DatabaseInterface::class);

                $ids = $db->setQuery(
                    $db->createQuery()
                        ->select($db->quoteName('id'))
                        ->from($db->quoteName('#__prometheus_poc_itens'))
                )->loadColumn();

                if ($ids) {
                    (new Workflow(self::CONTEXTO, $app, $db))->deleteAssociation($ids);
                }
            }
        });
    }
};
