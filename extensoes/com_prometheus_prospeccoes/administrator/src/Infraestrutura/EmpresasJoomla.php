<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasService;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\EmpresasDaProspeccao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A empresa da prospecção, pelo serviço público das Empresas.
 */
final class EmpresasJoomla implements EmpresasDaProspeccao
{
    private const OPCAO = 'com_prometheus_empresas';

    public function empresa(int $id): ?array
    {
        $empresa = $this->dados($id);

        return $empresa === null ? null : ['raiz' => $empresa['raiz'], 'ativa' => $empresa['situacao'] === 'ativo'];
    }

    public function nome(int $id): string
    {
        return (string) ($this->dados($id)['razaoSocial'] ?? '');
    }

    /**
     * @return  array{id: int, cnpj: string, raiz: string, razaoSocial: string, sigla: string, uf: string,
     *                porte: string, situacao: string}|null  O que a ficha e os requisitos leem da empresa.
     */
    public function dados(int $id): ?array
    {
        $servico = $this->servico();

        return $servico === null || $id <= 0 ? null : $servico->empresa($id);
    }

    /**
     * @param   list<int>  $ids  Empresas.
     *
     * @return  array<int, array{id: int, cnpj: string, raiz: string, razaoSocial: string, sigla: string, uf: string,
     *          porte: string, situacao: string}>  De uma vez só; vazio sem as Empresas.
     */
    public function dadosDe(array $ids): array
    {
        return (array) $this->servico()?->empresas($ids);
    }

    /**
     * @return  string  A sigla atual da raiz; vazio sem as Empresas ou sem sigla.
     */
    public function sigla(string $raiz): string
    {
        return (string) $this->servico()?->sigla($raiz);
    }

    /**
     * @return  list<int>  As empresas da mesma raiz do CNPJ da empresa dada, ela inclusive; vazia sem as Empresas.
     */
    public function daMesmaRaiz(int $id): array
    {
        $empresa = $this->dados($id);

        return $empresa === null ? [] : (array) $this->servico()?->daRaiz($empresa['raiz']);
    }

    /**
     * @return  list<int>  As empresas da raiz do CNPJ, ativas e inativas; vazia sem as Empresas.
     */
    public function daRaiz(string $raiz): array
    {
        return (array) $this->servico()?->daRaiz($raiz);
    }

    private function servico(): ?EmpresasService
    {
        if (!ComponentHelper::isEnabled(self::OPCAO)) {
            return null;
        }

        $servico = Factory::getApplication()->bootComponent(self::OPCAO);

        return $servico instanceof EmpresasService ? $servico : null;
    }
}
