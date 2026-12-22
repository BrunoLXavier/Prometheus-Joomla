<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\GrupoDaPessoa;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\ProspeccaoRecusada as Recusa;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaApresentacao as Apresentacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaProposta as Proposta;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaSolucaoTecnica as SolucaoTecnica;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDaTriagem as Triagem;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDoAceite as Aceite;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDoComercial as Comercial;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RequisitosDoEncerramento as Encerramento;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As chaves de idioma de cada código do domínio, por extenso: a conferência dos idiomas acha cada uma no código.
 */
final class ChavesDosTextos
{
    /** Status => nome (também o título do estágio no com_workflow). */
    public const STATUS = [
        Etapas::TRIAGEM                => 'COM_PROMETHEUS_PROSPECCOES_STATUS_TRIAGEM',
        Etapas::APRESENTACAO           => 'COM_PROMETHEUS_PROSPECCOES_STATUS_APRESENTACAO',
        Etapas::DEMANDAS_IDENTIFICADAS => 'COM_PROMETHEUS_PROSPECCOES_STATUS_DEMANDAS_IDENTIFICADAS',
        Etapas::DEFINIR_FOMENTO        => 'COM_PROMETHEUS_PROSPECCOES_STATUS_DEFINIR_FOMENTO',
        Etapas::PROPOSTA_EM_ELABORACAO => 'COM_PROMETHEUS_PROSPECCOES_STATUS_PROPOSTA_EM_ELABORACAO',
        Etapas::EM_AVALIACAO           => 'COM_PROMETHEUS_PROSPECCOES_STATUS_EM_AVALIACAO',
        Etapas::ACEITA                 => 'COM_PROMETHEUS_PROSPECCOES_STATUS_ACEITA',
        Etapas::RECUSADA               => 'COM_PROMETHEUS_PROSPECCOES_STATUS_RECUSADA',
        Etapas::DESISTENCIA            => 'COM_PROMETHEUS_PROSPECCOES_STATUS_DESISTENCIA',
        Etapas::NAO_ADERENTE           => 'COM_PROMETHEUS_PROSPECCOES_STATUS_NAO_ADERENTE',
    ];

    /** "de>para" => título da transição do quadro. */
    public const TRANSICOES = [
        'triagem>apresentacao'                   => 'COM_PROMETHEUS_PROSPECCOES_TRANSICAO_APRESENTAR',
        'triagem>nao_aderente'                   => 'COM_PROMETHEUS_PROSPECCOES_TRANSICAO_NAO_ADERENTE',
        'triagem>desistencia'                    => 'COM_PROMETHEUS_PROSPECCOES_TRANSICAO_DESISTIR',
        'apresentacao>demandas_identificadas'    => 'COM_PROMETHEUS_PROSPECCOES_TRANSICAO_DEMANDAS',
        'apresentacao>desistencia'               => 'COM_PROMETHEUS_PROSPECCOES_TRANSICAO_DESISTIR',
        'demandas_identificadas>definir_fomento' => 'COM_PROMETHEUS_PROSPECCOES_TRANSICAO_DEFINIR_FOMENTO',
        'demandas_identificadas>recusada'        => 'COM_PROMETHEUS_PROSPECCOES_TRANSICAO_RECUSAR',
        'demandas_identificadas>desistencia'     => 'COM_PROMETHEUS_PROSPECCOES_TRANSICAO_DESISTIR',
        'definir_fomento>proposta_em_elaboracao' => 'COM_PROMETHEUS_PROSPECCOES_TRANSICAO_PROPOSTA',
        'definir_fomento>desistencia'            => 'COM_PROMETHEUS_PROSPECCOES_TRANSICAO_DESISTIR',
        'proposta_em_elaboracao>em_avaliacao'    => 'COM_PROMETHEUS_PROSPECCOES_TRANSICAO_EM_AVALIACAO',
        'proposta_em_elaboracao>desistencia'     => 'COM_PROMETHEUS_PROSPECCOES_TRANSICAO_DESISTIR',
        'em_avaliacao>aceita'                    => 'COM_PROMETHEUS_PROSPECCOES_TRANSICAO_ACEITA',
        'em_avaliacao>recusada'                  => 'COM_PROMETHEUS_PROSPECCOES_TRANSICAO_RECUSAR',
        'em_avaliacao>desistencia'               => 'COM_PROMETHEUS_PROSPECCOES_TRANSICAO_DESISTIR',
    ];

    /** Status de destino => título da transição fora do quadro. */
    public const EXCECOES = [
        Etapas::TRIAGEM                => 'COM_PROMETHEUS_PROSPECCOES_EXCECAO_PARA_TRIAGEM',
        Etapas::APRESENTACAO           => 'COM_PROMETHEUS_PROSPECCOES_EXCECAO_PARA_APRESENTACAO',
        Etapas::DEMANDAS_IDENTIFICADAS => 'COM_PROMETHEUS_PROSPECCOES_EXCECAO_PARA_DEMANDAS_IDENTIFICADAS',
        Etapas::DEFINIR_FOMENTO        => 'COM_PROMETHEUS_PROSPECCOES_EXCECAO_PARA_DEFINIR_FOMENTO',
        Etapas::PROPOSTA_EM_ELABORACAO => 'COM_PROMETHEUS_PROSPECCOES_EXCECAO_PARA_PROPOSTA_EM_ELABORACAO',
        Etapas::EM_AVALIACAO           => 'COM_PROMETHEUS_PROSPECCOES_EXCECAO_PARA_EM_AVALIACAO',
        Etapas::RECUSADA               => 'COM_PROMETHEUS_PROSPECCOES_EXCECAO_PARA_RECUSADA',
        Etapas::DESISTENCIA            => 'COM_PROMETHEUS_PROSPECCOES_EXCECAO_PARA_DESISTENCIA',
        Etapas::NAO_ADERENTE           => 'COM_PROMETHEUS_PROSPECCOES_EXCECAO_PARA_NAO_ADERENTE',
    ];

    /** Código da recusa => mensagem. */
    public const ERROS = [
        Recusa::INEXISTENTE           => 'COM_PROMETHEUS_PROSPECCOES_ERRO_INEXISTENTE',
        Recusa::EMPRESA_INATIVA       => 'COM_PROMETHEUS_PROSPECCOES_ERRO_EMPRESA_INATIVA',
        Recusa::SEM_LIDER             => 'COM_PROMETHEUS_PROSPECCOES_ERRO_SEM_LIDER',
        Recusa::PORTA_VAZIA           => 'COM_PROMETHEUS_PROSPECCOES_ERRO_PORTA_VAZIA',
        Recusa::EM_EDICAO             => 'COM_PROMETHEUS_PROSPECCOES_ERRO_EM_EDICAO',
        Recusa::TRANSICAO_INVALIDA    => 'COM_PROMETHEUS_PROSPECCOES_ERRO_TRANSICAO_INVALIDA',
        Recusa::TRANSICAO_RECUSADA    => 'COM_PROMETHEUS_PROSPECCOES_ERRO_TRANSICAO_RECUSADA',
        Recusa::JA_ENCERRADA          => 'COM_PROMETHEUS_PROSPECCOES_ERRO_JA_ENCERRADA',
        Recusa::EXCECAO_SEM_PERMISSAO => 'COM_PROMETHEUS_PROSPECCOES_ERRO_EXCECAO_SEM_PERMISSAO',
        Recusa::RESULTADO_INVALIDO    => 'COM_PROMETHEUS_PROSPECCOES_ERRO_RESULTADO_INVALIDO',
        Recusa::PESSOA_INVALIDA       => 'COM_PROMETHEUS_PROSPECCOES_ERRO_PESSOA_INVALIDA',
        Recusa::EMPRESA_INVALIDA      => 'COM_PROMETHEUS_PROSPECCOES_ERRO_EMPRESA_INVALIDA',
        Recusa::PESSOA_INATIVA        => 'COM_PROMETHEUS_PROSPECCOES_ERRO_PESSOA_INATIVA',
        Recusa::LIDER_INATIVO         => 'COM_PROMETHEUS_PROSPECCOES_ERRO_LIDER_INATIVO',
        Recusa::DATA_FUTURA           => 'COM_PROMETHEUS_PROSPECCOES_ERRO_DATA_FUTURA',
        Recusa::REGUA_INVALIDA        => 'COM_PROMETHEUS_PROSPECCOES_ERRO_REGUA_INVALIDA',
        Recusa::PONTE_INDISPONIVEL    => 'COM_PROMETHEUS_PROSPECCOES_ERRO_PONTE_INDISPONIVEL',
        Recusa::TRANSICAO_NEGADA      => 'COM_PROMETHEUS_PROSPECCOES_ERRO_TRANSICAO_NEGADA',
        Recusa::SO_OBSERVACOES        => 'COM_PROMETHEUS_PROSPECCOES_ERRO_SO_OBSERVACOES',
        Recusa::DECISAO_FORA_DA_TRIAGEM => 'COM_PROMETHEUS_PROSPECCOES_ERRO_DECISAO_FORA_DA_TRIAGEM',
        Recusa::DECISAO_COM_PENDENCIAS  => 'COM_PROMETHEUS_PROSPECCOES_ERRO_DECISAO_COM_PENDENCIAS',
        Recusa::TAG_INATIVA             => 'COM_PROMETHEUS_PROSPECCOES_ERRO_TAG_INATIVA',
        Recusa::SO_LIDER_NA_TEMPERATURA => 'COM_PROMETHEUS_PROSPECCOES_ERRO_SO_LIDER_NA_TEMPERATURA',
        Recusa::SIMULTANEA              => 'COM_PROMETHEUS_PROSPECCOES_ERRO_SIMULTANEA',
        Recusa::FAIXA_INVERTIDA         => 'COM_PROMETHEUS_PROSPECCOES_ERRO_FAIXA_INVERTIDA',
        Recusa::FONTE_INVALIDA          => 'COM_PROMETHEUS_PROSPECCOES_ERRO_FONTE_INVALIDA',
        Recusa::PARCEIRO_INVALIDO       => 'COM_PROMETHEUS_PROSPECCOES_ERRO_PARCEIRO_INVALIDO',
        Recusa::ACEITE_FORA_DA_AVALIACAO => 'COM_PROMETHEUS_PROSPECCOES_ERRO_ACEITE_FORA_DA_AVALIACAO',
        Recusa::ACEITE_COM_PENDENCIAS   => 'COM_PROMETHEUS_PROSPECCOES_ERRO_ACEITE_COM_PENDENCIAS',
        Recusa::VALOR_NEGATIVO          => 'COM_PROMETHEUS_PROSPECCOES_ERRO_VALOR_NEGATIVO',
        Recusa::SAIDA_INVALIDA          => 'COM_PROMETHEUS_PROSPECCOES_ERRO_SAIDA_INVALIDA',
        Recusa::ENCERRAMENTO_COM_PENDENCIAS => 'COM_PROMETHEUS_PROSPECCOES_ERRO_ENCERRAMENTO_COM_PENDENCIAS',
        Recusa::CAUSA_INATIVA           => 'COM_PROMETHEUS_PROSPECCOES_ERRO_CAUSA_INATIVA',
        Recusa::ACEITA_TRAVADA          => 'COM_PROMETHEUS_PROSPECCOES_ERRO_ACEITA_TRAVADA',
        Recusa::SO_NA_ACEITA            => 'COM_PROMETHEUS_PROSPECCOES_ERRO_SO_NA_ACEITA',
        Recusa::RECEITA_INVALIDA        => 'COM_PROMETHEUS_PROSPECCOES_ERRO_RECEITA_INVALIDA',
        Recusa::ITEM_INVALIDO           => 'COM_PROMETHEUS_PROSPECCOES_ERRO_ITEM_INVALIDO',
        Recusa::ITEM_JA_MARCADO         => 'COM_PROMETHEUS_PROSPECCOES_ERRO_ITEM_JA_MARCADO',
        Recusa::ITEM_NAO_MARCADO        => 'COM_PROMETHEUS_PROSPECCOES_ERRO_ITEM_NAO_MARCADO',
        Recusa::DATA_INVALIDA           => 'COM_PROMETHEUS_PROSPECCOES_ERRO_DATA_INVALIDA',
        Recusa::OBSERVACAO_LONGA        => 'COM_PROMETHEUS_PROSPECCOES_ERRO_OBSERVACAO_LONGA',
        Recusa::PASSAGEM_INCOMPLETA     => 'COM_PROMETHEUS_PROSPECCOES_ERRO_PASSAGEM_INCOMPLETA',
        Recusa::PARCEIRO_PRINCIPAL      => 'COM_PROMETHEUS_PROSPECCOES_ERRO_PARCEIRO_PRINCIPAL',
        Recusa::PARCEIRO_VINCULADO      => 'COM_PROMETHEUS_PROSPECCOES_ERRO_PARCEIRO_VINCULADO',
        Recusa::VINCULADA_PARCEIRA      => 'COM_PROMETHEUS_PROSPECCOES_ERRO_VINCULADA_PARCEIRA',
        Recusa::PRINCIPAL_VINCULADA     => 'COM_PROMETHEUS_PROSPECCOES_ERRO_PRINCIPAL_VINCULADA',
        Recusa::PRINCIPAL_PARCEIRA      => 'COM_PROMETHEUS_PROSPECCOES_ERRO_PRINCIPAL_PARCEIRA',
    ];

    /** Requisito do quadro => descrição. */
    public const REQUISITOS = [
        Triagem::EMPRESA_PORTE_UF           => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_EMPRESA_PORTE_UF',
        Triagem::PONTO_FOCAL_DA_EMPRESA     => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_PONTO_FOCAL_DA_EMPRESA',
        Triagem::QUESTIONARIO_RESPONDIDO    => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_QUESTIONARIO_RESPONDIDO',
        Triagem::AREA_E_NATUREZA            => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_AREA_E_NATUREZA',
        Triagem::DECISAO_DA_COORDENACAO     => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_DECISAO_DA_COORDENACAO',
        Apresentacao::APRESENTACAO_REGISTRADA => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_APRESENTACAO_REGISTRADA',
        Apresentacao::RESUMO_A_EMPRESA        => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_RESUMO_A_EMPRESA',
        Apresentacao::PASTA_E_CANAL           => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_PASTA_E_CANAL',
        Apresentacao::LIDER_DESIGNADO         => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_LIDER_DESIGNADO',
        Apresentacao::TEMPERATURA_CALCULADA   => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_TEMPERATURA_CALCULADA',
        Apresentacao::VISITA_E_AMBIENTES      => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_VISITA_E_AMBIENTES',
        Encerramento::ENCAMINHAMENTO_NA_JUSTIFICATIVA =>
            'COM_PROMETHEUS_PROSPECCOES_REQUISITO_ENCAMINHAMENTO_NA_JUSTIFICATIVA',
        Encerramento::CAUSA_PRINCIPAL                 => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_CAUSA_PRINCIPAL',
        SolucaoTecnica::ESTIMATIVA_RAPIDA         => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_ESTIMATIVA_RAPIDA',
        SolucaoTecnica::DATA_APRESENTACAO_FORMAL  => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_DATA_APRESENTACAO_FORMAL',
        SolucaoTecnica::JUSTIFICATIVA_ESTRATEGICA => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_JUSTIFICATIVA_ESTRATEGICA',
        SolucaoTecnica::VALOR_DA_PROSPECCAO       => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_VALOR_DA_PROSPECCAO',
        Comercial::CONTRATACAO_DEFINIDA           => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_CONTRATACAO_DEFINIDA',
        Comercial::PAPEL_DE_CADA_EMPRESA          => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_PAPEL_DE_CADA_EMPRESA',
        Comercial::VALOR_POR_FONTE                => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_VALOR_POR_FONTE',
        Proposta::PRAZO_EM_MESES                  => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_PRAZO_EM_MESES',
        Proposta::BOLSISTAS_PREVISTOS             => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_BOLSISTAS_PREVISTOS',
        Proposta::POTENCIAL_DE_PI                 => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_POTENCIAL_DE_PI',
        Proposta::REGISTRO_NOS_SISTEMAS           => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_REGISTRO_NOS_SISTEMAS',
        Proposta::CLAUSULA_DE_PI                  => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_CLAUSULA_DE_PI',
        Aceite::VALOR_FINAL                       => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_VALOR_FINAL',
        Aceite::EVIDENCIA_DO_ACEITE               => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_EVIDENCIA_DO_ACEITE',
        Aceite::DATA_DA_DECISAO                   => 'COM_PROMETHEUS_PROSPECCOES_REQUISITO_DATA_DA_DECISAO',
    ];

    /** Seção da ficha => título. */
    public const SECOES = [
        'empresa'       => 'COM_PROMETHEUS_PROSPECCOES_SECAO_EMPRESA',
        'pessoas'       => 'COM_PROMETHEUS_PROSPECCOES_SECAO_PESSOAS',
        'empresas'      => 'COM_PROMETHEUS_PROSPECCOES_SECAO_EMPRESAS',
        'qualificacao'  => 'COM_PROMETHEUS_PROSPECCOES_SECAO_QUALIFICACAO',
        'enquadramento' => 'COM_PROMETHEUS_PROSPECCOES_SECAO_ENQUADRAMENTO',
        'triagem'       => 'COM_PROMETHEUS_PROSPECCOES_SECAO_TRIAGEM',
        'apresentacao'  => 'COM_PROMETHEUS_PROSPECCOES_SECAO_APRESENTACAO',
        'pasta'         => 'COM_PROMETHEUS_PROSPECCOES_SECAO_PASTA',
        'temperatura'   => 'COM_PROMETHEUS_PROSPECCOES_SECAO_TEMPERATURA',
        'solucao_tecnica' => 'COM_PROMETHEUS_PROSPECCOES_SECAO_SOLUCAO_TECNICA',
        'comercial'     => 'COM_PROMETHEUS_PROSPECCOES_SECAO_COMERCIAL',
        'proposta'      => 'COM_PROMETHEUS_PROSPECCOES_SECAO_PROPOSTA',
        'aceite'        => 'COM_PROMETHEUS_PROSPECCOES_SECAO_ACEITE',
        'encerramento'  => 'COM_PROMETHEUS_PROSPECCOES_SECAO_ENCERRAMENTO',
        'observacoes'   => 'COM_PROMETHEUS_PROSPECCOES_SECAO_OBSERVACOES',
        'contrato'      => 'COM_PROMETHEUS_PROSPECCOES_SECAO_CONTRATO',
    ];

    /** Grupo da pessoa vinculada => nome. */
    public const GRUPOS = [
        GrupoDaPessoa::EMPRESA_PARCEIROS => 'COM_PROMETHEUS_PROSPECCOES_GRUPO_EMPRESA_PARCEIROS',
        GrupoDaPessoa::NEGOCIOS          => 'COM_PROMETHEUS_PROSPECCOES_GRUPO_NEGOCIOS',
        GrupoDaPessoa::ISI_SVP           => 'COM_PROMETHEUS_PROSPECCOES_GRUPO_ISI_SVP',
        GrupoDaPessoa::OUTROS            => 'COM_PROMETHEUS_PROSPECCOES_GRUPO_OUTROS',
    ];

    /**
     * @return  string  A chave da mensagem da recusa (a genérica, para código sem mensagem própria).
     */
    public static function erro(string $codigo): string
    {
        return self::ERROS[$codigo] ?? 'COM_PROMETHEUS_PROSPECCOES_ERRO_CAMPOS';
    }

    /**
     * @return  string  A chave do botão da pendência no quadro: o da apresentação e o da temperatura têm texto próprio
     *          (o resumo à empresa, que também abre a apresentação, é só "Preencher"); as outras, o genérico.
     */
    public static function botao(string $codigo, string $secao): string
    {
        $proprios = [
            'apresentacao' => 'COM_PROMETHEUS_PROSPECCOES_REGISTRAR_APRESENTACAO',
            'temperatura'  => 'COM_PROMETHEUS_PROSPECCOES_AVALIAR_TEMPERATURA',
        ];

        return $codigo === Apresentacao::RESUMO_A_EMPRESA
            ? 'COM_PROMETHEUS_PROSPECCOES_PREENCHER' : ($proprios[$secao] ?? 'COM_PROMETHEUS_PROSPECCOES_PREENCHER');
    }

    /**
     * @return  string  A chave da linha que explica o requisito no quadro; vazia para o que não é desta extensão.
     */
    public static function explicacao(string $codigo): string
    {
        $chave = self::REQUISITOS[$codigo] ?? '';

        return $chave === '' ? '' : $chave . '_EXPLICACAO';
    }
}
