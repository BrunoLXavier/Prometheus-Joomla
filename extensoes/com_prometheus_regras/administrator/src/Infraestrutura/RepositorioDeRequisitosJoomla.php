<?php

namespace Prometheus\Component\Regras\Administrator\Infraestrutura;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Valor\Situacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Requisitos das transições (RF-REG-002, RN-71) em #__prometheus_regras_requisito_transicao e as dispensas concedidas
 * em _dispensa. O requisito de um componente desligado ou desinstalado não vale (RF-TEM-003): a tela o mostra
 * com aviso.
 */
final class RepositorioDeRequisitosJoomla
{
    public const REQUISITOS = '#__prometheus_regras_requisito_transicao';
    public const DISPENSAS  = '#__prometheus_regras_dispensa';

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  list<array{codigo: string, componente: string, grupoDispensa: int}>  Os requisitos ativos da transição,
     *          de componentes ligados.
     */
    public function daTransicao(int $transicaoId): array
    {
        $db    = $this->db;
        $ativo = Situacao::Ativo->value;

        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['codigo', 'componente', 'grupo_dispensa']))
                ->from($db->quoteName(self::REQUISITOS))
                ->where($db->quoteName('transicao_id') . ' = :transicao')
                ->where($db->quoteName('situacao') . ' = :ativo')
                ->bind(':transicao', $transicaoId, ParameterType::INTEGER)
                ->bind(':ativo', $ativo)
                ->order($db->quoteName('id'))
        )->loadObjectList();

        $requisitos = [];

        foreach ($linhas as $linha) {
            if (ComponentHelper::isEnabled((string) $linha->componente)) {
                $requisitos[] = [
                    'codigo'        => (string) $linha->codigo,
                    'componente'    => (string) $linha->componente,
                    'grupoDispensa' => (int) $linha->grupo_dispensa,
                ];
            }
        }

        return $requisitos;
    }

    /**
     * Quantas dispensas o requisito já tem (a exclusão definitiva dele as perderia).
     */
    public function dispensas(int $requisitoId): int
    {
        $db = $this->db;

        return (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName(self::DISPENSAS))
                ->where($db->quoteName('requisito_id') . ' = :requisito')
                ->bind(':requisito', $requisitoId, ParameterType::INTEGER)
        )->loadResult();
    }
}
