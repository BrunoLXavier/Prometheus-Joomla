<?php

namespace Prometheus\Component\Regras\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Form\FormFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Valor\Situacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do parâmetro (RD-07, RF-REG-001): o formulário da nova vigência, a tabela das vigências e o formulário de
 * cancelar a agendada. Nada se grava pelo save() do modelo: o controlador chama os casos de uso.
 */
class ParametroModel extends FichaDasRegras
{
    protected const string FORMULARIO = 'parametro';

    private const LAYOUTS = JPATH_ADMINISTRATOR . '/components/' . self::OPCAO . '/layouts';

    /**
     * Tipo do parâmetro (TipoDoParametro) => chave do nome do tipo e chave da ajuda, que diz o formato do valor.
     */
    public const TIPOS = [
        'inteiro'  => ['COM_PROMETHEUS_REGRAS_TIPO_INTEIRO', 'COM_PROMETHEUS_REGRAS_TIPO_INTEIRO_DESC'],
        'decimal'  => ['COM_PROMETHEUS_REGRAS_TIPO_DECIMAL', 'COM_PROMETHEUS_REGRAS_TIPO_DECIMAL_DESC'],
        'dinheiro' => ['COM_PROMETHEUS_REGRAS_TIPO_DINHEIRO', 'COM_PROMETHEUS_REGRAS_TIPO_DINHEIRO_DESC'],
        'dias'     => ['COM_PROMETHEUS_REGRAS_TIPO_DIAS', 'COM_PROMETHEUS_REGRAS_TIPO_DIAS_DESC'],
        'minutos'  => ['COM_PROMETHEUS_REGRAS_TIPO_MINUTOS', 'COM_PROMETHEUS_REGRAS_TIPO_MINUTOS_DESC'],
        'texto'    => ['COM_PROMETHEUS_REGRAS_TIPO_TEXTO', 'COM_PROMETHEUS_REGRAS_TIPO_TEXTO_DESC'],
        'faixas'   => ['COM_PROMETHEUS_REGRAS_TIPO_FAIXAS', 'COM_PROMETHEUS_REGRAS_TIPO_FAIXAS_DESC'],
        'por_codigo' => ['COM_PROMETHEUS_REGRAS_TIPO_POR_CODIGO', 'COM_PROMETHEUS_REGRAS_TIPO_POR_CODIGO_DESC'],
        'url_https' => ['COM_PROMETHEUS_REGRAS_TIPO_URL_HTTPS', 'COM_PROMETHEUS_REGRAS_TIPO_URL_HTTPS_DESC'],
        'limitado' => ['COM_PROMETHEUS_REGRAS_TIPO_LIMITADO', 'COM_PROMETHEUS_REGRAS_TIPO_LIMITADO_DESC'],
        'positivo' => ['COM_PROMETHEUS_REGRAS_TIPO_POSITIVO', 'COM_PROMETHEUS_REGRAS_TIPO_POSITIVO_DESC'],
    ];

    /**
     * Unidade do parâmetro de tempo (UnidadeDoParametro) => chave do valor com a unidade, no plural do idioma
     * (Text::plural(), com o _1 do singular), e a do nome da unidade ao lado do campo da Nova vigência (decisão 8A).
     */
    public const UNIDADES = [
        'minutos' => ['COM_PROMETHEUS_REGRAS_VALOR_MINUTOS', 'COM_PROMETHEUS_REGRAS_UNIDADE_MINUTOS'],
        'horas'   => ['COM_PROMETHEUS_REGRAS_VALOR_HORAS', 'COM_PROMETHEUS_REGRAS_UNIDADE_HORAS'],
        'dias'    => ['COM_PROMETHEUS_REGRAS_VALOR_DIAS', 'COM_PROMETHEUS_REGRAS_UNIDADE_DIAS'],
        'meses'   => ['COM_PROMETHEUS_REGRAS_VALOR_MESES', 'COM_PROMETHEUS_REGRAS_UNIDADE_MESES'],
        'anos'    => ['COM_PROMETHEUS_REGRAS_VALOR_ANOS', 'COM_PROMETHEUS_REGRAS_UNIDADE_ANOS'],
    ];

    /**
     * A unidade com que a tela mostra o valor: a gravada no parâmetro ou, sem ela, a do tipo (dias e minutos).
     *
     * @return  string|null  Chave de UNIDADES; null sem unidade (só o número).
     */
    public static function unidadeNaTela(?string $unidade, string $tipo): ?string
    {
        $unidade = $unidade !== null && $unidade !== '' ? $unidade : $tipo;

        return isset(self::UNIDADES[$unidade]) ? $unidade : null;
    }

    /**
     * @param   array<string, mixed>  $data      Dados.
     * @param   bool                  $loadData  Carrega os dados no formulário.
     *
     * @return  Form|false
     */
    public function getForm($data = [], $loadData = true)
    {
        $form    = parent::getForm($data, $loadData);
        $id      = (int) ($data['id'] ?? $form->getValue('id'));
        $tipo    = $this->tipo($id);
        $unidade = self::unidadeNaTela($this->unidade($id), $tipo);

        // A ajuda diz o formato do tipo; número se digita no formato do idioma.
        $form->setFieldAttribute('valor', 'description', self::TIPOS[$tipo][1] ?? self::TIPOS['texto'][1]);
        $texto = \in_array($tipo, ['texto', 'faixas', 'por_codigo', 'url_https'], true);
        $form->setFieldAttribute('valor', 'inputmode', $texto ? 'text' : 'decimal');

        // O que se digita continua só o número; a unidade fica ao lado do campo.
        if ($unidade !== null) {
            $form->setFieldAttribute('valor', 'addonAfter', self::UNIDADES[$unidade][1]);
        }

        return $form;
    }

    /**
     * @return  list<object>  Todas as vigências do parâmetro, as canceladas também, pela ordem do início, com quem as
     *                        criou (autor vazio: o Sistema) e quando.
     */
    public function vigencias(int $id): array
    {
        $db      = $this->getDatabase();
        $colunas = ['id', 'valor', 'inicio', 'fim', 'motivo', 'situacao', 'motivo_inativacao', 'created'];

        return $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(array_map(fn (string $c): string => 'v.' . $c, $colunas), $colunas))
                ->select($db->quoteName('u.name', 'autor'))
                ->from($db->quoteName('#__prometheus_regras_vigencia', 'v'))
                ->join(
                    'LEFT',
                    $db->quoteName('#__users', 'u'),
                    $db->quoteName('u.id') . ' = ' . $db->quoteName('v.created_by')
                )
                ->where($db->quoteName('v.parametro_id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->order($db->quoteName('v.inicio') . ' ASC')
                ->order($db->quoteName('v.id') . ' ASC')
        )->loadObjectList();
    }

    /**
     * @param   list<object>  $vigencias  As do parâmetro (vigencias()).
     * @param   string        $agora      Agora, em UTC, no formato do banco.
     * @param   array{tipo: string, moeda: string|null, unidade: string|null}  $tipo  Do parâmetro: o valor sai como na
     *                                                                               tabela (layout valor).
     *
     * @return  Form|null  O formulário de cancelar, com as vigências que ainda não começaram; null se não há.
     */
    public function formularioDoCancelamento(array $vigencias, string $agora, array $tipo): ?Form
    {
        $futuras = array_filter(
            $vigencias,
            fn (object $v): bool => $v->situacao === Situacao::Ativo->value && (string) $v->inicio > $agora
        );

        if ($futuras === []) {
            return null;
        }

        $form = Factory::getContainer()->get(FormFactoryInterface::class)
            ->createForm(self::OPCAO . '.cancelamento', ['control' => 'cancelamento']);
        $form->loadFile(JPATH_ADMINISTRATOR . '/components/' . self::OPCAO . '/forms/cancelamento.xml');
        $campo = $form->getField('vigencia');

        foreach ($futuras as $vigencia) {
            if ($campo instanceof ListField) {
                $texto = Text::sprintf(
                    'COM_PROMETHEUS_REGRAS_OPCAO_VIGENCIA',
                    DataNaTela::diaDoInstante($vigencia->inicio),
                    html_entity_decode(
                        LayoutHelper::render('valor', ['valor' => (string) $vigencia->valor] + $tipo, self::LAYOUTS),
                        ENT_QUOTES,
                        'UTF-8'
                    )
                );
                $campo->addOption($texto, ['value' => (string) $vigencia->id]);
            }
        }

        return $form;
    }

    /**
     * @return  string  O tipo do parâmetro (TipoDoParametro), ou texto se ele não existe.
     */
    public function tipo(int $id): string
    {
        $tabela = $this->getTable();

        return $id > 0 && $tabela->load($id) ? (string) $tabela->tipo : 'texto';
    }

    /**
     * @return  string|null  A unidade gravada no parâmetro (UnidadeDoParametro); null sem ela.
     */
    public function unidade(int $id): ?string
    {
        $tabela = $this->getTable();

        return $id > 0 && $tabela->load($id) && $tabela->unidade !== null ? (string) $tabela->unidade : null;
    }

    /**
     * @return  bool  Se o parâmetro vale por ano civil (a marca renovacao_anual).
     */
    public function renovacaoAnual(int $id): bool
    {
        $tabela = $this->getTable();

        return $id > 0 && $tabela->load($id) && (int) $tabela->renovacao_anual === 1;
    }
}
