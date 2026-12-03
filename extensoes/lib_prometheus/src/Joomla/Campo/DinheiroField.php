<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\Language\Text;
use Joomla\Registry\Registry;
use Prometheus\Biblioteca\Joomla\Idioma;
use Prometheus\Biblioteca\Valor\Cotacao;
use Prometheus\Biblioteca\Valor\Dinheiro;
use Prometheus\Biblioteca\Valor\Moeda;
use Prometheus\Biblioteca\Valor\ParDeMoedas;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Dinheiro com moeda (RD-08, RD-15); fora da moeda base, também a cotação e a data dela (RD-16, RD-17), que a tela só
 * mostra quando a moeda escolhida não é a base. O valor do campo é um array com as chaves de PARTES, que o componente
 * grava nas colunas dele (valor DECIMAL(20,4), moeda CHAR(3), cotação DECIMAL(20,8) e data); a validação monta o
 * Dinheiro e a Cotacao da biblioteca, que recusam decimal mal formado, casas demais e cotação não positiva.
 *
 * <field name="valor" type="Dinheiro" label="..." addfieldprefix="Prometheus\Biblioteca\Joomla\Campo" />
 */
class DinheiroField extends FormField
{
    /**
     * Partes do valor do campo.
     */
    public const PARTES = ['moeda', 'valor', 'cotacao', 'data_cotacao'];

    /**
     * Fonte gravada na cotação digitada no próprio registro (a tabela de cotações e a PTAX são outras fontes).
     */
    public const FONTE_DIGITADA = 'digitada';

    /**
     * @var string
     */
    protected $type = 'Dinheiro';

    /**
     * @return  string
     */
    protected function getInput()
    {
        Idioma::carregar();

        $fonte = Fontes::dosCampos();
        $app   = Factory::getApplication();

        if ($fonte === null || !$app instanceof CMSWebApplicationInterface) {
            return '<div class="alert alert-warning">' . Text::_('LIB_PROMETHEUS_CAMPO_SEM_FONTE') . '</div>';
        }

        $ativos = $app->getDocument()->getWebAssetManager();
        $ativos->getRegistry()->addExtensionRegistryFile('lib_prometheus');
        $ativos->useScript('lib_prometheus.dinheiro');

        $valor = $this->partes($this->value);
        $base  = $fonte->moedaBase()->codigoIso;
        $moeda = $valor['moeda'] !== '' ? $valor['moeda'] : $base;

        return '<div class="row g-2" data-prometheus-dinheiro="' . htmlspecialchars($base, ENT_QUOTES, 'UTF-8') . '">'
            . $this->coluna($this->moedas($fonte->moedasAtivas(), $moeda))
            . $this->coluna($this->decimal('valor', 'LIB_PROMETHEUS_CAMPO_DINHEIRO_VALOR', $valor['valor']))
            . '<div class="col-12 row g-2 m-0 p-0" data-prometheus-cotacao>'
            . $this->coluna($this->decimal('cotacao', 'LIB_PROMETHEUS_CAMPO_DINHEIRO_COTACAO', $valor['cotacao']))
            . $this->coluna($this->data($valor['data_cotacao']))
            . '</div></div>';
    }

    /**
     * @param   mixed          $value  O que veio do formulário.
     * @param   string|null    $group  Grupo do campo.
     * @param   Registry|null  $input  Todos os dados.
     *
     * @return  array<string, string>|string  As partes aparadas; vazio se nada foi digitado.
     */
    public function filter($value, $group = null, ?Registry $input = null)
    {
        $partes = $this->partes($value);

        return implode('', $partes) === '' ? '' : $partes;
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

        if ($valido !== true || !\is_array($value)) {
            return $valido;
        }

        Idioma::carregar();

        try {
            $this->dinheiro($value);
        } catch (\Exception) {
            return new \UnexpectedValueException(
                Text::sprintf('LIB_PROMETHEUS_CAMPO_DINHEIRO_INVALIDO', Text::_((string) $this->element['label']))
            );
        }

        return true;
    }

    /**
     * @param   array<string, string>  $partes  Valor filtrado.
     *
     * @throws  \Exception  Moeda desconhecida, decimal inválido, cotação ausente ou inválida.
     */
    private function dinheiro(array $partes): Dinheiro
    {
        $fonte = Fontes::dosCampos() ?? throw new \DomainException('fonte');
        $base  = $fonte->moedaBase();
        $moeda = $this->moedaPeloCodigo($fonte->moedasAtivas(), $partes['moeda']);

        if ($moeda->igual($base)) {
            return Dinheiro::fromString($partes['valor'], $moeda);
        }

        $data    = new \DateTimeImmutable($partes['data_cotacao'] ?: throw new \DomainException('data_cotacao'));
        $cotacao = new Cotacao(new ParDeMoedas($moeda, $base), $partes['cotacao'], $data, self::FONTE_DIGITADA);

        return Dinheiro::fromString($partes['valor'], $moeda, $cotacao);
    }

    /**
     * @param   list<Moeda>  $moedas  Moedas ativas.
     */
    private function moedaPeloCodigo(array $moedas, string $codigo): Moeda
    {
        foreach ($moedas as $moeda) {
            if ($moeda->codigoIso === $codigo) {
                return $moeda;
            }
        }

        throw new \DomainException('moeda');
    }

    /**
     * @return  array<string, string>
     */
    private function partes(mixed $valor): array
    {
        $valor = \is_array($valor) ? $valor : [];

        $partes = array_combine(self::PARTES, self::PARTES);

        return array_map(fn ($parte) => trim((string) ($valor[$parte] ?? '')), $partes);
    }

    /**
     * @param   list<Moeda>  $moedas  Moedas ativas.
     */
    private function moedas(array $moedas, string $atual): FormField
    {
        $xml = $this->xml('moeda', 'list', 'LIB_PROMETHEUS_CAMPO_DINHEIRO_MOEDA');

        foreach ($moedas as $moeda) {
            $xml->addChild('option', $moeda->codigoIso)->addAttribute('value', $moeda->codigoIso);
        }

        return $this->subcampo($xml, $atual);
    }

    private function decimal(string $nome, string $rotulo, string $atual): FormField
    {
        $xml = $this->xml($nome, 'text', $rotulo);
        $xml->addAttribute('inputmode', 'decimal');

        return $this->subcampo($xml, $atual);
    }

    private function data(string $atual): FormField
    {
        $xml = $this->xml('data_cotacao', 'calendar', 'LIB_PROMETHEUS_CAMPO_DINHEIRO_DATA_COTACAO');
        $xml->addAttribute('format', '%Y-%m-%d');
        $xml->addAttribute('translateformat', 'false');

        return $this->subcampo($xml, $atual);
    }

    private function xml(string $nome, string $tipo, string $rotulo): \SimpleXMLElement
    {
        $xml = new \SimpleXMLElement('<field/>');
        $xml->addAttribute('name', $nome);
        $xml->addAttribute('type', $tipo);
        $xml->addAttribute('label', $rotulo);

        return $xml;
    }

    /**
     * Cada parte é um campo do núcleo, no grupo deste campo: jform[<campo>][<parte>].
     */
    private function subcampo(\SimpleXMLElement $xml, string $valor): FormField
    {
        $campo = FormHelper::loadFieldType((string) $xml['type']) ?: throw new \LogicException((string) $xml['type']);
        $campo->setForm($this->form);
        $campo->setup($xml, $valor, ltrim($this->group . '.' . $this->fieldname, '.'));

        return $campo;
    }

    private function coluna(FormField $campo): string
    {
        return '<div class="col-12 col-sm-6">' . $campo->label . $campo->input . '</div>';
    }
}
