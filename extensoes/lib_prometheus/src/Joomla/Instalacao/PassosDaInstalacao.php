<?php

namespace Prometheus\Biblioteca\Joomla\Instalacao;

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Extension;
use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que o script do pacote faz depois de instalar ou atualizar (ADR 0012), na ordem: tira o que saiu do pacote, prepara
 * as extensões, cria uma vez só os grupos dos perfis, preenche os perfis nas Opções do componente dono do menu, cria
 * uma vez só a ACL (a exclusão definitiva vai ao grupo do Administrador das Opções), grava uma vez só as Opções de
 * componentes do núcleo (o mínimo da senha nas Opções de Usuários), cria uma vez só o módulo do menu, põe o template
 * que esta instalação criou como padrão da administração, chama a semente de cada componente (idempotente, em toda
 * instalação) e anota a data da instalação, que o menu do usuário mostra com a versão. Nada lança exceção (o
 * postflight nunca aborta): cada passo que falha fica em $falhas, sem marcar o registro, e a instalação seguinte tenta
 * de novo. À parte das falhas, $fusoDoSite guarda o fuso do site quando não é o do Prometheus, para o aviso.
 */
final class PassosDaInstalacao
{
    public const SAIDA    = 'saida';
    public const ARQUIVOS = 'arquivos';
    public const PREPARO  = 'preparo';
    public const GRUPOS   = 'grupos';
    public const ACL      = 'acl';
    public const PERFIS   = 'perfis';
    public const OPCOES   = 'opcoes';
    public const MENU     = 'menu';
    public const TEMA     = 'tema';
    public const SEMENTE  = 'semente';
    public const REGISTRO = 'registro';

    /**
     * Opções de componentes do núcleo, componente => campo => mínimo: a senha com pelo menos 12 caracteres (RS-02;
     * especificação da entrega 1, plg_user_prometheussenha).
     */
    public const OPCOES_DO_NUCLEO = ['com_users' => ['minimum_length' => 12]];

    /** O campo das Opções do componente dono do menu com o grupo do Administrador (RF-ADM-006). */
    public const CAMPO_DO_ADMINISTRADOR = 'grupo_administrador';

    /** As datas se exibem no horário de Brasília (AGENTS.md, seção 12); o Joomla as converte pelo fuso do site. */
    public const FUSO_DO_SITE = 'America/Sao_Paulo';

    /** @var list<array{0: string, 1: string}>  Passo e item que falharam. */
    public array $falhas = [];

    /** O fuso do site, quando não é FUSO_DO_SITE; null quando é. */
    public ?string $fusoDoSite = null;

    /** @var list<string>  Componentes cujas Opções continuam vazias porque os padrões não se gravaram. */
    private array $semPadroes = [];

    /**
     * @param   array{grupos: array<string, array{titulo: string, pai: int|string}>,
     *                acl: array<string, array<string, list<string>>>, perfis: array<string, string>,
     *                menu: array{componente: string, preset: string, titulo: string}, estilo: string,
     *                protegidos: list<string>, sairam: list<array{0: string, 1: string}>,
     *                arquivos: array<string, list<string>>}  $semente
     *          Títulos já traduzidos (estilo é o do template que esta instalação cria); perfis é campo das Opções =>
     *          código do grupo; protegidos e as chaves das extensões são "tipo/grupo/elemento"; arquivos são pastas
     *          (caminho absoluto) => nomes que saíram.
     */
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly array $semente,
        private readonly RegistroDaInstalacao $registro
    ) {
    }

    /**
     * @param   array<string, Extension>  $extensoes   As extensões do pacote (ExtensoesDoPacote).
     * @param   list<string>              $jaExistiam  As chaves das que existiam antes desta instalação.
     */
    public function executar(array $extensoes, array $jaExistiam): void
    {
        $this->tirarOQueSaiu();
        $this->prepararExtensoes($extensoes, $jaExistiam);

        $feito  = &$this->registro->feito;
        $grupos = new GruposDosPerfis($this->db);
        $this->tentar(self::GRUPOS, '', function () use ($grupos, &$feito): void {
            $feito['grupos'] = $grupos->garantir($this->semente['grupos'], $feito['grupos']);
        });

        foreach ($grupos->falhas as $codigo) {
            $this->falhas[] = [self::GRUPOS, $codigo];
        }

        $this->perfisNasOpcoes();
        $this->aplicarAcl();
        $this->opcoesDoNucleo();
        $menu = $this->semente['menu'];
        $this->tentar(self::MENU, $menu['preset'], function () use ($menu, &$feito): void {
            $feito['menu'] = $feito['menu'] || (new MenuDaAdministracao($this->db))
                ->garantir($menu['componente'], $menu['preset'], $menu['titulo']);
        });
        $this->ativarTemas($extensoes, $jaExistiam);
        $this->semear($extensoes);
        $feito['instalado_em'] = Factory::getDate()->toSql();
        $this->tentar(self::REGISTRO, '', fn () => $this->registro->gravar());
        $this->conferirFuso();
    }

    /**
     * Só avisa: a Configuração Global é do Administrador do site, e o instalador não a muda.
     */
    private function conferirFuso(): void
    {
        $fuso = (string) Factory::getApplication()->get('offset', 'UTC');

        $this->fusoDoSite = $fuso === self::FUSO_DO_SITE ? null : $fuso;
    }

    private function tirarOQueSaiu(): void
    {
        $saida = new ExtensoesQueSairam($this->db);

        foreach ($this->semente['sairam'] as [$tipo, $elemento]) {
            $pacoteId = $this->registro->pacoteId();
            $this->tentar(self::SAIDA, $elemento, fn () => $saida->desinstalar($pacoteId, $tipo, $elemento));
        }

        foreach ($this->semente['arquivos'] as $pasta => $arquivos) {
            $this->tentar(self::ARQUIVOS, $pasta, fn () => ExtensoesQueSairam::apagarArquivos($pasta, $arquivos));
        }
    }

    /**
     * Liga os plugins que esta instalação criou e grava os padrões das Opções nos componentes de Opções ainda vazias
     * (nunca gravadas, nem pelo Administrador; a falha se tenta de novo na instalação seguinte): o núcleo cria plugin
     * desligado, e desligado ele tira as regras do Prometheus em silêncio, e componente sem os padrões do config.xml,
     * com o fluxo de trabalho desligado (ADR 0012). Protege os plugins da regra das transições: o Gerenciador de
     * Extensões recusa desligá-los; a desinstalação do pacote, que confere a coluna locked, continua possível.
     *
     * @param   array<string, Extension>  $extensoes
     * @param   list<string>              $jaExistiam
     */
    private function prepararExtensoes(array $extensoes, array $jaExistiam): void
    {
        $opcoes = new OpcoesDoComponente($this->db);

        foreach ($extensoes as $chave => $extensao) {
            if (!$extensao->extension_id) {
                continue;
            }

            $nova = !\in_array($chave, $jaExistiam, true);

            if ($nova && $extensao->type === 'plugin') {
                $extensao->enabled = 1;
            }

            if (\in_array($chave, $this->semente['protegidos'], true)) {
                $extensao->protected = 1;
            }

            $this->tentar(self::PREPARO, $chave, fn () => $extensao->store() ?: throw new \RuntimeException($chave));

            if ($extensao->type === 'component') {
                $this->tentar(self::PREPARO, $chave, fn () => $opcoes->gravarPadroes($extensao));
            }

            if ($extensao->type === 'component' && OpcoesDoComponente::vazias($extensao)) {
                $this->semPadroes[] = (string) $extensao->element;
            }
        }
    }

    /**
     * Cada ativo e cada nível de acesso uma vez só: o que o Administrador mudar depois não se reaplica. A exclusão
     * definitiva vai ao grupo do Administrador escolhido nas Opções, que pode não ser o criado pelo pacote: o
     * plg_user_prometheusgrupos recusa concedê-la a outro.
     */
    private function aplicarAcl(): void
    {
        $acl   = new AclDosPerfis($this->db);
        $feito = &$this->registro->feito;
        $admin = (int) (new OpcoesDoComponente($this->db))
            ->valor($this->semente['menu']['componente'], self::CAMPO_DO_ADMINISTRADOR);

        foreach (array_diff_key($this->semente['acl'], array_flip($feito['acl'])) as $ativo => $regras) {
            $this->tentar(self::ACL, $ativo, function () use ($acl, $ativo, $regras, $admin, &$feito): void {
                if ($acl->aplicar($ativo, $regras, $feito['grupos'], $admin)) {
                    $feito['acl'][] = $ativo;
                }
            });
        }

        $niveis = new NiveisDeAcessoDosPerfis($this->db);

        foreach (NiveisDeAcessoDosPerfis::NIVEIS as $nivel => $codigos) {
            $chave = NiveisDeAcessoDosPerfis::REGISTRO . $nivel;

            if (\in_array($chave, $feito['acl'], true)) {
                continue;
            }

            $this->tentar(self::ACL, $chave, function () use ($niveis, $nivel, $codigos, $chave, &$feito): void {
                if ($niveis->incluir($nivel, $codigos, $feito['grupos'])) {
                    $feito['acl'][] = $chave;
                }
            });
        }
    }

    /**
     * Os perfis de que o código depende, nas Opções do componente dono do menu, nos campos ainda vazios e só com
     * grupo que existe (RF-ADM-006): não sobrescreve a escolha do Administrador nem ressuscita grupo apagado. Sem os
     * padrões gravados, espera a instalação seguinte (o aviso dos padrões já saiu).
     */
    private function perfisNasOpcoes(): void
    {
        $componente = $this->semente['menu']['componente'];

        if (\in_array($componente, $this->semPadroes, true)) {
            return;
        }

        $grupos  = new GruposDosPerfis($this->db);
        $ids     = array_intersect_key($this->registro->feito['grupos'], array_flip($this->semente['perfis']));
        $valores = [];

        foreach ($this->semente['perfis'] as $campo => $codigo) {
            if (isset($ids[$codigo]) && $grupos->existe($ids[$codigo])) {
                $valores[$campo] = (string) $ids[$codigo];
            }
        }

        $this->tentar(self::PERFIS, $componente, fn () => (new OpcoesDoComponente($this->db))
            ->preencherVazios($componente, $valores));
    }

    /**
     * Uma vez só por componente, para a atualização não desfazer o que o Administrador mudou depois: cada campo sobe
     * ao mínimo da semente, e o que já estava acima fica.
     */
    private function opcoesDoNucleo(): void
    {
        $opcoes = new OpcoesDoComponente($this->db);
        $feito  = &$this->registro->feito;

        foreach (array_diff_key(self::OPCOES_DO_NUCLEO, array_flip($feito['opcoes'])) as $componente => $minimos) {
            $this->tentar(self::OPCOES, $componente, function () use ($opcoes, $componente, $minimos, &$feito): void {
                $opcoes->elevarAoMinimo($componente, $minimos);
                $feito['opcoes'][] = $componente;
            });
        }
    }

    /**
     * O template que esta instalação criou vira o padrão da administração, com o título do estilo no idioma do
     * Prometheus (pela CLI o núcleo grava a chave crua); na atualização, fica o que o Administrador escolheu.
     *
     * @param   array<string, Extension>  $extensoes
     * @param   list<string>              $jaExistiam
     */
    private function ativarTemas(array $extensoes, array $jaExistiam): void
    {
        foreach ($extensoes as $chave => $extensao) {
            if ($extensao->type !== 'template' || \in_array($chave, $jaExistiam, true)) {
                continue;
            }

            $template = (string) $extensao->element;
            $tema     = new TemaDaAdministracao($this->db);
            $this->tentar(self::TEMA, $template, fn () => $tema->ativar($template, $this->semente['estilo'])
                ?: throw new \RuntimeException($template));
        }
    }

    /**
     * Em toda instalação: a semente de cada componente só cria o que falta (SementeDoComponente).
     *
     * @param   array<string, Extension>  $extensoes
     */
    private function semear(array $extensoes): void
    {
        foreach ($extensoes as $extensao) {
            $semear = fn () => SementesDosComponentes::semear($extensao);
            $this->tentar(self::SEMENTE, (string) $extensao->element, $semear);
        }
    }

    private function tentar(string $passo, string $item, callable $trabalho): void
    {
        try {
            $trabalho();
        } catch (\Throwable) {
            $this->falhas[] = [$passo, $item];
        }
    }
}
