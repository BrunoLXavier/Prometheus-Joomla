<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os domínios do Comercial (etapa 4) para a semente das Prospecções, com os valores e a ordem da versão congelada. Na
 * contratação, "A definir" (que não deixa sair da etapa 4, RN-28), "Contratação direta" (que a trilha simplificada
 * pede, RN-67) e "EMBRAPII" são protegidos; as fontes de receita, todas (a soma da RN-28 é por elas).
 */
final class DominiosDoComercial
{
    /** Domínio => [nome, valores (código => [nome, protegido])]. */
    public const DOMINIOS = [
        'modelo_contratacao' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO', [
            'contratacao_direta' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_CONTRATACAO_DIRETA', true],
            'concorrencia' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_CONCORRENCIA', false],
            'anp_aneel' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_ANP_ANEEL', false],
            'eletrobras' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_ELETROBRAS', false],
            'embrapii' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_EMBRAPII', true],
            'finep' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_FINEP', false],
            'cnpq' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_CNPQ', false],
            'capes' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_CAPES', false],
            'faperj' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_FAPERJ', false],
            'bndes' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_BNDES', false],
            'agencia_de_fomento' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_AGENCIA_DE_FOMENTO', false],
            'edital_de_inovacao_sesi_senai' => [
                'COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_EDITAL_DE_INOVACAO_SESI_SENAI', false,
            ],
            'plataforma_inovacao_para_a_industria' => [
                'COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_PLATAFORMA_INOVACAO_PARA_A_INDUSTRIA', false,
            ],
            'smart_factory' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_SMART_FACTORY', false],
            'edital_fiocruz' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_EDITAL_FIOCRUZ', false],
            'ics_instituto_clima_e_sociedade' => [
                'COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_ICS_INSTITUTO_CLIMA_E_SOCIEDADE', false,
            ],
            'agenda_tech' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_AGENDA_TECH', false],
            'parceiro' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_PARCEIRO', false],
            'a_definir' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_CONTRATACAO_A_DEFINIR', true],
        ]],
        'fonte_receita'      => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_FONTE', [
            'industria_mercado' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_FONTE_INDUSTRIA_MERCADO', true],
            'programas_de_financiamento' => [
                'COM_PROMETHEUS_PROSPECCOES_SEMENTE_FONTE_PROGRAMAS_DE_FINANCIAMENTO', true,
            ],
            'sistema_industria' => ['COM_PROMETHEUS_PROSPECCOES_SEMENTE_FONTE_SISTEMA_INDUSTRIA', true],
        ]],
    ];
}
