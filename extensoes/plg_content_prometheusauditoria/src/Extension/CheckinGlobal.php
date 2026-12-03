<?php

namespace Prometheus\Plugin\Content\Auditoria\Extension;

use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Check-in global (Sistema > Check-in global) das tabelas do Prometheus (RF-BAS-006). O com_checkin solta todos os
 * check-outs de uma tabela com um UPDATE só e o onAfterCheckin traz apenas o nome dela: por isso os registros presos
 * são lidos antes, quando a requisição chega ao com_checkin, e cada um aberto por outra pessoa vira um evento de
 * encerramento de bloqueio depois que a tabela foi solta. Se o check-in não acontece (token, permissão), o que foi
 * lido é descartado com a requisição.
 */
final class CheckinGlobal
{
    /**
     * Registros presos por tabela (#__prometheus_...), lidos antes do check-in.
     *
     * @var array<string, list<array{id: int, em_edicao_por: int, desde: string|null}>>
     */
    private array $presos = [];

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly Trilha $trilha
    ) {
    }

    /**
     * @param   list<string>  $tabelas  Tabelas marcadas no com_checkin, com o prefixo real do banco.
     * @param   int           $usuario  Quem faz o check-in: o que ele mesmo tinha aberto não é encerramento.
     */
    public function lerAntes(array $tabelas, int $usuario): void
    {
        $prefixo = $this->db->getPrefix() . 'prometheus_';

        foreach ($tabelas as $real) {
            if (!str_starts_with((string) $real, $prefixo)) {
                continue;
            }

            $tabela = '#__' . substr((string) $real, \strlen($this->db->getPrefix()));

            if (!\array_key_exists('checked_out', $this->db->getTableColumns($tabela))) {
                continue;
            }

            $this->presos[$tabela] = $this->presosEm($tabela, $usuario);
        }
    }

    /**
     * @param   string  $real     Tabela solta, como o onAfterCheckin a traz (prefixo real).
     * @param   int     $usuario  Quem fez o check-in.
     */
    public function registrar(string $real, int $usuario): void
    {
        $tabela = '#__' . substr($real, \strlen($this->db->getPrefix()));
        $presos = $this->presos[$tabela] ?? [];
        unset($this->presos[$tabela]);
        $contexto = $presos === [] ? null : $this->trilha->contextoDaTabela($tabela);

        foreach ($contexto === null ? [] : $presos as $preso) {
            $this->trilha->registrar(
                (new EventoDeAuditoria($contexto, $preso['id'], AcaoAuditada::ENCERRAMENTO_DE_BLOQUEIO, $usuario))
                    ->comValores(
                        ['em_edicao_por' => $preso['em_edicao_por'], 'desde' => $preso['desde']],
                        ['em_edicao_por' => null, 'desde' => null]
                    )
            );
        }
    }

    /**
     * @return  list<array{id: int, em_edicao_por: int, desde: string|null}>
     */
    private function presosEm(string $tabela, int $usuario): array
    {
        $db     = $this->db;
        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'checked_out', 'checked_out_time']))
                ->from($db->quoteName($tabela))
                ->where($db->quoteName('checked_out') . ' > 0')
        )->loadAssocList();

        $presos = [];

        foreach ($linhas as $linha) {
            if ((int) $linha['checked_out'] !== $usuario) {
                $presos[] = [
                    'id'            => (int) $linha['id'],
                    'em_edicao_por' => (int) $linha['checked_out'],
                    'desde'         => $linha['checked_out_time'] !== null ? (string) $linha['checked_out_time'] : null,
                ];
            }
        }

        return $presos;
    }
}
