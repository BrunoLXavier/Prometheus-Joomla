<?php

namespace Prometheus\Plugin\Content\Auditoria\Extension;

use Joomla\CMS\Event\Model\AfterSaveEvent;
use Joomla\CMS\Event\Model\BeforeSaveEvent;
use Joomla\CMS\Event\Table\AbstractEvent as EventoDaTabela;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Table\Asset;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Event\EventInterface;
use Joomla\Event\SubscriberInterface;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Trilha das gravações que passam pelo MVC do Joomla (RD-05, RD-12, RS-08): lê o registro antes de gravar e grava o
 * evento com antes e depois pelo serviço do com_prometheus_auditoria, que guarda só o que mudou. Escuta:
 * - a gravação dos registros do Prometheus (contexto com_prometheus_*), criação ou alteração;
 * - a gravação de um grupo de usuários e das regras da ACL de um ativo, como mudança de permissão (RF-ACL-003);
 * - o desbloqueio, pelo check-in nativo da lista ou pelo check-in global, de registro do Prometheus aberto por outra
 *   pessoa (RF-BAS-006).
 * Inativar, reativar, excluir definitivamente, agendar vigência e encerrar bloqueio pela tela dos Bloqueios ativos
 * gravam pelos casos de uso, que auditam eles mesmos e não passam por estes eventos: nada entra duas vezes.
 */
final class Auditoria extends CMSPlugin implements SubscriberInterface
{
    use DatabaseAwareTrait;

    private const PREFIXO        = 'com_prometheus_';
    private const PREFIXO_TABELA = '#__prometheus_';
    private const GRUPO          = 'com_users.group';

    /**
     * Colunas do grupo que contam como permissão; lft e rgt são da árvore e mudam sozinhas.
     */
    private const COLUNAS_DO_GRUPO = ['title', 'parent_id'];

    protected $autoloadLanguage = true;

    /**
     * Estado lido antes de cada gravação em curso, até o evento de depois.
     *
     * @var array<string, array<string, mixed>>
     */
    private array $antes = [];

    private ?Trilha $trilha = null;

    private ?CheckinGlobal $checkinGlobal = null;

    /**
     * @return  array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onContentBeforeSave'   => 'antesDeGravar',
            'onContentAfterSave'    => 'depoisDeGravar',
            'onUserBeforeSaveGroup' => 'antesDoGrupo',
            'onUserAfterSaveGroup'  => 'depoisDoGrupo',
            'onTableBeforeStore'    => 'antesDasRegras',
            'onTableAfterStore'     => 'depoisDasRegras',
            'onTableBeforeCheckin'  => 'antesDoDesbloqueio',
            'onTableAfterCheckin'   => 'depoisDoDesbloqueio',
            'onAfterRoute'          => 'antesDoCheckinGlobal',
            'onAfterCheckin'        => 'depoisDoCheckinGlobal',
        ];
    }

    public function antesDeGravar(BeforeSaveEvent $event): void
    {
        $tabela = $event->getItem();

        if (str_starts_with($event->getContext(), self::PREFIXO) && $tabela instanceof Table && !$event->getIsNew()) {
            $linha = $this->trilha()->linha($tabela, $this->id($tabela));

            if ($linha !== null) {
                $this->antes[$event->getContext() . ':' . $this->id($tabela)] = $linha;
            }
        }
    }

    public function depoisDeGravar(AfterSaveEvent $event): void
    {
        $contexto = $event->getContext();
        $tabela   = $event->getItem();

        if (!str_starts_with($contexto, self::PREFIXO) || !$tabela instanceof Table) {
            return;
        }

        $id    = $this->id($tabela);
        $chave = $contexto . ':' . $id;
        $antes = $event->getIsNew() ? [] : ($this->antes[$chave] ?? null);
        unset($this->antes[$chave]);
        $acao  = $event->getIsNew() ? AcaoAuditada::CRIACAO : AcaoAuditada::ALTERACAO;

        // Sem o antes, a alteração pareceria um registro todo novo: fica no log, não na trilha.
        if ($antes === null) {
            $this->trilha()->semAntes($chave);

            return;
        }

        $this->trilha()->registrar(
            (new EventoDeAuditoria($contexto, $id, $acao, $this->usuario()))
                ->comValores($antes, $this->trilha()->linha($tabela, $id) ?? [])
        );
    }

    public function antesDoGrupo(BeforeSaveEvent $event): void
    {
        $grupo = $event->getItem();

        if ($grupo instanceof Table && !$event->getIsNew()) {
            $this->antes[self::GRUPO . ':' . $this->id($grupo)] = $this->doGrupo(
                $this->trilha()->linha($grupo, $this->id($grupo))
            );
        }
    }

    public function depoisDoGrupo(AfterSaveEvent $event): void
    {
        $grupo = $event->getItem();

        if (!$grupo instanceof Table) {
            return;
        }

        $id    = $this->id($grupo);
        $chave = self::GRUPO . ':' . $id;
        $antes = $event->getIsNew() ? [] : ($this->antes[$chave] ?? null);
        unset($this->antes[$chave]);

        if ($antes === null) {
            $this->trilha()->semAntes($chave);

            return;
        }

        $this->trilha()->registrar(
            (new EventoDeAuditoria(self::GRUPO, $id, AcaoAuditada::PERMISSAO, $this->usuario()))
                ->comValores($antes, $this->doGrupo($this->trilha()->linha($grupo, $id)))
        );
    }

    /**
     * As regras da ACL ficam no ativo (#__assets); toda tela que as grava (Opções de um componente, Configuração
     * Global, permissão de um item, a gravação imediata da aba Permissões) passa pelo store() do Asset.
     */
    public function antesDasRegras(EventoDaTabela $event): void
    {
        $ativo = $event->getArgument('subject');

        if ($ativo instanceof Asset) {
            $linha = (int) $ativo->id ? $this->trilha()->linha($ativo, (int) $ativo->id) : null;
            $this->antes['ativo:' . $ativo->name] = ['rules' => (string) ($linha['rules'] ?? '{}')];
        }
    }

    public function depoisDasRegras(EventoDaTabela $event): void
    {
        $ativo = $event->getArgument('subject');
        $chave = $ativo instanceof Asset ? 'ativo:' . $ativo->name : '';

        if (!isset($this->antes[$chave]) || !$event->getArgument('result')) {
            unset($this->antes[$chave]);

            return;
        }

        $antes = (string) $this->antes[$chave]['rules'];
        unset($this->antes[$chave]);
        [$contexto, $id] = RegrasDaAcl::registro((string) $ativo->name, (int) $ativo->id);

        $this->trilha()->registrar(
            (new EventoDeAuditoria($contexto, $id, AcaoAuditada::PERMISSAO, $this->usuario()))
                ->comValores(RegrasDaAcl::achatar($antes), RegrasDaAcl::achatar((string) $ativo->rules))
        );
    }

    /**
     * Desbloqueio pelo check-in nativo (botão Desbloquear da lista): só conta o registro aberto por outra pessoa.
     */
    public function antesDoDesbloqueio(EventoDaTabela $event): void
    {
        $tabela = $event->getArgument('subject');
        $id     = $tabela instanceof Table ? $this->idDoCheckin($tabela, $event->getArgument('pk')) : 0;

        if ($id === 0 || !str_starts_with($tabela->getTableName(), self::PREFIXO_TABELA)) {
            return;
        }

        $linha = $this->trilha()->linha($tabela, $id);
        $dono  = (int) ($linha['checked_out'] ?? 0);

        if ($dono !== 0 && $dono !== $this->usuario()) {
            $this->antes['checkin:' . $tabela->getTableName() . ':' . $id] = [
                'em_edicao_por' => $dono,
                'desde'         => $linha['checked_out_time'] ?? null,
            ];
        }
    }

    public function depoisDoDesbloqueio(EventoDaTabela $event): void
    {
        $tabela = $event->getArgument('subject');
        $id     = $tabela instanceof Table ? $this->idDoCheckin($tabela, $event->getArgument('pk')) : 0;
        $chave  = $id !== 0 ? 'checkin:' . $tabela->getTableName() . ':' . $id : '';

        if (!isset($this->antes[$chave])) {
            return;
        }

        $antes = $this->antes[$chave];
        unset($this->antes[$chave]);
        $contexto = $this->trilha()->contextoDaTabela($tabela->getTableName());

        if ($contexto !== null) {
            $this->trilha()->registrar(
                (new EventoDeAuditoria($contexto, $id, AcaoAuditada::ENCERRAMENTO_DE_BLOQUEIO, $this->usuario()))
                    ->comValores($antes, ['em_edicao_por' => null, 'desde' => null])
            );
        }
    }

    /**
     * O check-in global solta a tabela inteira e só diz o nome dela depois: os presos são lidos ao chegar ao
     * com_checkin (ver CheckinGlobal).
     */
    public function antesDoCheckinGlobal(): void
    {
        $app     = $this->getApplication();
        $entrada = $app->getInput();

        if (
            $app->isClient('administrator')
            && $entrada->getCmd('option') === 'com_checkin'
            && \in_array($entrada->getCmd('task'), ['checkin', 'display.checkin'], true)
        ) {
            $this->checkinGlobal()->lerAntes((array) $entrada->get('cid', [], 'string'), $this->usuario());
        }
    }

    public function depoisDoCheckinGlobal(EventInterface $event): void
    {
        $tabela = $event->getArgument('subject');

        if (\is_string($tabela)) {
            $this->checkinGlobal()->registrar($tabela, $this->usuario());
        }
    }

    /**
     * @param   array<string, mixed>|null  $linha  O grupo como está no banco.
     *
     * @return  array<string, mixed>
     */
    private function doGrupo(?array $linha): array
    {
        return $linha === null ? [] : array_intersect_key($linha, array_flip(self::COLUNAS_DO_GRUPO));
    }

    private function id(Table $tabela): int
    {
        return (int) $tabela->{$tabela->getKeyName()};
    }

    private function idDoCheckin(Table $tabela, mixed $pk): int
    {
        return is_scalar($pk) && $pk !== '' ? (int) $pk : $this->id($tabela);
    }

    private function usuario(): int
    {
        return (int) $this->getApplication()->getIdentity()?->id;
    }

    private function trilha(): Trilha
    {
        return $this->trilha ??= new Trilha($this->getApplication(), $this->getDatabase());
    }

    private function checkinGlobal(): CheckinGlobal
    {
        return $this->checkinGlobal ??= new CheckinGlobal($this->getDatabase(), $this->trilha());
    }
}
