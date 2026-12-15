<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

use Joomla\CMS\Form\FormField;
use Prometheus\Biblioteca\Joomla\Cotacao\BotaoDaPtax;
use Prometheus\Biblioteca\Joomla\Cotacao\BuscaDaPtax;
use Prometheus\Biblioteca\Joomla\Idioma;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Só o botão "Buscar na PTAX" (RD-16, RD-17), sem valor, para formulário que tem os campos moeda, data, valor e fonte
 * (a ficha da cotação). Aparece em registro novo, quando a base é BRL e a integração está ligada; não grava nada.
 *
 * <field name="ptax" type="Ptax" addfieldprefix="Prometheus\Biblioteca\Joomla\Campo" />
 */
class PtaxField extends FormField
{
    /**
     * @var string
     */
    protected $type = 'Ptax';

    /**
     * @return  string
     */
    protected function getLabel()
    {
        return '';
    }

    /**
     * Em registro existente ou com a busca indisponível, o campo não desenha nada, nem o grupo de controle.
     *
     * @param   array<string, mixed>  $options  Opções do desenho.
     *
     * @return  string
     */
    public function renderField($options = [])
    {
        return $this->botao() === '' ? '' : parent::renderField($options);
    }

    /**
     * @return  string
     */
    protected function getInput()
    {
        return $this->botao();
    }

    private function botao(): string
    {
        if ((int) $this->form->getValue('id') !== 0 || !(new BuscaDaPtax())->disponivel(Fontes::dosCampos())) {
            return '';
        }

        Idioma::carregar();

        return BotaoDaPtax::html();
    }
}
