<?php

namespace Prometheus\Component\Auditoria\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Como a trilha nomeia ações, registros e componentes na tela e na exportação. Contexto desconhecido aparece como
 * está gravado (o código do contexto), nunca em branco.
 */
final class Rotulos
{
    /**
     * Fim do contexto de uma mudança de permissão (o componente do ativo: com_prometheus_regras.permissao).
     */
    public const PERMISSAO = '.permissao';

    /**
     * Contexto da gravação de um grupo de usuários (perfil), que a trilha guarda como mudança de permissão.
     */
    public const GRUPO = 'com_users.group';

    private const ACOES = [
        AcaoAuditada::CRIACAO                  => 'COM_PROMETHEUS_AUDITORIA_ACAO_CRIACAO',
        AcaoAuditada::ALTERACAO                => 'COM_PROMETHEUS_AUDITORIA_ACAO_ALTERACAO',
        AcaoAuditada::INATIVACAO               => 'COM_PROMETHEUS_AUDITORIA_ACAO_INATIVACAO',
        AcaoAuditada::REATIVACAO               => 'COM_PROMETHEUS_AUDITORIA_ACAO_REATIVACAO',
        AcaoAuditada::EXCLUSAO_DEFINITIVA      => 'COM_PROMETHEUS_AUDITORIA_ACAO_EXCLUSAO_DEFINITIVA',
        AcaoAuditada::ENCERRAMENTO_DE_BLOQUEIO => 'COM_PROMETHEUS_AUDITORIA_ACAO_ENCERRAMENTO_DE_BLOQUEIO',
        AcaoAuditada::MUDANCA_DE_STATUS        => 'COM_PROMETHEUS_AUDITORIA_ACAO_MUDANCA_DE_STATUS',
        AcaoAuditada::EXCECAO_DE_STATUS        => 'COM_PROMETHEUS_AUDITORIA_ACAO_EXCECAO_DE_STATUS',
        AcaoAuditada::PERMISSAO                => 'COM_PROMETHEUS_AUDITORIA_ACAO_PERMISSAO',
        AcaoAuditada::VIGENCIA                 => 'COM_PROMETHEUS_AUDITORIA_ACAO_VIGENCIA',
        AcaoAuditada::ANONIMIZACAO             => 'COM_PROMETHEUS_AUDITORIA_ACAO_ANONIMIZACAO',
        AcaoAuditada::ENTRADA_NA_FILA          => 'COM_PROMETHEUS_AUDITORIA_ACAO_ENTRADA_NA_FILA',
        AcaoAuditada::SAIDA_DA_FILA            => 'COM_PROMETHEUS_AUDITORIA_ACAO_SAIDA_DA_FILA',
        AcaoAuditada::REORDENACAO_DA_FILA      => 'COM_PROMETHEUS_AUDITORIA_ACAO_REORDENACAO_DA_FILA',
        AcaoAuditada::AVISO_POR_EMAIL          => 'COM_PROMETHEUS_AUDITORIA_ACAO_AVISO_POR_EMAIL',
        AcaoAuditada::TROCA_DO_RESPONSAVEL_PELA_EXECUCAO
            => 'COM_PROMETHEUS_AUDITORIA_ACAO_TROCA_DO_RESPONSAVEL_PELA_EXECUCAO',
    ];

    /**
     * Campos que a própria auditoria grava (encerramento de bloqueio), os grupos de um usuário
     * (plg_user_prometheusgrupos) e quem sai e quem entra numa troca de papel.
     */
    public const CAMPOS = [
        'em_edicao_por'           => 'COM_PROMETHEUS_AUDITORIA_CAMPO_EM_EDICAO_POR',
        'desde'                   => 'COM_PROMETHEUS_AUDITORIA_CAMPO_DESDE',
        'ultimo_sinal'            => 'COM_PROMETHEUS_AUDITORIA_CAMPO_ULTIMO_SINAL',
        'grupos'                  => 'COM_PROMETHEUS_AUDITORIA_CAMPO_GRUPOS',
        EventoDeAuditoria::PESSOA => 'COM_PROMETHEUS_AUDITORIA_CAMPO_PESSOA',
    ];

    /**
     * Campos do grupo de usuários, que não tem formulário do Prometheus: a gravação e a exclusão do grupo.
     */
    public const CAMPOS_DO_GRUPO = [
        'id'        => 'COM_PROMETHEUS_AUDITORIA_CAMPO_GRUPO_ID',
        'title'     => 'COM_PROMETHEUS_AUDITORIA_CAMPO_GRUPO_TITULO',
        'parent_id' => 'COM_PROMETHEUS_AUDITORIA_CAMPO_GRUPO_PAI',
    ];

    /**
     * Quem agiu: "Sistema" só sem usuário (0); usuário apagado aparece pelo número, nunca como "Sistema".
     */
    public static function quem(?string $nome, int $usuarioId): string
    {
        return match (true) {
            $usuarioId === 0 => Text::_('COM_PROMETHEUS_AUDITORIA_SISTEMA'),
            $nome !== null   => $nome,
            default          => Text::sprintf('COM_PROMETHEUS_AUDITORIA_USUARIO_N', $usuarioId),
        };
    }

    public static function acao(string $acao): string
    {
        return isset(self::ACOES[$acao]) ? Text::_(self::ACOES[$acao]) : $acao;
    }

    /**
     * A ação com quem saiu e quem entrou, quando o evento é uma troca de papel (os nomes gravados em
     * EventoDeAuditoria::PESSOA, antes e depois): "Troca do responsável pela execução: Davi → Gabi", com a ação em
     * negrito. Nas outras, só a ação. Sai escapado: a ficha de outro componente imprime o Histórico como está.
     */
    public static function acaoNoHistorico(\stdClass $evento): string
    {
        $acao   = htmlspecialchars(self::acao((string) $evento->acao), ENT_QUOTES, 'UTF-8');
        $antes  = (array) json_decode((string) ($evento->antes ?? ''), true);
        $depois = (array) json_decode((string) ($evento->depois ?? ''), true);
        $saiu   = $antes[EventoDeAuditoria::PESSOA] ?? null;
        $entrou = $depois[EventoDeAuditoria::PESSOA] ?? null;

        if (!\is_string($saiu) || !\is_string($entrou)) {
            return $acao;
        }

        return Text::sprintf(
            'COM_PROMETHEUS_AUDITORIA_ACAO_COM_TROCA',
            '<strong>' . $acao . '</strong>',
            htmlspecialchars($saiu, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($entrou, ENT_QUOTES, 'UTF-8')
        );
    }

    /**
     * "Valor de domínio nº 12", "Permissões: Prometheus: regras (ativo nº 90)"; contexto desconhecido, como gravado.
     */
    public static function registro(string $contexto, int $id): string
    {
        if (str_ends_with($contexto, self::PERMISSAO)) {
            return Text::sprintf(
                'COM_PROMETHEUS_AUDITORIA_REGISTRO_PERMISSAO',
                self::componente(substr($contexto, 0, -\strlen(self::PERMISSAO))),
                $id
            );
        }

        $chave = AuditoriaComponent::REGISTROS[$contexto] ?? null;
        $nome  = $chave !== null ? Text::_($chave) : $contexto;

        return Text::sprintf('COM_PROMETHEUS_AUDITORIA_REGISTRO_N', $nome, $id);
    }

    /**
     * Nome do componente pelo .sys.ini dele (a chave é o nome da opção em maiúsculas, como o Joomla usa no menu).
     */
    public static function componente(string $opcao): string
    {
        if (!preg_match('/^com_[a-z0-9_]+$/', $opcao)) {
            return $opcao;
        }

        $idioma = Factory::getApplication()->getLanguage();
        $idioma->load($opcao . '.sys', JPATH_ADMINISTRATOR)
            || $idioma->load($opcao . '.sys', JPATH_ADMINISTRATOR . '/components/' . $opcao);

        return $idioma->hasKey(strtoupper($opcao)) ? Text::_(strtoupper($opcao)) : $opcao;
    }

    /**
     * Carrega os .sys.ini dos componentes que aparecem no filtro "Componente", que os traduz pela chave.
     *
     * @param   list<string>  $opcoes  Componentes.
     */
    public static function carregarComponentes(array $opcoes): void
    {
        array_map([self::class, 'componente'], $opcoes);
    }
}
