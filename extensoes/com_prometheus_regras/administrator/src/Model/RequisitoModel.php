<?php

namespace Prometheus\Component\Regras\Administrator\Model;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\Form\Form;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do requisito da transição (RF-REG-002, RN-71). Transição, código e componente não mudam depois de criados: as
 * dispensas concedidas apontam para o requisito; muda quem pode dispensar.
 */
class RequisitoModel extends FichaDasRegras
{
    protected const string FORMULARIO = 'requisito';

    protected const IMUTAVEIS = ['transicao_id', 'codigo', 'componente'];

    /**
     * @param   array<string, mixed>  $data      Dados.
     * @param   bool                  $loadData  Carrega os dados no formulário.
     *
     * @return  Form|false
     */
    public function getForm($data = [], $loadData = true)
    {
        $form    = parent::getForm($data, $loadData);
        $origens = new OrigensDosRequisitos($this->getDatabase());

        $this->opcoes($form, 'transicao_id', $origens->transicoes());
        $this->opcoes($form, 'componente', $origens->componentes());

        return $form;
    }

    /**
     * @param   array<int|string, string>  $opcoes  Valor => texto.
     */
    private function opcoes(Form $form, string $nome, array $opcoes): void
    {
        $campo = $form->getField($nome);

        foreach ($opcoes as $valor => $texto) {
            if ($campo instanceof ListField) {
                $campo->addOption($texto, ['value' => (string) $valor]);
            }
        }
    }
}
