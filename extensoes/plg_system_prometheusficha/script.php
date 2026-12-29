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
            /** Rotina do plugin no agendador (RenovacaoAgendada::ROTINA). */
            private const ROTINA = 'prometheus.regras.renovar_anuais';

            private const IDIOMA = 'plg_system_prometheusficha';

            private const PASTA = JPATH_PLUGINS . '/system/prometheusficha';

            /**
             * Uma vez por dia, às 03:05 em UTC (00:05 em Brasília): a cópia da vigência por ano civil sai no 01/01, ou
             * na primeira execução depois, se o agendador ficou parado (RN-11, decisão 7D).
             */
            private const REGRA = [
                'rule-type' => 'interval-days', 'interval-days' => '1', 'exec-day' => '', 'exec-time' => '03:05',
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
                    $this->avisar('PLG_SYSTEM_PROMETHEUSFICHA_ERRO_TAREFA_REMOVER');
                }

                return true;
            }

            public function preflight(string $type, InstallerAdapter $adapter): bool
            {
                return true;
            }

            /**
             * Cria a tarefa agendada que renova as vigências por ano civil, se ainda não existe (o Administrador pode
             * mudar o horário no Agendador de Tarefas: a atualização não a refaz, só acerta o título antigo). Nunca
             * aborta: avisa.
             */
            public function postflight(string $type, InstallerAdapter $adapter): bool
            {
                if (!\in_array($type, ['install', 'update', 'discover_install'], true)) {
                    return true;
                }

                try {
                    if ($this->tarefas() === [] && !$this->criarTarefa()) {
                        $this->avisar('PLG_SYSTEM_PROMETHEUSFICHA_ERRO_TAREFA_CRIAR');
                    }
                } catch (\Throwable) {
                    $this->avisar('PLG_SYSTEM_PROMETHEUSFICHA_ERRO_TAREFA_CRIAR');
                }

                try {
                    $this->acertarTitulo();
                } catch (\Throwable) {
                    $this->avisar('PLG_SYSTEM_PROMETHEUSFICHA_ERRO_TAREFA_TITULO');
                }

                return true;
            }

            /**
             * A tarefa criada antes do 1.3.3 ficou com o título de então, que não diz que ela também apaga as
             * tentativas vencidas: o título antigo, em cada idioma do Prometheus, troca pelo atual do mesmo idioma.
             * Só o título e só se ainda é o antigo, letra a letra (BINARY: a colação do banco igualaria maiúsculas e
             * acentos, e o que o Administrador escreveu fica); agenda e estado não mudam.
             * Rodar de novo não acha mais nada.
             */
            private function acertarTitulo(): void
            {
                $db     = Factory::getContainer()->get(DatabaseInterface::class);
                $rotina = self::ROTINA;

                foreach (['pt-BR', 'en-US', 'es-ES'] as $tag) {
                    $idioma = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);

                    if (!$idioma->load(self::IDIOMA, self::PASTA)) {
                        continue;
                    }

                    $antigo = $idioma->_('PLG_SYSTEM_PROMETHEUSFICHA_TAREFA_RENOVAR_TITLE_ANTERIOR');
                    $atual  = $idioma->_('PLG_SYSTEM_PROMETHEUSFICHA_TAREFA_RENOVAR_TITLE');

                    $db->setQuery(
                        $db->createQuery()
                            ->update($db->quoteName('#__scheduler_tasks'))
                            ->set($db->quoteName('title') . ' = :atual')
                            ->where($db->quoteName('type') . ' = :rotina')
                            ->where('BINARY ' . $db->quoteName('title') . ' = :antigo')
                            ->bind(':atual', $atual)
                            ->bind(':rotina', $rotina)
                            ->bind(':antigo', $antigo)
                    )->execute();
                }
            }

            private function criarTarefa(): bool
            {
                return $this->modelo()->save([
                    'id'              => 0,
                    'title'           => $this->idioma()->_('PLG_SYSTEM_PROMETHEUSFICHA_TAREFA_RENOVAR_TITLE'),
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
