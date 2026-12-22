<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\CalendarField;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O campo de data do Prometheus (PEN-224): o calendário do núcleo, mas no formato dos arquivos de idioma do Prometheus
 * (DataNaTela), e não no do pacote de idioma do Joomla, que o translateformat leria. É um dia, sem hora e sem
 * conversão de fuso; o filter() o devolve como AAAA-MM-DD, e o validate() recusa a data fora do formato ou que não
 * existe com o rótulo do campo, que a lista de erros da tela liga ao "→ Ir".
 *
 * <field name="inicio" type="Data" label="..." addfieldprefix="Prometheus\Biblioteca\Joomla\Campo" />
 */
class DataField extends CalendarField
{
    /**
     * @var string
     */
    protected $type = 'Data';

    /**
     * @param   \SimpleXMLElement  $element  O campo no XML.
     * @param   mixed              $value    O valor.
     * @param   string|null        $group    O grupo.
     *
     * @return  bool
     */
    public function setup(\SimpleXMLElement $element, $value, $group = null)
    {
        $pronto = parent::setup($element, $value, $group);

        if ($pronto) {
            $this->format       = DataNaTela::formatoDoCalendario();
            $this->filterFormat = DataNaTela::formato();
            $this->showtime     = 'false';
            // O data.js acha o campo por aqui.
            $this->dataAttributes['data-prometheus-data'] = '';
            // Vazio, o campo mostra o formato esperado (mockup).
            $this->hint = $this->hint ?: 'LIB_PROMETHEUS_DATA_MODELO';
        }

        return $pronto;
    }

    /**
     * O layout do calendário com a data no formato da tela; o getInput() do núcleo converteria o fuso e leria o valor
     * pelo strtotime(), que toma "01/02/2026" por 2 de janeiro.
     *
     * @return  string
     */
    protected function getInput()
    {
        $app = Factory::getApplication();

        if ($app instanceof CMSWebApplicationInterface) {
            $ativos = $app->getDocument()->getWebAssetManager();
            $ativos->getRegistry()->addExtensionRegistryFile('lib_prometheus');
            $ativos->useScript('lib_prometheus.data');
        }

        $texto     = trim((string) $this->value);
        $valor     = DataNaTela::paraTela($texto);
        $atributos = $this->dataAttributes;

        // A data digitada e recusada volta como foi digitada (data.js), não vazia; a do banco (AAAA-MM-DD) não.
        if ($valor === '' && $texto !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}/', $texto)) {
            $this->dataAttributes['data-prometheus-digitado'] = $texto;
        }

        // getLayoutData(), e não o collectLayoutData(), que guarda o primeiro render: o digitado vale só para este,
        // e o mesmo campo desenhado de novo, com outro valor, não o leva.
        $dados                = $this->getLayoutData();
        $dados['value']       = $valor;
        $this->dataAttributes = $atributos;

        return $this->getRenderer($this->layout)->render($dados);
    }

    /**
     * @param   mixed          $value  O que veio do formulário.
     * @param   string|null    $group  Grupo do campo.
     * @param   Registry|null  $input  Todos os dados.
     *
     * @return  string  AAAA-MM-DD; '' vazio; o texto como veio se não vale (o validate() o recusa).
     */
    public function filter($value, $group = null, ?Registry $input = null)
    {
        $texto = trim((string) $value);

        return DataNaTela::paraBanco($texto) ?? $texto;
    }

    /**
     * @param   mixed          $value  Valor filtrado.
     * @param   string|null    $group  Grupo do campo.
     * @param   Registry|null  $input  Todos os dados.
     *
     * @return  bool|\Exception
     */
    public function validate($value, $group = null, ?Registry $input = null)
    {
        $valido = parent::validate($value, $group, $input);
        $texto  = trim((string) $value);

        if ($valido !== true || $texto === '' || DataNaTela::paraBanco($texto) !== null) {
            return $valido;
        }

        return new \UnexpectedValueException(DataNaTela::recusa(Text::_((string) $this->element['label'])));
    }
}
