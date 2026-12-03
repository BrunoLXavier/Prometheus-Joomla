<?php

namespace Prometheus\Component\Configuracao\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Prometheus\Biblioteca\Joomla\Campo\NumeroNoIdioma;
use Joomla\CMS\Form\Field\ListField;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Configuracao\Administrator\Extension\ColunaDoIdioma;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha da cotação salva (RD-17): moeda e dia não mudam depois de gravados; o valor se digita no formato do idioma.
 */
class CotacaoModel extends FichaDoCadastro
{
    protected const string FORMULARIO = 'cotacao';

    protected const IMUTAVEIS = ['moeda', 'data'];

    /**
     * Casas mostradas do valor (o gravado tem até as oito de Cotacao::CASAS).
     */
    public const CASAS_NA_TELA = 4;

    /**
     * @param   array<string, mixed>  $data      Dados.
     * @param   bool                  $loadData  Carrega os dados no formulário.
     *
     * @return  Form|false
     */
    public function getForm($data = [], $loadData = true)
    {
        $form = parent::getForm($data, $loadData);

        if ((int) ($data['id'] ?? $form->getValue('id'))) {
            // A moeda gravada pode já estar inativa: mostra o código, sem lista.
            $form->setFieldAttribute('moeda', 'type', 'text');
        } else {
            $this->opcoesDeMoeda($form);
        }

        return $form;
    }

    /**
     * @param   array<string, mixed>  $data  Dados validados.
     *
     * @return  bool
     */
    public function save($data)
    {
        if (isset($data['valor'])) {
            $data['valor'] = NumeroNoIdioma::paraDecimal((string) $data['valor']);
        }

        return parent::save($data);
    }

    /**
     * @return  mixed
     */
    protected function loadFormData()
    {
        $dados = (array) parent::loadFormData();

        if (isset($dados['valor']) && $dados['valor'] !== '') {
            $dados['valor'] = NumeroNoIdioma::paraTela((string) $dados['valor'], self::CASAS_NA_TELA);
        }

        return $dados;
    }

    /**
     * As moedas ativas, fora a base: a cotação é de uma moeda na moeda base.
     */
    private function opcoesDeMoeda(Form $form): void
    {
        $db    = $this->getDatabase();
        $ativo = Situacao::Ativo->value;
        $base  = $this->moedaBase();
        $campo = $form->getField('moeda');

        $moedas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('a.codigo'))
                ->select(ColunaDoIdioma::expressao('nome', 'a') . ' AS ' . $db->quoteName('nome'))
                ->from($db->quoteName('#__prometheus_configuracao_moeda', 'a'))
                ->where($db->quoteName('a.situacao') . ' = :ativo')
                ->bind(':ativo', $ativo)
                ->order($db->quoteName('a.id'))
        )->loadObjectList();

        foreach ($moedas as $moeda) {
            if ($moeda->codigo !== $base && $campo instanceof ListField) {
                $campo->addOption($moeda->codigo . ' ' . $moeda->nome, ['value' => $moeda->codigo]);
            }
        }
    }

    /**
     * @return  string|null  Código da moeda base; null sem o parâmetro moeda_base.
     */
    public function moedaBase(): ?string
    {
        $configuracao = Factory::getApplication()->bootComponent(self::OPCAO);

        try {
            return $configuracao instanceof ConfiguracaoService ? $configuracao->moedaBase()->codigoIso : null;
        } catch (\DomainException) {
            return null;
        }
    }
}
