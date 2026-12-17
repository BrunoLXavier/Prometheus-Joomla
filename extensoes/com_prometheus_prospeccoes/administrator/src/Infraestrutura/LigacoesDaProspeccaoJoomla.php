<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosService;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\LigacoesDaProspeccao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As pessoas e as empresas vinculadas no banco do Joomla; gravar troca todas as linhas da prospecção.
 */
final class LigacoesDaProspeccaoJoomla implements LigacoesDaProspeccao
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function cabeca(int $id): array
    {
        $db    = $this->db;
        $linha = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['empresa_id', 'lider_id', 'agente_negocios_id']))
                ->from($db->quoteName(Tabelas::PROSPECCOES))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject();

        return [
            'empresa' => (int) ($linha->empresa_id ?? 0),
            'lider'   => (int) ($linha->lider_id ?? 0),
            'agente'  => (int) ($linha->agente_negocios_id ?? 0),
        ];
    }

    public function pessoas(int $id): array
    {
        return array_map(
            fn (object $p) => [
                'colaborador' => (int) $p->colaborador_id,
                'contato'     => (int) $p->contato_id,
                'grupo'       => (string) $p->grupo,
                'pontoFocal'  => (bool) $p->ponto_focal,
            ],
            $this->linhas(Tabelas::PESSOAS, ['colaborador_id', 'contato_id', 'grupo', 'ponto_focal'], $id)
        );
    }

    public function gravarPessoas(int $id, array $pessoas): void
    {
        $this->apagar(Tabelas::PESSOAS, $id);

        foreach ($pessoas as $pessoa) {
            $linha = (object) [
                'prospeccao_id'  => $id,
                'colaborador_id' => $pessoa['colaborador'] ?: null,
                'contato_id'     => $pessoa['contato'] ?: null,
                'grupo'          => $pessoa['grupo'],
                'ponto_focal'    => (int) $pessoa['pontoFocal'],
            ];
            $this->db->insertObject(Tabelas::PESSOAS, $linha);
        }
    }

    public function empresas(int $id): array
    {
        return array_map(
            fn (object $e) => ['empresa' => (int) $e->empresa_id, 'papel' => (string) $e->papel],
            $this->linhas(Tabelas::EMPRESAS, ['empresa_id', 'papel'], $id)
        );
    }

    public function gravarEmpresas(int $id, array $empresas): void
    {
        $this->apagar(Tabelas::EMPRESAS, $id);

        foreach ($empresas as $empresa) {
            $linha = (object) [
                'prospeccao_id' => $id,
                'empresa_id'    => $empresa['empresa'],
                'papel'         => $empresa['papel'],
            ];
            $this->db->insertObject(Tabelas::EMPRESAS, $linha);
        }
    }

    public function parceiros(int $id): array
    {
        $db = $this->db;

        return array_map('intval', $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('empresa_id'))
                ->from($db->quoteName(Tabelas::PARCEIROS))
                ->where($db->quoteName('prospeccao_id') . ' = :id')
                ->where($db->quoteName('ativo') . ' = 1')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->order($db->quoteName('id'))
        )->loadColumn());
    }

    public function empresasDosContatos(array $contatos): array
    {
        if ($contatos === [] || !ComponentHelper::isEnabled('com_prometheus_contatos')) {
            return [];
        }

        $servico = Factory::getApplication()->bootComponent('com_prometheus_contatos');

        if (!$servico instanceof ContatosService) {
            return [];
        }

        return array_map(
            fn (array $empresas) => array_map(fn (array $e) => (int) $e['empresa_id'], $empresas),
            $servico->empresasDosContatos($contatos)
        );
    }

    /**
     * @param   list<string>  $colunas
     *
     * @return  list<object>
     */
    private function linhas(string $tabela, array $colunas, int $id): array
    {
        $db = $this->db;

        return $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName($colunas))
                ->from($db->quoteName($tabela))
                ->where($db->quoteName('prospeccao_id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->order($db->quoteName('id'))
        )->loadObjectList();
    }

    private function apagar(string $tabela, int $id): void
    {
        $db = $this->db;

        // Linhas de ligação, não registros de negócio: a gravação da seção as troca, com a auditoria do antes e depois.
        $db->setQuery(
            $db->createQuery()
                ->delete($db->quoteName($tabela))
                ->where($db->quoteName('prospeccao_id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->execute();
    }
}
