<?php

namespace Prometheus\Biblioteca\Joomla\Instalacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A ACL que o script do pacote aplica uma vez por ativo (PassosDaInstalacao, AclDosPerfis): fica aqui, e não no
 * script, para cada componente novo acrescentar a sua linha sem passar do limite de tamanho do script.
 */
final class AclDoPacote
{
    /**
     * Os perfis internos menos o Leitor, que só consulta. Público: as Prospecções reconhecem por ela a regra do
     * Encerrar que o pacote 1.3.1 gravou (PermissaoDoEncerrar::restringir()).
     */
    public const INTERNOS_QUE_EDITAM = [
        'lider_responsavel', 'coordenacao', 'mercado', 'gerencia', 'pmo', 'nit_juridico', 'dicap', 'financeiro',
        'equipe_tecnica', 'apoio_administrativo',
    ];

    /**
     * ACL da Base (especificação, "Escolhas"): ativo => ação => grupos; "*" são as ações do access.xml. Os
     * internos entram na administração pelo pai comum; core.manage na configuração só abre as Cotações.
     */
    public const REGRAS = [
        'root.1'                      => ['core.login.admin' => ['interno']],
        // Pedidos de privacidade (plg_privacy_prometheus): o com_privacy só abre com core.admin, que por padrão é do
        // Super Usuário; o Administrador do Prometheus precisa dele para registrar e concluir os pedidos. (O item do
        // menu só aparece para o Super Usuário: o mod_menu confere o core.admin global.)
        'com_privacy'                 => ['core.admin' => ['administrador']],
        'com_prometheus_configuracao' => [
            '*' => ['administrador'], 'core.manage' => ['coordenacao', 'financeiro'],
            'prometheus.cotacao_criar' => ['coordenacao', 'financeiro'],
        ],
        'com_prometheus_regras'       => ['*' => ['administrador']],
        'com_prometheus_auditoria'    => ['*' => ['administrador'], 'core.manage' => ['coordenacao']],
        'com_prometheus_termos'       => ['*' => ['administrador']],
        // Cadastros (especificação da entrega 2, "Escolhas do agente"): consultar, todos os internos; criar e
        // editar, os internos menos o Leitor; inativar e reativar, a Coordenação; contratos anteriores, a
        // Coordenação, o PMO de PDI e o Financeiro / Controladoria.
        'com_prometheus_empresas'     => [
            '*'                          => ['administrador'],
            'core.manage'                => ['interno'],
            'core.create'                => self::INTERNOS_QUE_EDITAM,
            'core.edit'                  => self::INTERNOS_QUE_EDITAM,
            'prometheus.inativar'        => ['coordenacao'],
            'prometheus.reativar'        => ['coordenacao'],
            'prometheus.contrato_manter' => ['coordenacao', 'pmo', 'financeiro'],
        ],
        // Contatos: como as empresas; a anonimização fica só com o Administrador ("*").
        'com_prometheus_contatos'     => [
            '*'                   => ['administrador'],
            'core.manage'         => ['interno'],
            'core.create'         => self::INTERNOS_QUE_EDITAM,
            'core.edit'           => self::INTERNOS_QUE_EDITAM,
            'prometheus.inativar' => ['coordenacao'],
            'prometheus.reativar' => ['coordenacao'],
        ],
        // Colaboradores: consultar, todos os internos; manter e reordenar as filas, a Coordenação; ligar a conta de
        // acesso, só o Administrador ("*", e o plg_user_prometheusgrupos recusa concedê-la a outro grupo).
        'com_prometheus_colaboradores' => [
            '*'                         => ['administrador'],
            'core.manage'               => ['interno'],
            'core.create'               => ['coordenacao'],
            'core.edit'                 => ['coordenacao'],
            'prometheus.inativar'       => ['coordenacao'],
            'prometheus.reativar'       => ['coordenacao'],
            'prometheus.fila_reordenar' => ['coordenacao'],
        ],
        // Prospecções: consultar, todos os internos; editar as seções e mudar de status, os internos menos o Leitor;
        // enquadrar e decidir a aderência, a Coordenação e o Administrador; a transição fora do quadro, só a
        // Coordenação (sem "*": o Administrador não a ganha); encerrar (as janelas do aceite e do encerramento, decisão
        // 10D), o Líder Responsável e a Coordenação (decisão 9B).
        'com_prometheus_prospeccoes'   => [
            'core.admin'                    => ['administrador'],
            'core.options'                  => ['administrador'],
            'core.manage'                   => ['interno'],
            'core.edit'                     => self::INTERNOS_QUE_EDITAM,
            'core.execute.transition'       => self::INTERNOS_QUE_EDITAM,
            'prometheus.enquadrar'          => ['coordenacao', 'administrador'],
            'prometheus.decidir_aderencia'  => ['coordenacao', 'administrador'],
            'prometheus.transicao_excecao'  => ['coordenacao'],
            'prometheus.handoff'            => ['lider_responsavel', 'pmo', 'administrador'],
            'prometheus.encerrar'           => ['lider_responsavel', 'coordenacao'],
        ],
        'com_prometheus_demandas'      => [
            'core.admin'              => ['administrador'],
            'core.options'            => ['administrador'],
            // Sem o Leitor: nada no componente é só de leitura, e o item do menu Componentes leva ao registro.
            'core.manage'             => [...self::INTERNOS_QUE_EDITAM, 'administrador'],
            'core.create'             => self::INTERNOS_QUE_EDITAM,
            'prometheus.questionario' => ['administrador'],
        ],
        'com_prometheus_delegacao'     => [
            'core.admin'           => ['administrador'],
            'core.options'         => ['administrador'],
            'core.manage'          => [...self::INTERNOS_QUE_EDITAM, 'administrador'],
            // Delegar, registrar a fila esgotada e cancelar a delegação de outro (RF-DEL-001 a 006).
            'prometheus.delegar'   => ['coordenacao', 'administrador'],
            // Responder a delegação e assumir o redirecionamento: a identidade fecha a ação (só o designado).
            'prometheus.responder' => self::INTERNOS_QUE_EDITAM,
        ],
    ];
}
