<?php

namespace Prometheus\Component\Empresas\Administrator\Table;

use Joomla\Database\DatabaseInterface;
use Joomla\Event\DispatcherInterface;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Empresa (C04 a C07): o CNPJ chega normalizado pelo controlador (14 posições, com a raiz e a ordem); aqui só se
 * confere que as três partes concordam e os tamanhos.
 */
class EmpresaTable extends RegistroDasEmpresas
{
    private const OBSERVACOES = 2000;
    private const FANTASIA    = 200;

    public function __construct(DatabaseInterface $db, ?DispatcherInterface $dispatcher = null)
    {
        parent::__construct('#__prometheus_empresas_empresa', $db, $dispatcher);
    }

    protected function erroDeFormato(): ?string
    {
        $cnpj   = (string) $this->cnpj;
        $partes = $this->raiz === substr($cnpj, 0, 8) && $this->ordem === substr($cnpj, 8, 4);

        if (!preg_match(EmpresasComponent::FORMATO_DO_CNPJ, $cnpj) || !$partes) {
            return 'COM_PROMETHEUS_EMPRESAS_ERRO_CNPJ_INVALIDO';
        }

        if (trim((string) $this->razao_social) === '') {
            return 'COM_PROMETHEUS_EMPRESAS_ERRO_RAZAO_SOCIAL';
        }

        if (mb_strlen((string) $this->nome_fantasia) > self::FANTASIA) {
            return 'COM_PROMETHEUS_EMPRESAS_ERRO_NOME_FANTASIA';
        }

        if ((string) $this->cnae === '') {
            $this->cnae = null;
        }

        return mb_strlen((string) $this->observacoes) > self::OBSERVACOES
            ? 'COM_PROMETHEUS_EMPRESAS_ERRO_OBSERVACOES'
            : null;
    }
}
