<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\MVC\Factory\MVCFactoryServiceInterface;
use Joomla\CMS\MVC\Model\AdminModel;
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
            /** Rotina do plugin no agendador (ExpiracaoAgendada::ROTINA). */
            private const ROTINA = 'prometheus.bloqueio.expirar';

            private const IDIOMA = 'plg_system_prometheusbloqueio';

            private const PASTA = JPATH_PLUGINS . '/system/prometheusbloqueio';

            /**
             * A cada minuto: a expiração vale a partir de bloqueio.expira_minutos sem sinal, e o agendador "preguiçoso"
             * do Joomla roda as tarefas no intervalo dele (padrão de 5 minutos) se não houver cron.
             */
            private const REGRA = [
                'rule-type' => 'interval-minutes', 'interval-minutes' => '1', 'exec-day' => '', 'exec-time' => '',
            ];

            private const NOTIFICACOES = [
                'success_mail' => '0', 'failure_mail' => '1', 'fatal_failure_mail' => '1', 'orphan_mail' => '1',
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
             * A tarefa sai com o plugin: sem ele, o agendador a mostraria como órfã. Pela tabela, não pelo delete() do
             * modelo, que confere core.delete de quem está logado e recusa na CLI, onde ninguém está.
             */
            public function uninstall(InstallerAdapter $adapter): bool
            {
                try {
                    $tabela  = $this->modelo()->getTable();
                    $removeu = true;

                    foreach ($this->tarefas() as $id) {
                        $removeu = $tabela->delete($id) && $removeu;
                    }
                } catch (\Throwable) {
                    $removeu = false;
                }

                if (!$removeu) {
                    $this->avisar('PLG_SYSTEM_PROMETHEUSBLOQUEIO_ERRO_TAREFA_REMOVER');
                }

                return true;
            }

            public function preflight(string $type, InstallerAdapter $adapter): bool
            {
                return true;
            }

            /**
             * Cria a tarefa agendada que encerra os bloqueios sem sinal de vida, se ainda não existe (o Administrador
             * pode mudar a frequência no Agendador de Tarefas: a atualização não a refaz). Nunca aborta: avisa.
             */
            public function postflight(string $type, InstallerAdapter $adapter): bool
            {
                if (!\in_array($type, ['install', 'update', 'discover_install'], true)) {
                    return true;
                }

                try {
                    if ($this->tarefas() === [] && !$this->criarTarefa()) {
                        $this->avisar('PLG_SYSTEM_PROMETHEUSBLOQUEIO_ERRO_TAREFA_CRIAR');
                    }
                } catch (\Throwable) {
                    $this->avisar('PLG_SYSTEM_PROMETHEUSBLOQUEIO_ERRO_TAREFA_CRIAR');
                }

                return true;
            }

            private function criarTarefa(): bool
            {
                return $this->modelo()->save([
                    'id'              => 0,
                    'title'           => $this->idioma()->_('PLG_SYSTEM_PROMETHEUSBLOQUEIO_TAREFA_EXPIRAR_TITLE'),
                    'type'            => self::ROTINA,
                    'execution_rules' => self::REGRA,
                    'state'           => 1,
                    'params'          => [
                        'individual_log' => false, 'log_file' => '', 'notifications' => self::NOTIFICACOES,
                    ],
                    'note'            => '',
                ]);
            }

            /**
             * @return  list<int>  As tarefas desta rotina, em qualquer estado (também na Lixeira).
             */
            private function tarefas(): array
            {
                $db     = Factory::getContainer()->get(DatabaseInterface::class);
                $rotina = self::ROTINA;

                return array_map('intval', $db->setQuery(
                    $db->createQuery()
                        ->select($db->quoteName('id'))
                        ->from($db->quoteName('#__scheduler_tasks'))
                        ->where($db->quoteName('type') . ' = :rotina')
                        ->bind(':rotina', $rotina)
                )->loadColumn());
            }

            private function modelo(): AdminModel
            {
                $agendador = Factory::getApplication()->bootComponent('com_scheduler');
                $modelo    = $agendador instanceof MVCFactoryServiceInterface
                    ? $agendador->getMVCFactory()->createModel('Task', 'Administrator', ['ignore_request' => true])
                    : null;

                if (!$modelo instanceof AdminModel) {
                    throw new \RuntimeException('com_scheduler: modelo Task');
                }

                return $modelo;
            }

            private function avisar(string $chave): void
            {
                Factory::getApplication()->enqueueMessage($this->idioma()->_($chave), 'warning');
            }

            /**
             * O idioma de quem instala; sem os textos do plugin nele (o en-GB padrão do Joomla), o pt-BR.
             */
            private function idioma(): Language
            {
                $idioma = Factory::getApplication()->getLanguage();

                if (!$idioma->load(self::IDIOMA, self::PASTA)) {
                    $idioma = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage('pt-BR');
                    $idioma->load(self::IDIOMA, self::PASTA);
                }

                return $idioma;
            }
        });
    }
};
