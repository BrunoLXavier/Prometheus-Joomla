<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Extension;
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
            /** Requisito técnico do Joomla 6. */
            private const MINIMO_PHP = '8.3.0';

            /** A minor em uso (ADR 0004). */
            private const MINIMO_JOOMLA = '6.2.0';

            /**
             * Extensões do pacote que já existiam antes desta instalação, como "tipo/grupo/elemento".
             *
             * @var string[]
             */
            private array $jaExistiam = [];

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
                if ($type === 'uninstall') {
                    return true;
                }

                if (
                    version_compare(PHP_VERSION, self::MINIMO_PHP, '<')
                    || version_compare(JVERSION, self::MINIMO_JOOMLA, '<')
                ) {
                    $chave = 'PKG_PROMETHEUS_REQUISITO_MINIMO';
                    $this->avisar($adapter, 'error', $chave, self::MINIMO_PHP, self::MINIMO_JOOMLA);

                    return false;
                }

                $this->jaExistiam = array_keys(array_filter(
                    $this->extensoesDoPacote($adapter),
                    static fn (Extension $extensao): bool => (bool) $extensao->extension_id
                ));

                return true;
            }

            /**
             * Prepara só o que esta instalação criou; o que já existia fica como o Administrador deixou.
             * O núcleo cria plugin desligado, e desligado ele tira as regras do Prometheus em silêncio (achado 6
             * da tarefa 0.3); e cria componente com params vazios, sem os padrões do config.xml, o que deixa o
             * fluxo de trabalho desligado (achado 8 da tarefa 0.2).
             */
            public function postflight(string $type, InstallerAdapter $adapter): bool
            {
                if (!\in_array($type, ['install', 'update'], true)) {
                    return true;
                }

                foreach ($this->extensoesDoPacote($adapter) as $chave => $extensao) {
                    if (!$extensao->extension_id || \in_array($chave, $this->jaExistiam, true)) {
                        continue;
                    }

                    if ($extensao->type === 'plugin') {
                        $extensao->enabled = 1;
                    }

                    if ($extensao->type === 'component' && \in_array($extensao->params, ['', '{}'], true)) {
                        $extensao->params = $this->padroesDasOpcoes($extensao->element);
                    }

                    if (!$extensao->store()) {
                        $this->avisar($adapter, 'warning', 'PKG_PROMETHEUS_ERRO_PREPARAR_EXTENSAO', $chave);
                    }
                }

                return true;
            }

            /**
             * As extensões listadas no manifesto do pacote, carregadas de #__extensions (vazias as que não existem).
             *
             * @return  array<string, Extension>  Por "tipo/grupo/elemento".
             */
            private function extensoesDoPacote(InstallerAdapter $adapter): array
            {
                $db        = Factory::getContainer()->get(DatabaseInterface::class);
                $extensoes  = [];

                foreach ($adapter->getManifest()->files->file as $arquivo) {
                    $tipo     = (string) $arquivo['type'];
                    $grupo    = (string) $arquivo['group'];
                    $elemento = (string) $arquivo['id'];
                    $tabela   = new Extension($db);
                    $tabela->load(['type' => $tipo, 'folder' => $grupo, 'element' => $elemento]);

                    $extensoes[$tipo . '/' . $grupo . '/' . $elemento] = $tabela;
                }

                return $extensoes;
            }

            /**
             * Os valores padrão dos campos das Opções do componente (config.xml), fora as permissões.
             */
            private function padroesDasOpcoes(string $componente): string
            {
                $arquivo = JPATH_ADMINISTRATOR . '/components/' . $componente . '/config.xml';
                $xml     = is_file($arquivo) ? simplexml_load_file($arquivo) : false;
                $padroes = [];

                foreach ($xml ? $xml->xpath('//fieldset/field[@name and @default]') : [] as $campo) {
                    if ((string) $campo['type'] !== 'rules') {
                        $padroes[(string) $campo['name']] = (string) $campo['default'];
                    }
                }

                return json_encode((object) $padroes);
            }

            /**
             * O idioma do pacote só está no zip durante a instalação: carrega dali antes de traduzir.
             */
            private function avisar(InstallerAdapter $adapter, string $tipo, string $chave, string ...$valores): void
            {
                $app = Factory::getApplication();
                $app->getLanguage()->load('pkg_prometheus.sys', $adapter->getParent()->getPath('source'));
                $app->enqueueMessage(Text::sprintf($chave, ...$valores), $tipo);
            }
        });
    }
};
