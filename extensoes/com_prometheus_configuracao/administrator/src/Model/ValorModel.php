<?php

namespace Prometheus\Component\Configuracao\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Valor\Situacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do valor de um domínio (RD-19). O valor novo entra no domínio do pedido (valor.add&dominio_id=), que o
 * ValorController confere.
 */
class ValorModel extends FichaDoCadastro
{
    protected const string FORMULARIO = 'valor';

    protected const IMUTAVEIS = ['codigo', 'dominio_id'];

    /**
     * O valor com o código do domínio, que os outros componentes guardam junto com o do valor.
     *
     * @param   int|null  $pk  Valor.
     *
     * @return  \stdClass|false
     */
    public function getItem($pk = null)
    {
        $item = parent::getItem($pk);

        if ($item === false) {
            return false;
        }

        $db      = $this->getDatabase();
        $dominio = (int) ($item->dominio_id ?? 0);

        $item->dominio_codigo = (string) $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('codigo'))
                ->from($db->quoteName('#__prometheus_configuracao_dominio'))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $dominio, ParameterType::INTEGER)
        )->loadResult();

        return $item;
    }

    /**
     * @return  list<int>  Os valores ativos do domínio, na ordem gravada (desempate pelo id, como a lista).
     */
    public function idsAtivosNaOrdem(int $dominioId): array
    {
        $db    = $this->getDatabase();
        $ativo = Situacao::Ativo->value;

        return array_map('intval', $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__prometheus_configuracao_dominio_valor'))
                ->where($db->quoteName('dominio_id') . ' = :dominio')
                ->where($db->quoteName('situacao') . ' = :ativo')
                ->bind(':dominio', $dominioId, ParameterType::INTEGER)
                ->bind(':ativo', $ativo)
                ->order($db->quoteName(['ordem', 'id']))
        )->loadColumn());
    }

    /**
     * @return  mixed
     */
    protected function loadFormData()
    {
        $dados = (array) parent::loadFormData();

        if ((int) ($dados['id'] ?? 0) === 0 && empty($dados['dominio_id'])) {
            $dados['dominio_id'] = (int) Factory::getApplication()->getInput()->getInt('dominio_id');
        }

        return $dados;
    }
}
