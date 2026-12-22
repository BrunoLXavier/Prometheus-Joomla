<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;
use Prometheus\Biblioteca\Joomla\Cotacao\BotaoDaPtax;
use Prometheus\Biblioteca\Joomla\Cotacao\BuscaDaPtax;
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
 * Valor e cotação se digitam e se mostram no formato do idioma da interface (NumeroNoIdioma); o filter() os devolve
 * com ponto. A moeda inativa já gravada continua na lista, marcada "(inativo)", como no DominioField. O servidor aceita
 * qualquer moeda do cadastro: só a tela restringe a inativa aos registros que já a têm.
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
        $casas = $this->casas($fonte, $moeda);

        return '<div class="row g-2" data-prometheus-dinheiro="' . htmlspecialchars($base, ENT_QUOTES, 'UTF-8') . '">'
            . $this->coluna($this->moedas($fonte->moedasAtivas(), $moeda))
            . $this->coluna($this->decimal('valor', 'LIB_PROMETHEUS_CAMPO_DINHEIRO_VALOR', $valor['valor'], $casas))
            . '<div class="col-12 row g-2 m-0 p-0" data-prometheus-cotacao>'
            . $this->coluna($this->decimal('cotacao', 'LIB_PROMETHEUS_CAMPO_DINHEIRO_COTACAO', $valor['cotacao'], 0))
            . $this->coluna($this->data($valor['data_cotacao']))
            . $this->ptax($fonte)
            . '</div></div>';
    }

    /**
     * O botão "Buscar na PTAX", ao fim do bloco da cotação, quando a busca vale (base BRL e integração ligada).
     */
    private function ptax(FonteDosCampos $fonte): string
    {
        return (new BuscaDaPtax())->disponivel($fonte) ? '<div class="col-12">' . BotaoDaPtax::html() . '</div>' : '';
    }

    /**
     * @param   mixed          $value  O que veio do formulário.
     * @param   string|null    $group  Grupo do campo.
     * @param   Registry|null  $input  Todos os dados.
     *
     * @return  array<string, string>|string  As partes aparadas, valor e cotação com ponto; vazio sem o valor (a moeda
     *                                         vem sempre escolhida e, sozinha, não é dinheiro).
     */
    public function filter($value, $group = null, ?Registry $input = null)
    {
        $partes = $this->partes($value);

        if ($partes['valor'] === '') {
            return '';
        }

        $partes['valor']   = NumeroNoIdioma::paraDecimal($partes['valor']);
        $partes['cotacao'] = NumeroNoIdioma::paraDecimal($partes['cotacao']);
        // A data que não vale fica como veio, e o validate() a recusa.
        $partes['data_cotacao'] = DataNaTela::paraBanco($partes['data_cotacao']) ?? $partes['data_cotacao'];

        return $partes;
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
        $partes = $this->partes($value);

        if ($valido !== true || $partes['valor'] === '') {
            return $valido;
        }

        Idioma::carregar();

        try {
            self::dasPartes($partes);
        } catch (\Exception) {
            return new \UnexpectedValueException(
                Text::sprintf('LIB_PROMETHEUS_CAMPO_DINHEIRO_INVALIDO', Text::_((string) $this->element['label']))
            );
        }

        return true;
    }

    /**
     * O Dinheiro das partes filtradas do campo (também para quem grava as partes de um subformulário).
     *
     * @param   array<string, string>  $partes  Valor filtrado.
     *
     * @throws  \Exception  Moeda desconhecida, decimal inválido, cotação ausente ou inválida.
     */
    public static function dasPartes(array $partes): Dinheiro
    {
        $fonte = Fontes::dosCampos() ?? throw new \DomainException('fonte');
        $base  = $fonte->moedaBase();
        $moeda = $fonte->moeda($partes['moeda']);

        if ($moeda->igual($base)) {
            return Dinheiro::fromString($partes['valor'], $moeda);
        }

        $data    = new \DateTimeImmutable(
            DataNaTela::paraBanco($partes['data_cotacao']) ?? throw new \DomainException('data_cotacao')
        );
        $cotacao = new Cotacao(new ParDeMoedas($moeda, $base), $partes['cotacao'], $data, self::FONTE_DIGITADA);

        return Dinheiro::fromString($partes['valor'], $moeda, $cotacao);
    }

    /**
     * Casas da moeda para mostrar o valor; moeda fora do cadastro mostra o valor como gravado.
     */
    private function casas(FonteDosCampos $fonte, string $codigo): int
    {
        try {
            return $fonte->moeda($codigo)->casas;
        } catch (\DomainException) {
            return 0;
        }
    }

    /**
     * @return  array<string, string>
     */
    private function partes(mixed $valor): array
    {
        // O Form::filter() lê o valor de um Registry, que devolve o grupo como objeto.
        $valor = \is_object($valor) ? get_object_vars($valor) : $valor;
        $valor = \is_array($valor) ? $valor : [];

        $partes = array_combine(self::PARTES, self::PARTES);

        return array_map(fn ($parte) => trim((string) ($valor[$parte] ?? '')), $partes);
    }

    /**
     * @param   list<Moeda>  $moedas  Moedas ativas.
     * @param   string       $atual   Moeda gravada; se inativa, entra marcada "(inativo)".
     */
    private function moedas(array $moedas, string $atual): FormField
    {
        $xml     = $this->xml('moeda', 'list', 'LIB_PROMETHEUS_CAMPO_DINHEIRO_MOEDA');
        $codigos = array_map(fn (Moeda $moeda) => $moeda->codigoIso, $moedas);

        foreach ($codigos as $codigo) {
            $xml->addChild('option', $codigo)->addAttribute('value', $codigo);
        }

        if ($atual !== '' && !\in_array($atual, $codigos, true)) {
            $rotulo = Text::sprintf('LIB_PROMETHEUS_CAMPO_VALOR_INATIVO', $atual);
            $xml->addChild('option', htmlspecialchars($rotulo, ENT_QUOTES, 'UTF-8'))->addAttribute('value', $atual);
        }

        return $this->subcampo($xml, $atual);
    }

    private function decimal(string $nome, string $rotulo, string $atual, int $casas): FormField
    {
        $xml = $this->xml($nome, 'text', $rotulo);
        $xml->addAttribute('inputmode', 'decimal');

        // O valor de um campo de dinheiro obrigatório: a tela o marca e a barra de preenchimento o conta.
        if ($nome === 'valor' && $this->required) {
            $xml->addAttribute('required', 'true');
        }

        // $atual já vem com ponto (do banco ou do filter() de uma gravação recusada).
        return $this->subcampo($xml, NumeroNoIdioma::paraTela($atual, $casas));
    }

    private function data(string $atual): FormField
    {
        $xml = $this->xml('data_cotacao', 'Data', 'LIB_PROMETHEUS_CAMPO_DINHEIRO_DATA_COTACAO');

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
        $tipo  = (string) $xml['type'];
        $campo = $tipo === 'Data' ? new DataField() : FormHelper::loadFieldType($tipo);
        $campo = $campo ?: throw new \LogicException($tipo);
        $campo->setForm($this->form);

        // Como faz o Form::loadField(): o calendário consulta a data nula do banco.
        if ($campo instanceof DatabaseAwareInterface) {
            $campo->setDatabase(Factory::getContainer()->get(DatabaseInterface::class));
        }

        $campo->setup($xml, $valor, ltrim($this->group . '.' . $this->fieldname, '.'));

        return $campo;
    }

    /**
     * Pelo renderField() público: aqui dentro, $campo->input leria a propriedade protegida (vazia) sem passar pelo
     * __get() que gera o HTML, porque este campo também é um FormField.
     */
    private function coluna(FormField $campo): string
    {
        return '<div class="col-12 col-sm-6">' . $campo->renderField() . '</div>';
    }
}
