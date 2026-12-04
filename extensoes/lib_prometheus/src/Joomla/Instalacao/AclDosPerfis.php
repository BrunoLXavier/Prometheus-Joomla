<?php

namespace Prometheus\Biblioteca\Joomla\Instalacao;

use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A ACL que o pacote semeia, escrita com os códigos dos grupos dos perfis (GruposDosPerfis) em vez dos ids.
 */
final class AclDosPerfis
{
    /** Todas as ações do access.xml do componente. */
    public const TODAS = '*';

    /**
     * A ação que só o grupo do Administrador escolhido nas Opções recebe (RD-14, RF-ACL-001): o
     * plg_user_prometheusgrupos recusa gravá-la para outro grupo.
     */
    public const EXCLUIR_DEFINITIVO = 'prometheus.excluir_definitivo';

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @param   string                        $ativo   Nome do ativo: o componente ou PermissoesDoAtivo::RAIZ.
     * @param   array<string, list<string>>   $regras  Ação (ou TODAS) => códigos dos grupos.
     * @param   array<string, int>            $grupos  Código => id.
     * @param   int                           $administrador  O grupo do Administrador nas Opções; 0 se não há.
     *
     * @return  bool  Se aplicou; false se o ativo ainda não existe (o componente chega numa versão futura).
     *
     * @throws  \RuntimeException  Grupo sem id (a criação falhou), "todas" as ações de um access.xml ilegível ou sem
     *                             ações, exclusão definitiva sem o grupo do Administrador nas Opções, ou ativo que
     *                             não gravou.
     */
    public function aplicar(string $ativo, array $regras, array $grupos, int $administrador): bool
    {
        $permissoes = new PermissoesDoAtivo($this->db);

        if (!$permissoes->existe($ativo)) {
            return false;
        }

        $porAcao = [];

        foreach ($regras as $acao => $codigos) {
            $ids   = array_map(
                static fn (string $codigo): int => $grupos[$codigo] ?? throw new \RuntimeException($codigo),
                $codigos
            );
            $acoes = $acao === self::TODAS ? PermissoesDoAtivo::acoesDoComponente($ativo) : [$acao];

            if ($acoes === []) {
                throw new \RuntimeException($ativo);
            }

            foreach ($acoes as $cada) {
                $porAcao[$cada] = array_values(array_unique(array_merge($porAcao[$cada] ?? [], $ids)));
            }
        }

        if (isset($porAcao[self::EXCLUIR_DEFINITIVO])) {
            $porAcao[self::EXCLUIR_DEFINITIVO] = [
                $administrador ?: throw new \RuntimeException(self::EXCLUIR_DEFINITIVO),
            ];
        }

        $permissoes->conceder($ativo, $porAcao);

        return true;
    }
}
