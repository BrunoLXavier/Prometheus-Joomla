<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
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
             * Repetido de PocComponent::CONTEXTO_ITEM: na instalação o namespace do componente ainda não carrega.
             */
            private const CONTEXTO = 'com_prometheus_poc.item';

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

            public function uninstall(InstallerAdapter $adapter): bool
            {
                return true;
            }

            public function preflight(string $type, InstallerAdapter $adapter): bool
            {
                return true;
            }

            /**
             * Semeia o fluxo padrão pelas tabelas do com_workflow, que criam os ativos da ACL de cada transição.
             */
            public function postflight(string $type, InstallerAdapter $adapter): bool
            {
                if (!\in_array($type, ['install', 'discover_install', 'update'], true)) {
                    return true;
                }

                $fabrica = Factory::getApplication()->bootComponent('com_workflow')->getMVCFactory();
                $fluxo   = $fabrica->createTable('Workflow', 'Administrator');

                // Idempotente: reinstalação e atualização não duplicam o fluxo.
                if ($fluxo->load(['extension' => self::CONTEXTO])) {
                    return true;
                }

                $fluxo->save([
                    'title'       => 'COM_PROMETHEUS_POC_FLUXO_PADRAO',
                    'description' => '',
                    'extension'   => self::CONTEXTO,
                    'published'   => 1,
                    'default'     => 1,
                ]);

                $estagios = $this->criarEstagios($fabrica, (int) $fluxo->id);
                $this->criarTransicoes($fabrica, (int) $fluxo->id, $estagios);

                return true;
            }

            private function criarEstagios(MVCFactoryInterface $fabrica, int $fluxoId): array
            {
                $ids    = [];
                $inicio = true;

                foreach (self::ESTAGIOS as $codigo => $titulo) {
                    $estagio = $fabrica->createTable('Stage', 'Administrator');
                    $estagio->save([
                        'workflow_id' => $fluxoId,
                        'title'       => $titulo,
                        'description' => '',
                        'published'   => 1,
                        'default'     => $inicio ? 1 : 0,
                    ]);

                    $ids[$codigo] = (int) $estagio->id;
                    $inicio       = false;
                }

                return $ids;
            }

            private function criarTransicoes(MVCFactoryInterface $fabrica, int $fluxoId, array $estagios): void
            {
                foreach (self::TRANSICOES as [$titulo, $de, $para]) {
                    $fabrica->createTable('Transition', 'Administrator')->save([
                        'workflow_id'   => $fluxoId,
                        'title'         => $titulo,
                        'description'   => '',
                        'from_stage_id' => $estagios[$de],
                        'to_stage_id'   => $estagios[$para],
                        'options'       => '{}',
                        'published'     => 1,
                    ]);
                }
            }
        });
    }
};
