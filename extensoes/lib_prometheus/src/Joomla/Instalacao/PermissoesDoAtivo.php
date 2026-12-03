<?php

namespace Prometheus\Biblioteca\Joomla\Instalacao;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Access\Rules;
use Joomla\CMS\Table\Asset;
use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Concede ações da ACL a grupos no ativo de um componente (ou na raiz, "root.1"), pela tabela Asset do núcleo, como a
 * aba Permissões faria. Só acrescenta: negação explícita que já esteja lá continua valendo.
 */
final class PermissoesDoAtivo
{
    public const RAIZ = 'root.1';

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function existe(string $ativo): bool
    {
        return (bool) (new Asset($this->db))->loadByName($ativo);
    }

    /**
     * @param   array<string, list<int>>  $gruposPorAcao  Ação => ids dos grupos que a recebem.
     *
     * @throws  \RuntimeException  Ativo inexistente ou que não gravou.
     */
    public function conceder(string $ativo, array $gruposPorAcao): void
    {
        $tabela = new Asset($this->db);

        if (!$tabela->loadByName($ativo)) {
            throw new \RuntimeException($ativo);
        }

        $regras = new Rules((string) $tabela->rules);

        foreach ($gruposPorAcao as $acao => $grupos) {
            $regras->mergeAction($acao, array_fill_keys($grupos, 1));
        }

        $tabela->rules = (string) $regras;

        if (!$tabela->store()) {
            throw new \RuntimeException($ativo);
        }
    }

    /**
     * @return  list<string>  As ações da seção "component" do access.xml do componente instalado (vazio sem ele).
     */
    public static function acoesDoComponente(string $componente): array
    {
        $acoes = Access::getActionsFromFile(JPATH_ADMINISTRATOR . '/components/' . $componente . '/access.xml');

        return array_values(array_map(static fn (object $acao): string => (string) $acao->name, $acoes ?: []));
    }
}
