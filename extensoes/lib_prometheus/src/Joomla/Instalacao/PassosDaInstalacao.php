<?php

namespace Prometheus\Biblioteca\Joomla\Instalacao;

use Joomla\CMS\Table\Extension;
use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que o script do pacote faz depois de instalar ou atualizar (ADR 0012), na ordem: tira o que saiu do pacote, prepara
 * as extensões, e, uma vez só, cria os grupos dos perfis, a ACL, os perfis nas Opções do componente dono do menu, o
 * módulo do menu e a semente de cada componente. Nada lança exceção (o postflight nunca aborta): cada passo que falha
 * fica em $falhas, sem marcar o registro, e a instalação seguinte tenta de novo.
 */
final class PassosDaInstalacao
{
    public const SAIDA    = 'saida';
    public const PREPARO  = 'preparo';
    public const GRUPOS   = 'grupos';
    public const ACL      = 'acl';
    public const PERFIS   = 'perfis';
    public const MENU     = 'menu';
    public const SEMENTE  = 'semente';
    public const REGISTRO = 'registro';

    /** @var list<array{0: string, 1: string}>  Passo e item que falharam. */
    public array $falhas = [];

    /**
     * @param   array{grupos: array<string, array{titulo: string, pai: int|string}>,
     *                acl: array<string, array<string, list<string>>>, perfis: array<string, string>,
     *                menu: array{componente: string, preset: string, titulo: string}, protegidos: list<string>,
     *                sairam: list<array{0: string, 1: string}>, arquivos: array<string, list<string>>}  $semente
     *          Títulos já traduzidos; perfis é campo das Opções => código do grupo; protegidos e as chaves das
     *          extensões são "tipo/grupo/elemento"; arquivos são pastas (caminho absoluto) => nomes que saíram.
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

        $feito = &$this->registro->feito;
        $this->tentar(self::GRUPOS, '', function () use (&$feito): void {
            $feito['grupos'] = (new GruposDosPerfis($this->db))->garantir($this->semente['grupos'], $feito['grupos']);
        });
        $this->aplicarAcl();
        $this->perfisNasOpcoes();
        $menu = $this->semente['menu'];
        $this->tentar(self::MENU, $menu['preset'], function () use ($menu, &$feito): void {
            $feito['menu'] = $feito['menu'] || (new MenuDaAdministracao($this->db))
                ->garantir($menu['componente'], $menu['preset'], $menu['titulo']);
        });
        $this->semear($extensoes);
        $this->tentar(self::REGISTRO, '', fn () => $this->registro->gravar());
    }

    private function tirarOQueSaiu(): void
    {
        $saida = new ExtensoesQueSairam($this->db);

        foreach ($this->semente['sairam'] as [$tipo, $elemento]) {
            $pacoteId = $this->registro->pacoteId();
            $this->tentar(self::SAIDA, $elemento, fn () => $saida->desinstalar($pacoteId, $tipo, $elemento));
        }

        foreach ($this->semente['arquivos'] as $pasta => $arquivos) {
            $this->tentar(self::SAIDA, $pasta, fn () => ExtensoesQueSairam::apagarArquivos($pasta, $arquivos));
        }
    }

    /**
     * Liga os plugins e grava os padrões das Opções só no que esta instalação criou: o núcleo cria plugin desligado,
     * e desligado ele tira as regras do Prometheus em silêncio, e componente sem os padrões do config.xml, com o fluxo
     * de trabalho desligado (ADR 0012). Protege os plugins da regra das transições: o Gerenciador de Extensões recusa
     * desligá-los; a desinstalação do pacote, que confere a coluna locked, continua possível.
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

            if ($nova && $extensao->type === 'component') {
                $this->tentar(self::PREPARO, $chave, fn () => $opcoes->gravarPadroes($extensao));
            }
        }
    }

    private function aplicarAcl(): void
    {
        $acl   = new AclDosPerfis($this->db);
        $feito = &$this->registro->feito;

        foreach (array_diff_key($this->semente['acl'], array_flip($feito['acl'])) as $ativo => $regras) {
            $this->tentar(self::ACL, $ativo, function () use ($acl, $ativo, $regras, &$feito): void {
                if ($acl->aplicar($ativo, $regras, $feito['grupos'])) {
                    $feito['acl'][] = $ativo;
                }
            });
        }
    }

    /**
     * Os perfis de que o código depende, nas Opções do componente dono do menu, onde ainda não foram escolhidos
     * (RF-ADM-006).
     */
    private function perfisNasOpcoes(): void
    {
        $grupos     = $this->registro->feito['grupos'];
        $componente = $this->semente['menu']['componente'];
        $ids        = array_map(
            static fn (string $codigo): string => (string) ($grupos[$codigo] ?? ''),
            $this->semente['perfis']
        );
        $this->tentar(self::PERFIS, $componente, fn () => (new OpcoesDoComponente($this->db))
            ->preencherVazios($componente, array_filter($ids)));
    }

    /**
     * @param   array<string, Extension>  $extensoes
     */
    private function semear(array $extensoes): void
    {
        $feito = &$this->registro->feito;

        foreach ($extensoes as $extensao) {
            $elemento = (string) $extensao->element;

            if (\in_array($elemento, $feito['sementes'], true)) {
                continue;
            }

            $this->tentar(self::SEMENTE, $elemento, function () use ($extensao, $elemento, &$feito): void {
                if (SementesDosComponentes::semear($extensao)) {
                    $feito['sementes'][] = $elemento;
                }
            });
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
