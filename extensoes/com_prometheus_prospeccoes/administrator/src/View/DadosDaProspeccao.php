<?php

namespace Prometheus\Component\Prospeccoes\Administrator\View;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Tela\Referencia;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ChavesDosTextos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os dados da prospecção seção por seção, só para leitura (a janela "Dados da prospecção" e a da etapa já feita): o
 * rótulo de cada campo e o valor já escapado, com as referências a outros registros como link de consulta na janela.
 */
final class DadosDaProspeccao
{
    /** As seções de cada etapa já feita (as que os requisitos da saída dela pedem). */
    public const SECOES_DA_ETAPA = [
        'triagem'      => ['empresa', 'pessoas', 'qualificacao', 'triagem'],
        'apresentacao' => ['pessoas', 'enquadramento'],
    ];

    /**
     * @param   \stdClass             $item        A prospecção como o ProspeccaoModel a lê (com pessoas e empresas).
     * @param   array<string, mixed>  $prospeccao  A prospecção como o serviço a devolve (identificação, status).
     *
     * @return  array<string, list<array{0: string, 1: string}>>  Seção => [chave do rótulo, valor em HTML].
     */
    public static function de(\stdClass $item, array $prospeccao): array
    {
        return [
            'empresa'       => self::empresa($item, (string) $prospeccao['abertura']),
            'pessoas'       => [
                ['COM_PROMETHEUS_PROSPECCOES_CAMPO_LIDER_LABEL', self::colaborador((int) $item->lider_id)],
                ['COM_PROMETHEUS_PROSPECCOES_CAMPO_AGENTE_LABEL', self::colaborador((int) $item->agente_negocios_id)],
                ['COM_PROMETHEUS_PROSPECCOES_CAMPO_PESSOAS_LABEL', self::pessoas((array) $item->pessoas)],
            ],
            'empresas'      => [
                ['COM_PROMETHEUS_PROSPECCOES_CAMPO_EMPRESAS_LABEL', self::empresas((array) $item->empresas)],
            ],
            'qualificacao'  => self::qualificacao($item),
            'enquadramento' => [
                ['COM_PROMETHEUS_PROSPECCOES_CAMPO_TAGS_LABEL', self::lista('tag', (array) $item->tags)],
                [
                    'COM_PROMETHEUS_PROSPECCOES_CAMPO_TEMPERATURA_LABEL',
                    self::dominio('temperatura', $item->temperatura),
                ],
            ],
            'triagem'       => [
                [
                    'COM_PROMETHEUS_PROSPECCOES_CAMPO_JUSTIFICATIVA_LABEL',
                    self::texto((string) $item->justificativa_aderencia),
                ],
                [
                    'COM_PROMETHEUS_PROSPECCOES_CAMPO_DECISAO_LABEL',
                    self::dominio('decisao_coordenacao', $item->decisao_aderencia),
                ],
            ],
        ];
    }

    /**
     * @return  list<array{0: string, 1: string}>
     */
    private static function qualificacao(\stdClass $item): array
    {
        return [
            [
                'COM_PROMETHEUS_PROSPECCOES_CAMPO_RESULTADO_LABEL',
                self::dominio('resultado_aderencia', $item->resultado_aderencia),
            ],
            ['COM_PROMETHEUS_PROSPECCOES_CAMPO_AREA_LABEL', self::dominio('area', $item->area)],
            ['COM_PROMETHEUS_PROSPECCOES_CAMPO_AREAS_APOIO_LABEL', self::lista('area', (array) $item->areas_apoio)],
            ['COM_PROMETHEUS_PROSPECCOES_CAMPO_NATUREZA_LABEL', self::dominio('natureza_servico', $item->natureza)],
            ['COM_PROMETHEUS_PROSPECCOES_CAMPO_TRL_INICIAL_LABEL', self::texto((string) $item->trl_inicial)],
        ];
    }

    /**
     * @return  list<array{0: string, 1: string}>
     */
    private static function empresa(\stdClass $item, string $abertura): array
    {
        $id      = (int) $item->empresa_id;
        $empresa = Rotulos::empresa($id) ?? [];

        return [
            ['COM_PROMETHEUS_PROSPECCOES_CAMPO_EMPRESA_LABEL', self::link('com_prometheus_empresas', 'empresa', $id)],
            ['COM_PROMETHEUS_PROSPECCOES_CAMPO_PORTE_LABEL', self::dominio('porte', $empresa['porte'] ?? '')],
            ['COM_PROMETHEUS_PROSPECCOES_CAMPO_UF_LABEL', self::dominio('uf', $empresa['uf'] ?? '')],
            [
                'COM_PROMETHEUS_PROSPECCOES_CAMPO_PAPEL_PRINCIPAL_LABEL',
                self::dominio('papel_organizacao', $item->papel_principal),
            ],
            ['COM_PROMETHEUS_PROSPECCOES_CAMPO_PORTA_LABEL', self::dominio('porta_entrada', $item->porta_entrada)],
            ['COM_PROMETHEUS_PROSPECCOES_CAMPO_CODIGO_LABEL', self::texto((string) $item->codigo)],
            [
                'COM_PROMETHEUS_PROSPECCOES_CAMPO_ABERTURA_LABEL',
                HTMLHelper::_('date', $abertura, Text::_('DATE_FORMAT_LC4'), null),
            ],
        ];
    }

    private static function colaborador(int $id): string
    {
        return self::link('com_prometheus_colaboradores', 'colaborador', $id);
    }

    /**
     * @param   array<array-key, mixed>  $codigos  Os códigos do domínio.
     */
    private static function lista(string $dominio, array $codigos): string
    {
        return self::texto(implode(', ', Rotulos::valores($dominio, $codigos)));
    }

    private static function texto(string $valor): string
    {
        $valor = trim($valor);

        $valor = $valor === '' ? Text::_('COM_PROMETHEUS_PROSPECCOES_SEM_VALOR') : $valor;

        return htmlspecialchars($valor, ENT_QUOTES, 'UTF-8');
    }

    private static function dominio(string $dominio, mixed $codigo): string
    {
        return self::texto(Rotulos::valor($dominio, (string) $codigo));
    }

    private static function link(string $opcao, string $entidade, int $id): string
    {
        $nome = $id > 0 ? (string) Fontes::daRelacao($opcao)?->rotulo($entidade, $id) : '';

        return $nome === '' ? self::texto('')
            : Referencia::link(['nome' => $nome, 'opcao' => $opcao, 'ficha' => $entidade, 'id' => $id,
                'janela' => true]);
    }

    /**
     * @param   array<array-key, array<string, mixed>>  $pessoas  As linhas das pessoas.
     */
    private static function pessoas(array $pessoas): string
    {
        $linhas = [];

        foreach ($pessoas as $p) {
            $colaborador = (int) ($p['colaborador_id'] ?? 0);
            $html        = $colaborador > 0
                ? self::link('com_prometheus_colaboradores', 'colaborador', $colaborador)
                : self::link('com_prometheus_contatos', 'contato', (int) ($p['contato_id'] ?? 0));
            $grupo       = ChavesDosTextos::GRUPOS[(string) ($p['grupo'] ?? '')] ?? '';
            $html       .= $grupo === '' ? '' : ' · ' . Text::_($grupo);

            if (!empty($p['ponto_focal'])) {
                $html .= ' · ' . Text::_('COM_PROMETHEUS_PROSPECCOES_CAMPO_PONTO_FOCAL_LABEL');
            }

            $linhas[] = $html;
        }

        return $linhas === [] ? self::texto('') : implode('<br>', $linhas);
    }

    /**
     * @param   array<array-key, array<string, mixed>>  $empresas  As linhas das empresas vinculadas.
     */
    private static function empresas(array $empresas): string
    {
        $linhas = array_map(
            fn (array $e) => self::link('com_prometheus_empresas', 'empresa', (int) $e['empresa_id']) . ' · '
                . self::dominio('papel_organizacao', $e['papel'] ?? ''),
            $empresas
        );

        return $linhas === [] ? self::texto('') : implode('<br>', array_values($linhas));
    }
}
