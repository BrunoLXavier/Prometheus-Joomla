<?php

namespace Prometheus\Component\Termos\Administrator\Model;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeFicha;
use Prometheus\Component\Termos\Administrator\Extension\TermosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do termo do dicionário (RF-I18N-006). O código não muda depois de criado; os sinônimos proibidos de cada
 * idioma aparecem separados por vírgula (sinonimos_pt_br...), lidos da tabela deles.
 */
class TermoModel extends ModeloDeFicha
{
    protected const string OPCAO = TermosComponent::OPCAO;

    /**
     * Idioma => sufixo dos campos dos sinônimos.
     */
    private const IDIOMAS = ['pt-BR' => 'pt_br', 'en-US' => 'en_us', 'es-ES' => 'es_es'];

    /**
     * @param   array<string, mixed>  $data      Dados.
     * @param   bool                  $loadData  Carrega os dados no formulário.
     *
     * @return  Form|false
     */
    public function getForm($data = [], $loadData = true)
    {
        $form = $this->loadForm(self::OPCAO . '.termo', 'termo', ['control' => 'jform', 'load_data' => $loadData]);

        // Ao salvar, o id vem em $data; ao exibir, no formulário já preenchido.
        if ((int) ($data['id'] ?? $form->getValue('id'))) {
            $form->setFieldAttribute('codigo', 'readonly', 'true');
            $form->setFieldAttribute('codigo', 'required', 'false');
            $form->setFieldAttribute('codigo', 'filter', 'unset');
        }

        return $form;
    }

    /**
     * O termo com os sinônimos proibidos de cada idioma, separados por vírgula.
     *
     * @param   int|null  $pk  Termo.
     *
     * @return  \stdClass|false
     */
    public function getItem($pk = null)
    {
        $item = parent::getItem($pk);

        if ($item === false) {
            return false;
        }

        foreach ($this->sinonimos((int) ($item->id ?? 0)) as $campo => $texto) {
            $item->$campo = $texto;
        }

        return $item;
    }

    /**
     * @return  mixed
     */
    protected function loadFormData()
    {
        $app   = Factory::getApplication();
        $dados = $app instanceof CMSWebApplicationInterface
            ? $app->getUserState(self::OPCAO . '.edit.termo.data', [])
            : [];

        return $dados ?: $this->getItem();
    }

    /**
     * Ninguém apaga registro de negócio (RD-10): a exclusão definitiva é a tarefa excluirDefinitivamente da lista.
     *
     * @param   object  $record  Registro.
     *
     * @return  bool
     */
    protected function canDelete($record)
    {
        return false;
    }

    /**
     * @return  array<string, string>  sinonimos_pt_br... => sinônimos separados por vírgula.
     */
    private function sinonimos(int $id): array
    {
        $db     = $this->getDatabase();
        $linhas = $id === 0 ? [] : $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['idioma', 'sinonimo']))
                ->from($db->quoteName('#__prometheus_termos_sinonimo_proibido'))
                ->where($db->quoteName('termo_id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->order($db->quoteName('id'))
        )->loadAssocList();
        $campos = array_fill_keys(array_map(fn (string $s) => 'sinonimos_' . $s, self::IDIOMAS), '');

        foreach ($linhas as $linha) {
            $campo = 'sinonimos_' . (self::IDIOMAS[$linha['idioma']] ?? '');

            if (isset($campos[$campo])) {
                $campos[$campo] .= ($campos[$campo] === '' ? '' : ', ') . $linha['sinonimo'];
            }
        }

        return $campos;
    }
}
