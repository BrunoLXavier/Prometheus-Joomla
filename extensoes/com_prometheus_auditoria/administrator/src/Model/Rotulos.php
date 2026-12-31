<?php

namespace Prometheus\Component\Auditoria\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\AcaoExibida;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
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

    /**
     * Domínio dos valores da temperatura da prospecção, que a mudança da temperatura grava antes e depois.
     */
    private const DOMINIO_DA_TEMPERATURA = 'temperatura';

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
        AcaoAuditada::DELEGACAO_DA_CONDUCAO    => 'COM_PROMETHEUS_AUDITORIA_ACAO_DELEGACAO_DA_CONDUCAO',
        AcaoAuditada::EXCECAO_DA_FILA_ESGOTADA => 'COM_PROMETHEUS_AUDITORIA_ACAO_EXCECAO_DA_FILA_ESGOTADA',
        AcaoAuditada::MUDANCA_DE_TEMPERATURA   => 'COM_PROMETHEUS_AUDITORIA_ACAO_MUDANCA_DE_TEMPERATURA',
        AcaoAuditada::RECALCULO_DA_TEMPERATURA => 'COM_PROMETHEUS_AUDITORIA_ACAO_RECALCULO_DA_TEMPERATURA',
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
     * O código da ação que a tela mostra: a gravada ou, nos eventos de antes do 1.3.3, a nova (AcaoExibida, decisão
     * 6C); na aba Histórico, a que o modelo marcou (EventosAntigos::noHistorico()).
     */
    public static function codigoExibido(\stdClass $evento): string
    {
        if (isset($evento->acao_exibida)) {
            return (string) $evento->acao_exibida;
        }

        return AcaoExibida::de(
            (string) $evento->contexto,
            (string) $evento->acao,
            (array) json_decode((string) ($evento->antes ?? ''), true),
            (array) json_decode((string) ($evento->depois ?? ''), true)
        );
    }

    /**
     * O nome da ação que a tela mostra para o evento (trilha, detalhe e exportação).
     */
    public static function acaoDoEvento(\stdClass $evento): string
    {
        return self::acao(self::codigoExibido($evento));
    }

    /**
     * Se o evento se gravou com outra ação antes do 1.3.3, para o detalhe dizer o que está na trilha.
     */
    public static function reclassificado(\stdClass $evento): bool
    {
        return self::codigoExibido($evento) !== (string) $evento->acao;
    }

    /**
     * A ação como o Histórico da ficha a mostra, com a ação em negrito: na troca de papel (os nomes gravados em
     * EventoDeAuditoria::PESSOA), "Troca do responsável pela execução: Davi → Gabi"; na delegação da condução, quem
     * passou a conduzir (sem o nome, na gravada antes do 1.3.3, que não o tem); na mudança da temperatura, a de antes e
     * a de depois, no idioma de quem vê (decisão 4B). Nas outras, só a ação. A ação é a exibida (decisão 6C). Sai
     * escapado: a ficha de outro componente imprime o Histórico como está.
     */
    public static function acaoNoHistorico(\stdClass $evento): string
    {
        $codigo = self::codigoExibido($evento);
        $nome   = self::escapar(self::acao($codigo));
        $acao   = '<strong>' . $nome . '</strong>';
        $antes  = (array) json_decode((string) ($evento->antes ?? ''), true);
        $depois = (array) json_decode((string) ($evento->depois ?? ''), true);

        $detalhe = match ($codigo) {
            AcaoAuditada::DELEGACAO_DA_CONDUCAO  => self::conducao($acao, $depois),
            AcaoAuditada::MUDANCA_DE_TEMPERATURA => self::temperatura($acao, $antes, $depois),
            default                              => self::troca($acao, $antes, $depois),
        };

        return $detalhe ?? $nome;
    }

    /**
     * @param   array<mixed>  $antes   Valores antes, com o nome de quem saiu.
     * @param   array<mixed>  $depois  Valores depois, com o nome de quem entrou.
     */
    private static function troca(string $acao, array $antes, array $depois): ?string
    {
        $saiu   = $antes[EventoDeAuditoria::PESSOA] ?? null;
        $entrou = $depois[EventoDeAuditoria::PESSOA] ?? null;

        if (!\is_string($saiu) || !\is_string($entrou)) {
            return null;
        }

        return Text::sprintf(
            'COM_PROMETHEUS_AUDITORIA_ACAO_COM_TROCA',
            $acao,
            self::escapar($saiu),
            self::escapar($entrou)
        );
    }

    /**
     * @param   array<mixed>  $depois  Valores depois, com o nome de quem passou a conduzir.
     */
    private static function conducao(string $acao, array $depois): ?string
    {
        $entrou = $depois[EventoDeAuditoria::PESSOA] ?? null;

        return \is_string($entrou)
            ? Text::sprintf('COM_PROMETHEUS_AUDITORIA_ACAO_COM_CONDUCAO', $acao, self::escapar($entrou))
            : null;
    }

    /**
     * @param   array<mixed>  $antes   A temperatura de antes (código do domínio; null sem cálculo).
     * @param   array<mixed>  $depois  A de depois.
     */
    private static function temperatura(string $acao, array $antes, array $depois): string
    {
        return Text::sprintf(
            'COM_PROMETHEUS_AUDITORIA_ACAO_COM_TEMPERATURA',
            $acao,
            self::escapar(self::faixa($antes['temperatura'] ?? null)),
            self::escapar(self::faixa($depois['temperatura'] ?? null))
        );
    }

    /**
     * O rótulo do valor do domínio da temperatura pela Configuração; sem ela, o código gravado.
     */
    private static function faixa(mixed $codigo): string
    {
        if (!\is_string($codigo) || $codigo === '') {
            return Text::_('COM_PROMETHEUS_AUDITORIA_SEM_TEMPERATURA');
        }

        return Fontes::dosCampos()?->rotulo(self::DOMINIO_DA_TEMPERATURA, $codigo) ?? $codigo;
    }

    private static function escapar(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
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
