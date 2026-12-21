<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresService;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosService;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\NomesDosColaboradores;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\PessoasAtivas;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Colaboradores e contatos ativos, pelos serviços públicos dos dois cadastros. Sem o cadastro, ninguém está ativo.
 * Também o nome do colaborador, para a trilha da troca do responsável pela execução.
 */
final class PessoasAtivasJoomla implements PessoasAtivas, NomesDosColaboradores
{
    public function nome(int $colaboradorId): string
    {
        $servico = $this->servico('com_prometheus_colaboradores');

        return $servico instanceof ColaboradoresService
            ? (string) ($servico->colaborador($colaboradorId)['nome'] ?? '') : '';
    }

    public function colaboradores(array $ids): array
    {
        $servico = $this->servico('com_prometheus_colaboradores');

        if (!$servico instanceof ColaboradoresService) {
            return [];
        }

        return array_values(array_filter(
            array_unique(array_map('intval', $ids)),
            fn (int $id) => $id > 0 && ($servico->colaborador($id)['situacao'] ?? '') === 'ativo'
        ));
    }

    public function contatos(array $ids): array
    {
        $servico = $this->servico('com_prometheus_contatos');

        return $servico instanceof ContatosService && $ids !== [] ? $servico->ativos($ids) : [];
    }

    private function servico(string $opcao): ?object
    {
        return ComponentHelper::isEnabled($opcao) ? Factory::getApplication()->bootComponent($opcao) : null;
    }
}
