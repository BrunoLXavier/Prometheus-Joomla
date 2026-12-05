<?php

namespace Prometheus\Plugin\User\Grupos\Extension;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Event\Model\AfterCleanCacheEvent;
use Joomla\CMS\Event\Table\BeforeStoreEvent;
use Joomla\CMS\Event\User\AfterSaveEvent;
use Joomla\CMS\Event\User\BeforeSaveEvent;
use Joomla\CMS\Event\User\UserGroupAfterDeleteEvent;
use Joomla\CMS\Event\User\UserGroupBeforeDeleteEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Table\Asset;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\SubscriberInterface;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os grupos dos perfis (ADR 0004, RF-ADM-006, 009, 011; RF-ACL-001):
 * - recusa excluir os grupos Administrador, Coordenação e Empresa / Parceiro convidado (os escolhidos nas Opções do
 *   com_prometheus_configuracao) e grupo com usuário, listando os usuários;
 * - grava na trilha, como exclusão definitiva, cada grupo excluído (o escolhido e os de baixo dele);
 * - recusa gravar regra da ACL que dê prometheus.excluir_definitivo, prometheus.anonimizar, prometheus.conta_ligar ou o
 *   core.admin do com_privacy a outro grupo que não o Administrador (os Super Users seguem o núcleo no com_privacy);
 * - grava na trilha, como mudança de permissão, a entrada e a saída de um usuário dos grupos.
 * O plugin de sistema da ficha o carrega em toda requisição: a gravação da ACL pelo AJAX das permissões e o lote de
 * usuários não carregam os plugins de usuário.
 */
final class Grupos extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    private const CONFIGURACAO = 'com_prometheus_configuracao';

    /**
     * As ações que só o Administrador recebe, com a chave da recusa: a exclusão definitiva (RD-14, RF-ACL-001), a
     * anonimização do contato (RD-04, especificação da entrega 2) e a conta de acesso do colaborador (manual 7.2.16).
     */
    private const SO_DO_ADMINISTRADOR = [
        'prometheus.excluir_definitivo' => 'PLG_USER_PROMETHEUSGRUPOS_EXCLUSAO_SO_ADMINISTRADOR',
        'prometheus.anonimizar'         => 'PLG_USER_PROMETHEUSGRUPOS_ANONIMIZAR_SO_ADMINISTRADOR',
        'prometheus.conta_ligar'        => 'PLG_USER_PROMETHEUSGRUPOS_CONTA_SO_ADMINISTRADOR',
    ];

    /**
     * O core.admin do com_privacy, que abre os pedidos de privacidade e também as Opções e as Permissões do componente:
     * o pacote o dá ao Administrador, e outro grupo não o recebe (decisão 5A, especificação da entrega 2).
     */
    private const SO_DO_ADMINISTRADOR_NO_ATIVO = [
        'com_privacy' => ['core.admin' => 'PLG_USER_PROMETHEUSGRUPOS_PRIVACIDADE_SO_ADMINISTRADOR'],
    ];

    protected $autoloadLanguage = true;

    private ?GruposDoUsuario $gruposDoUsuario = null;

    private ?ExclusaoDosGrupos $exclusaoDosGrupos = null;

    private ?TrilhaDosGrupos $trilha = null;

    /**
     * @return  array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onUserBeforeDeleteGroup' => 'antesDeExcluirGrupo',
            'onUserAfterDeleteGroup'  => 'depoisDeExcluirGrupo',
            'onTableBeforeStore'      => 'antesDeGravarRegras',
            'onUserBeforeSave'        => 'antesDeGravarUsuario',
            'onUserAfterSave'         => 'depoisDeGravarUsuario',
            'onAfterRoute'            => 'antesDoLote',
            'onContentCleanCache'     => 'depoisDoLote',
        ];
    }

    /**
     * O núcleo exclui o grupo com os grupos abaixo dele: a recusa confere a árvore inteira.
     */
    public function antesDeExcluirGrupo(UserGroupBeforeDeleteEvent $event): void
    {
        $grupo    = (int) ($event->getItem()->id ?? 0);
        $protecao = new ProtecaoDosGrupos($this->getDatabase());
        $recusa   = $protecao->recusa($grupo, $this->perfis());

        if ($recusa !== null) {
            $this->getApplication()->enqueueMessage($recusa, 'error');
            $event->addResult(false);

            return;
        }

        $this->exclusaoDosGrupos()->lerAntes($grupo, $protecao->arvore($grupo));
    }

    /**
     * O plugin de conteúdo da auditoria grava a criação e a alteração do grupo, não a exclusão: ela fica aqui.
     */
    public function depoisDeExcluirGrupo(UserGroupAfterDeleteEvent $event): void
    {
        $this->exclusaoDosGrupos()->registrar((int) ($event->getItem()->id ?? 0));
    }

    /**
     * Toda tela que grava a ACL (Opções do componente, Configuração Global, a gravação imediata da aba Permissões, a
     * permissão de um item) passa pelo store() do Asset, que não aceita recusa pelo evento: a exceção chega a quem
     * gravou como erro, e nada se grava.
     *
     * @throws  \RuntimeException  A regra concede a outro grupo uma ação só do Administrador.
     */
    public function antesDeGravarRegras(BeforeStoreEvent $event): void
    {
        $ativo = $event->getArgument('subject');

        if (!$ativo instanceof Asset) {
            return;
        }

        $regras = json_decode((string) $ativo->rules, true);
        $recusa = \is_array($regras) ? $this->recusaDasRegras($regras, (string) $ativo->name) : null;

        if ($recusa === null) {
            return;
        }

        $motivo = Text::_($recusa);

        // O botão Salvar das Opções (com_config, ComponentController::save() na 6.2.2) perde a mensagem da exceção
        // (Text::_ no lugar de Text::sprintf): ali o motivo vai também para a fila, senão a tela só diz "Error: %s". O
        // despacho do controlador já trocou "component.apply" por "apply" na entrada quando o Asset é gravado.
        if ($this->salvarOpcoes()) {
            $this->getApplication()->enqueueMessage($motivo, 'error');
        }

        throw new \RuntimeException($motivo);
    }

    /**
     * @param   array<string, mixed>  $regras  Ação => grupo => 1 (concedida) ou 0 (negada).
     * @param   string                $ativo   O ativo das regras (com_prometheus_contatos, com_privacy...).
     *
     * @return  string|null  A chave da recusa da primeira ação só do Administrador concedida a outro grupo; null se
     *                       nenhuma.
     */
    private function recusaDasRegras(array $regras, string $ativo): ?string
    {
        $administrador = $this->perfis()['administrador'] ?? 0;
        $doAtivo       = self::SO_DO_ADMINISTRADOR_NO_ATIVO[$ativo] ?? [];

        foreach (self::SO_DO_ADMINISTRADOR + $doAtivo as $acao => $recusa) {
            $concedidos = $this->concedidos((array) ($regras[$acao] ?? []), isset($doAtivo[$acao]));
            $outros     = array_diff($concedidos, [$administrador]);

            if ($concedidos !== [] && ($administrador === 0 || $outros !== [])) {
                return $recusa;
            }
        }

        return null;
    }

    /**
     * @param   array<int|string, mixed>  $grupos           Grupo => 1 (concedida) ou 0 (negada).
     * @param   bool                      $semSuperUsuario  Tira os grupos com core.admin global (Super Users), que o
     *                                                      núcleo trata como sempre trata.
     *
     * @return  list<int>  Os grupos a que a ação é concedida.
     */
    private function concedidos(array $grupos, bool $semSuperUsuario): array
    {
        $concedidos = array_map(
            'intval',
            array_keys(array_filter($grupos, static fn ($valor): bool => (int) $valor === 1))
        );

        return array_values(array_filter(
            $concedidos,
            static fn (int $grupo): bool => !$semSuperUsuario || !Access::checkGroup($grupo, 'core.admin')
        ));
    }

    public function antesDeGravarUsuario(BeforeSaveEvent $event): void
    {
        $this->gruposDoUsuario()->lerAntes((int) ($event->getUser()['id'] ?? 0));
    }

    public function depoisDeGravarUsuario(AfterSaveEvent $event): void
    {
        if ($event->getSavingResult()) {
            $this->gruposDoUsuario()->registrar((int) ($event->getUser()['id'] ?? 0), $event->getIsNew());
        }
    }

    /**
     * O lote da lista de Usuários (adicionar, tirar ou definir o grupo) grava a ligação direto no banco, sem evento de
     * usuário: os grupos de cada usuário marcado são lidos antes, e comparados quando o modelo limpa o cache.
     */
    public function antesDoLote(): void
    {
        $app     = $this->getApplication();
        $entrada = $app->getInput();

        if (
            $app->isClient('administrator')
            && $entrada->getCmd('option') === 'com_users'
            && $entrada->getCmd('task') === 'user.batch'
        ) {
            foreach ((array) $entrada->post->get('cid', [], 'int') as $usuario) {
                $this->gruposDoUsuario()->lerAntes((int) $usuario);
            }
        }
    }

    public function depoisDoLote(AfterCleanCacheEvent $event): void
    {
        if ($event->getDefaultGroup() === 'com_users') {
            $this->gruposDoUsuario()->registrarLidos();
        }
    }

    /**
     * @return  array{administrador: int, coordenacao: int, empresa: int}|null  Os grupos dos perfis; null se o
     *          com_prometheus_configuracao não responde (quem usa recusa: falha fechada).
     */
    private function perfis(): ?array
    {
        try {
            $configuracao = $this->getApplication()->bootComponent(self::CONFIGURACAO);
        } catch (\Throwable) {
            return null;
        }

        return $configuracao instanceof ConfiguracaoService ? $configuracao->gruposDosPerfis() : null;
    }

    private function salvarOpcoes(): bool
    {
        $entrada = $this->getApplication()->getInput();

        return $entrada->getCmd('option') === 'com_config'
            && \in_array($entrada->getCmd('task'), ['component.apply', 'component.save', 'apply', 'save'], true);
    }

    private function gruposDoUsuario(): GruposDoUsuario
    {
        return $this->gruposDoUsuario ??= new GruposDoUsuario($this->trilha(), $this->getDatabase());
    }

    private function exclusaoDosGrupos(): ExclusaoDosGrupos
    {
        return $this->exclusaoDosGrupos ??= new ExclusaoDosGrupos($this->trilha(), $this->getDatabase());
    }

    private function trilha(): TrilhaDosGrupos
    {
        return $this->trilha ??= new TrilhaDosGrupos($this->getApplication());
    }
}
