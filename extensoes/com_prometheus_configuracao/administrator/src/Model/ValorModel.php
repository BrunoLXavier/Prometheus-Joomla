<?php

namespace Prometheus\Component\Configuracao\Administrator\Model;

use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha do valor de um domínio (RD-19). O valor novo entra no domínio que a lista mostra.
 */
class ValorModel extends FichaDoCadastro
{
    protected const string FORMULARIO = 'valor';

    protected const IMUTAVEIS = ['codigo', 'dominio_id'];

    /**
     * Onde a lista dos valores guarda o domínio que mostra (ValoresModel).
     */
    public const DOMINIO_DA_LISTA = self::OPCAO . '.valores.dominio_id';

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
     * @return  mixed
     */
    protected function loadFormData()
    {
        $dados = (array) parent::loadFormData();
        $app   = Factory::getApplication();

        if ((int) ($dados['id'] ?? 0) === 0 && $app instanceof CMSWebApplicationInterface) {
            $dados['dominio_id'] = (int) $app->getUserState(self::DOMINIO_DA_LISTA, 0);
        }

        return $dados;
    }
}
