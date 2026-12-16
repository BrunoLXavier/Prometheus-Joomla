<?php

namespace Prometheus\Component\Auditoria\Administrator\Extension;

use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Auditoria\MudancaDeStatus;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Serviço público da auditoria, que os plugins do Prometheus alcançam por bootComponent().
 */
interface AuditoriaService
{
    /**
     * Grava uma gravação vista de fora, com o registro inteiro antes e depois: só os campos que mudaram entram na
     * trilha, e nada entra se nada mudou (RD-12).
     */
    public function registrarMudanca(EventoDeAuditoria $completo): void;

    /**
     * @param   string  $tabela  Tabela com check-out (#__...).
     *
     * @return  string|null  O contexto dos registros dela, se é de um componente do Prometheus ligado.
     */
    public function contextoDaTabela(string $tabela): ?string;

    /**
     * @return  array<string, string>  Contexto => tabela com check-out, de todos os componentes do Prometheus ligados.
     */
    public function tabelasBloqueaveis(): array;

    /**
     * Grava uma transição feita no histórico de status (RN-73) e na trilha, como mudança de status. Quem chama é o
     * plg_workflow_prometheus, depois da transição.
     */
    public function registrarMudancaDeStatus(MudancaDeStatus $mudanca): void;

    /**
     * As transições já feitas de um registro, das mais antigas às mais novas (para a régua e as etapas de uma ficha).
     *
     * @return  list<array{de: int|null, para: int, usuario: int, criado: string}>  Estágios de saída e de chegada,
     *          quem fez e quando, em UTC (AAAA-MM-DD hh:mm:ss).
     */
    public function historicoDeStatus(string $contexto, int $registroId): array;

    /**
     * O evento mais novo de uma ação num registro (o aviso por e-mail mais recente, para a ficha dizer quando saiu).
     *
     * @param   string  $acao  Uma das constantes de AcaoAuditada.
     *
     * @return  array{criado: string, depois: array<string, mixed>}|null  Quando, em UTC (AAAA-MM-DD hh:mm:ss), e os
     *          valores depois; null sem nenhum.
     */
    public function ultimoEvento(string $contexto, int $registroId, string $acao): ?array;
}
