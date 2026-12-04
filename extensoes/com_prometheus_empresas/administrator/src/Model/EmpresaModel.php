<?php

namespace Prometheus\Component\Empresas\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Empresas\Administrator\Extension\Cnae;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;
use Prometheus\Component\Empresas\Administrator\Extension\Mascara;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha da empresa. O CNPJ, a raiz e a ordem não mudam depois de gravados (RF-ORG-001). Também lê as empresas e os
 * contratos anteriores da raiz, para as abas Unidades e Contratos anteriores.
 */
class EmpresaModel extends FichaDoCadastro
{
    protected const string FORMULARIO = 'empresa';

    protected const IMUTAVEIS = ['cnpj', 'raiz', 'ordem'];

    /**
     * A empresa nova não tem sigla (nasce ao gravar, RF-ORG-006).
     *
     * @param   array<string, mixed>  $data      Dados.
     * @param   bool                  $loadData  Carrega os dados no formulário.
     *
     * @return  Form|false
     */
    public function getForm($data = [], $loadData = true)
    {
        $form = parent::getForm($data, $loadData);

        if ($form && !(int) ($data['id'] ?? $form->getValue('id'))) {
            $form->removeField('sigla');
        }

        return $form;
    }

    /**
     * Com a sigla da raiz e o segmento (a seção da CNAE, RF-ORG-007), só para leitura.
     *
     * @param   int|null  $pk  Registro.
     *
     * @return  \stdClass|false
     */
    public function getItem($pk = null)
    {
        $item = parent::getItem($pk);

        if ($item && !empty($item->id)) {
            // Só para a tela: o CNPJ gravado não muda (imutável, fora dos dados enviados à tabela).
            $item->cnpj     = Mascara::cnpj((string) $item->cnpj);
            $item->sigla    = $this->siglaDaRaiz((string) $item->raiz);
            $item->segmento = $this->segmento($item->cnae === null ? null : (string) $item->cnae);
        }

        return $item;
    }

    /**
     * @return  list<object>  As empresas da raiz (matriz primeiro), com id, cnpj, ordem, nome_fantasia, uf e situacao.
     */
    public function empresasDaRaiz(string $raiz): array
    {
        $db = $this->getDatabase();

        return $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'cnpj', 'ordem', 'razao_social', 'nome_fantasia', 'uf', 'situacao']))
                ->from($db->quoteName('#__prometheus_empresas_empresa'))
                ->where($db->quoteName('raiz') . ' = :raiz')
                ->bind(':raiz', $raiz)
                ->order($db->quoteName('ordem'))
        )->loadObjectList();
    }

    /**
     * @return  list<object>  Os contratos anteriores de todas as empresas da raiz (RN-25), os mais recentes primeiro.
     */
    public function contratosDaRaiz(string $raiz): array
    {
        $db = $this->getDatabase();

        return $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['c.id', 'c.numero', 'c.data', 'c.natureza', 'c.origem', 'c.situacao']))
                ->from($db->quoteName('#__prometheus_empresas_contrato_anterior', 'c'))
                ->join('INNER', $db->quoteName('#__prometheus_empresas_empresa', 'e'), $db->quoteName('e.id') . ' = '
                    . $db->quoteName('c.empresa_id'))
                ->where($db->quoteName('e.raiz') . ' = :raiz')
                ->bind(':raiz', $raiz)
                ->order($db->quoteName('c.data') . ' DESC')
        )->loadObjectList();
    }

    /**
     * @return  string  A sigla da raiz; vazio se ainda não tem.
     */
    public function siglaDaRaiz(string $raiz): string
    {
        $db = $this->getDatabase();

        return (string) $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('sigla'))
                ->from($db->quoteName('#__prometheus_empresas_sigla_raiz'))
                ->where($db->quoteName('raiz') . ' = :raiz')
                ->bind(':raiz', $raiz)
        )->loadResult();
    }

    /**
     * @return  string  O rótulo do segmento da CNAE; vazio sem CNAE ou fora da tabela das divisões.
     */
    public function segmento(?string $cnae): string
    {
        $app      = Factory::getApplication();
        $empresas = $app->bootComponent(EmpresasComponent::OPCAO);
        $fonte    = $app->bootComponent('com_prometheus_configuracao');
        $codigo   = $empresas instanceof EmpresasComponent ? $empresas->segmento($cnae) : null;

        if ($codigo === null || !$fonte instanceof ConfiguracaoService) {
            return '';
        }

        return $fonte->rotulo(Cnae::SEGMENTO, $codigo);
    }
}
