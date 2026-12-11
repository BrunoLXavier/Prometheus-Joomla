<?php

namespace Prometheus\Component\Regras\Administrator\Infraestrutura;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Regras\Administrator\Dominio\SituacaoDaDispensa;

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
     * @return  list<array{id: int, codigo: string, componente: string, grupoDispensa: int}>  Os requisitos ativos da
     *          transição, de componentes ligados.
     */
    public function daTransicao(int $transicaoId): array
    {
        $db    = $this->db;
        $ativo = Situacao::Ativo->value;

        $linhas = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'codigo', 'componente', 'grupo_dispensa']))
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
                    'id'            => (int) $linha->id,
                    'codigo'        => (string) $linha->codigo,
                    'componente'    => (string) $linha->componente,
                    'grupoDispensa' => (int) $linha->grupo_dispensa,
                ];
            }
        }

        return $requisitos;
    }

    /**
     * @return  list<string>  Códigos dos requisitos ativos da transição com dispensa ativa para o registro. A dispensa
     *          concedida vale até encerrar, mesmo que o grupo de dispensa do requisito mude depois (decisão 5B).
     */
    public function dispensados(int $transicaoId, string $contexto, int $registroId): array
    {
        $db       = $this->db;
        $ativo    = Situacao::Ativo->value;
        $ativa    = SituacaoDaDispensa::Ativa->value;
        $consulta = $db->createQuery()
            ->select('DISTINCT ' . $db->quoteName('r.codigo'))
            ->from($db->quoteName(self::DISPENSAS, 'd'))
            ->join('INNER', $db->quoteName(self::REQUISITOS, 'r'), $db->quoteName('r.id') . ' = '
                . $db->quoteName('d.requisito_id'))
            ->where($db->quoteName('r.transicao_id') . ' = :transicao')
            ->where($db->quoteName('r.situacao') . ' = :ativo')
            ->where($db->quoteName('d.contexto') . ' = :contexto')
            ->where($db->quoteName('d.registro_id') . ' = :registro')
            ->where($db->quoteName('d.situacao') . ' = :ativa')
            ->bind(':transicao', $transicaoId, ParameterType::INTEGER)
            ->bind(':ativo', $ativo)
            ->bind(':contexto', $contexto)
            ->bind(':registro', $registroId, ParameterType::INTEGER)
            ->bind(':ativa', $ativa);

        return array_map('strval', $db->setQuery($consulta)->loadColumn());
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
