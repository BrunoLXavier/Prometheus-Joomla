<?php

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Table\Extension;
use Joomla\Database\DatabaseInterface;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Prometheus\Biblioteca\Joomla\Instalacao\PassosDaDesinstalacao;
use Prometheus\Biblioteca\Joomla\Instalacao\PassosDaInstalacao;
use Prometheus\Biblioteca\Joomla\Instalacao\RegistroDaInstalacao;

return new class () implements ServiceProviderInterface {
    /**
     * @param   Container  $container  Contêiner do instalador.
     *
     * @return  void
     */
    public function register(Container $container): void
    {
        $container->set(InstallerScriptInterface::class, new class () implements InstallerScriptInterface {
            /** O requisito técnico do Joomla 6 e a minor em uso (ADR 0004). */
            private const MINIMO_PHP    = '8.3.0';
            private const MINIMO_JOOMLA = '6.2.0';

            /** Grupos Registered e Administrator da instalação do Joomla (installation/sql/mysql/base.sql). */
            private const REGISTERED    = 2;
            private const ADMINISTRATOR = 7;

            /**
             * Os 13 perfis de docs/requisitos/02-partes-interessadas.md, seção 2, e o pai comum dos internos
             * (especificação da entrega 1, "Escolhas"). O código é a chave estável; o título é só o da criação.
             */
            private const GRUPOS = [
                'interno'              => ['titulo' => 'PKG_PROMETHEUS_GRUPO_INTERNO', 'pai' => self::REGISTERED],
                'lider_responsavel'    => ['titulo' => 'PKG_PROMETHEUS_GRUPO_LIDER_RESPONSAVEL', 'pai' => 'interno'],
                'coordenacao'          => ['titulo' => 'PKG_PROMETHEUS_GRUPO_COORDENACAO', 'pai' => 'interno'],
                'mercado'              => ['titulo' => 'PKG_PROMETHEUS_GRUPO_MERCADO', 'pai' => 'interno'],
                'gerencia'             => ['titulo' => 'PKG_PROMETHEUS_GRUPO_GERENCIA', 'pai' => 'interno'],
                'pmo'                  => ['titulo' => 'PKG_PROMETHEUS_GRUPO_PMO', 'pai' => 'interno'],
                'nit_juridico'         => ['titulo' => 'PKG_PROMETHEUS_GRUPO_NIT_JURIDICO', 'pai' => 'interno'],
                'dicap'                => ['titulo' => 'PKG_PROMETHEUS_GRUPO_DICAP', 'pai' => 'interno'],
                'financeiro'           => ['titulo' => 'PKG_PROMETHEUS_GRUPO_FINANCEIRO', 'pai' => 'interno'],
                'equipe_tecnica'       => ['titulo' => 'PKG_PROMETHEUS_GRUPO_EQUIPE_TECNICA', 'pai' => 'interno'],
                'apoio_administrativo' => ['titulo' => 'PKG_PROMETHEUS_GRUPO_APOIO_ADMINISTRATIVO', 'pai' => 'interno'],
                'leitor'               => ['titulo' => 'PKG_PROMETHEUS_GRUPO_LEITOR', 'pai' => 'interno'],
                'administrador'        => [
                    'titulo' => 'PKG_PROMETHEUS_GRUPO_ADMINISTRADOR',
                    'pai'    => self::ADMINISTRATOR,
                ],
                'empresa'              => ['titulo' => 'PKG_PROMETHEUS_GRUPO_EMPRESA', 'pai' => self::REGISTERED],
            ];

            /**
             * ACL da Base (especificação, "Escolhas"): ativo => ação => grupos; "*" são as ações do access.xml. Os
             * internos entram na administração pelo pai comum; core.manage na configuração só abre as Cotações.
             */
            private const ACL = [
                'root.1'                      => ['core.login.admin' => ['interno']],
                'com_prometheus_configuracao' => [
                    '*' => ['administrador'], 'core.manage' => ['coordenacao', 'financeiro'],
                    'prometheus.cotacao_criar' => ['coordenacao', 'financeiro'],
                ],
                'com_prometheus_regras'       => ['*' => ['administrador']],
                'com_prometheus_auditoria'    => ['*' => ['administrador'], 'core.manage' => ['coordenacao']],
                'com_prometheus_termos'       => ['*' => ['administrador']],
            ];

            /** Campo das Opções do com_prometheus_configuracao => código do grupo (RF-ADM-006). */
            private const PERFIS = [
                'grupo_administrador' => 'administrador',
                'grupo_coordenacao'   => 'coordenacao',
                'grupo_empresa'       => 'empresa',
            ];

            /** O preset do menu vive no com_prometheus_configuracao (especificação, "Escolhas"); o tema é o tpl_*. */
            private const MENU = ['componente' => 'com_prometheus_configuracao', 'preset' => 'prometheus'];
            private const TEMA = 'prometheus_admin';

            /** Desligados, a regra das transições cai em silêncio (ADR 0012, decisão 8). */
            private const PROTEGIDOS = ['plugin/workflow/prometheus', 'plugin/system/prometheusficha'];

            /** A prova de conceito, que saiu do pacote na tarefa 1.4; o satélite antes do item. */
            private const SAIRAM = [['component', 'com_prometheus_pocsatelite'], ['component', 'com_prometheus_poc']];

            /** As classes dos eventos, que passaram do plugin da ficha para a biblioteca na tarefa 1.2. */
            private const ARQUIVOS_QUE_SAIRAM = [
                '/system/prometheusficha/src/Evento' => [
                    'AbaDaFicha.php', 'AbasDaFichaEvent.php', 'OuveAbasDaFicha.php',
                    'OuveRequisitosDaTransicao.php', 'RequisitoDaTransicao.php', 'RequisitosDaTransicaoEvent.php',
                ],
            ];

            /** Aviso de cada passo que falhou. */
            private const ERRO_DO_PASSO = [
                'saida'    => 'PKG_PROMETHEUS_ERRO_DESINSTALAR',
                'arquivos' => 'PKG_PROMETHEUS_ERRO_ARQUIVOS_ANTIGOS',
                'preparo'  => 'PKG_PROMETHEUS_ERRO_PREPARAR_EXTENSAO',
                'grupos'   => 'PKG_PROMETHEUS_ERRO_GRUPOS',
                'acl'      => 'PKG_PROMETHEUS_ERRO_ACL',
                'perfis'   => 'PKG_PROMETHEUS_ERRO_PERFIS_NAS_OPCOES',
                'opcoes'   => 'PKG_PROMETHEUS_ERRO_OPCOES',
                'menu'     => 'PKG_PROMETHEUS_ERRO_MENU',
                'tema'     => 'PKG_PROMETHEUS_ERRO_TEMA',
                'semente'  => 'PKG_PROMETHEUS_ERRO_SEMENTE',
                'registro' => 'PKG_PROMETHEUS_ERRO_REGISTRO',
            ];

            /** @var list<string>  Extensões do pacote que já existiam antes desta instalação, "tipo/grupo/elemento". */
            private array $jaExistiam = [];

            private InstallerAdapter $adaptador;

            public function install(InstallerAdapter $adapter): bool
            {
                return true;
            }

            public function update(InstallerAdapter $adapter): bool
            {
                return true;
            }

            /** Devolve a administração ao Atum e tira o módulo do menu; grupos e permissões ficam (há usuários). */
            public function uninstall(InstallerAdapter $adapter): bool
            {
                $this->adaptador = $adapter;

                // Sem a biblioteca (ou com ela quebrada), os dois passos vão para o aviso; a desinstalação segue.
                try {
                    $falhas = (new PassosDaDesinstalacao($this->db()))->executar(self::TEMA, self::MENU['preset']);
                } catch (\Throwable) {
                    $falhas = [['tema', self::TEMA], ['menu', self::MENU['preset']]];
                }

                foreach ($falhas as [$passo, $item]) {
                    $this->avisar('warning', self::ERRO_DO_PASSO[$passo], $item);
                }

                return true;
            }

            public function preflight(string $type, InstallerAdapter $adapter): bool
            {
                $this->adaptador = $adapter;

                if ($type === 'uninstall') {
                    return true;
                }

                if (
                    version_compare(PHP_VERSION, self::MINIMO_PHP, '<')
                    || version_compare(JVERSION, self::MINIMO_JOOMLA, '<')
                ) {
                    $this->avisar('error', 'PKG_PROMETHEUS_REQUISITO_MINIMO', self::MINIMO_PHP, self::MINIMO_JOOMLA);

                    return false;
                }

                $this->jaExistiam = array_keys(array_filter(
                    $this->extensoesDoPacote(),
                    static fn (Extension $extensao): bool => (bool) $extensao->extension_id
                ));

                return true;
            }

            /**
             * Nunca aborta (ADR 0012): cada passo que falha avisa e a instalação seguinte tenta de novo. O que só se
             * faz uma vez fica no RegistroDaInstalacao, para a atualização não refazer o que o Administrador mudou.
             */
            public function postflight(string $type, InstallerAdapter $adapter): bool
            {
                $this->adaptador = $adapter;

                if (!\in_array($type, ['install', 'update'], true)) {
                    return true;
                }

                $this->registrarBiblioteca();
                $registro = new RegistroDaInstalacao($this->db(), 'pkg_prometheus');
                $passos   = new PassosDaInstalacao($this->db(), $this->semente(), $registro);
                $passos->executar($this->extensoesDoPacote(), $this->jaExistiam);

                foreach ($passos->falhas as [$passo, $item]) {
                    $this->avisar('warning', self::ERRO_DO_PASSO[$passo], $item);
                }

                if ($passos->fusoDoSite !== null) {
                    $this->avisar('warning', 'PKG_PROMETHEUS_AVISO_FUSO', $passos->fusoDoSite);
                }

                return true;
            }

            /**
             * @return  array{grupos: array<string, array{titulo: string, pai: int|string}>,
             *                acl: array<string, array<string, list<string>>>, perfis: array<string, string>,
             *                menu: array{componente: string, preset: string, titulo: string}, estilo: string,
             *                protegidos: list<string>, sairam: list<array{0: string, 1: string}>,
             *                arquivos: array<string, list<string>>}
             */
            private function semente(): array
            {
                $idioma   = $this->idioma();
                $arquivos = [];

                foreach (self::ARQUIVOS_QUE_SAIRAM as $pasta => $nomes) {
                    $arquivos[JPATH_PLUGINS . $pasta] = $nomes;
                }

                return [
                    'grupos'     => array_map(
                        static fn (array $grupo): array => ['titulo' => $idioma->_($grupo['titulo'])] + $grupo,
                        self::GRUPOS
                    ),
                    'acl'        => self::ACL,
                    'perfis'     => self::PERFIS,
                    'menu'       => self::MENU + ['titulo' => $idioma->_('PKG_PROMETHEUS_MENU')],
                    'estilo'     => $idioma->_('PKG_PROMETHEUS_ESTILO'),
                    'protegidos' => self::PROTEGIDOS,
                    'sairam'     => self::SAIRAM,
                    'arquivos'   => $arquivos,
                ];
            }

            /**
             * As extensões que o manifesto do pacote lista, como estão em #__extensions. Sem a biblioteca: no
             * preflight de uma instalação nova ela ainda não existe.
             *
             * @return  array<string, Extension>  Por "tipo/grupo/elemento"; vazias as que não existem.
             */
            private function extensoesDoPacote(): array
            {
                $extensoes = [];

                foreach ($this->adaptador->getManifest()->files->file as $arquivo) {
                    $chave  = $arquivo['type'] . '/' . $arquivo['group'] . '/' . $arquivo['id'];
                    $tabela = new Extension($this->db());
                    $tabela->load(['type' => (string) $arquivo['type'], 'folder' => (string) $arquivo['group'],
                        'element' => (string) $arquivo['id']]);
                    $extensoes[$chave] = $tabela;
                }

                return $extensoes;
            }

            /**
             * A biblioteca instalada nesta mesma requisição: o mapa de namespaces do Joomla foi lido no início dela.
             */
            private function registrarBiblioteca(): void
            {
                $carregador = include JPATH_LIBRARIES . '/vendor/autoload.php';
                $carregador->setPsr4('Prometheus\\Biblioteca\\', JPATH_LIBRARIES . '/prometheus/src');
            }

            private function db(): DatabaseInterface
            {
                return Factory::getContainer()->get(DatabaseInterface::class);
            }

            /**
             * O idioma de quem instala, com o do pacote; sem ele (a CLI e a instalação nova falam en-GB), o pt-BR,
             * idioma de queda do Prometheus (RF-I18N-003): os títulos dos grupos são dados, gravados uma vez só.
             * Durante a instalação o idioma do pacote só está no zip; na desinstalação, no site.
             */
            private function idioma(): Language
            {
                $idioma = Factory::getApplication()->getLanguage();

                if (!$this->carregarIdioma($idioma)) {
                    $idioma = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage('pt-BR');
                    $this->carregarIdioma($idioma);
                }

                return $idioma;
            }

            private function carregarIdioma(Language $idioma): bool
            {
                $fonte = (string) $this->adaptador->getParent()->getPath('source');

                return $idioma->load('pkg_prometheus.sys', $fonte) || $idioma->load('pkg_prometheus.sys', JPATH_SITE);
            }

            private function avisar(string $tipo, string $chave, string ...$valores): void
            {
                $mensagem = vsprintf($this->idioma()->_($chave), $valores);
                Factory::getApplication()->enqueueMessage($mensagem, $tipo);
            }
        });
    }
};
