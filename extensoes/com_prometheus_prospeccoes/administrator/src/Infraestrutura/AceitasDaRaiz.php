<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Empresa nova (RN-25), pela pergunta das Empresas: quantas prospecções ativas da raiz do CNPJ (a empresa principal)
 * estão em Aceita com a data da decisão do aceite no período. Aceita é status final; a data é a do aceite gravado na
 * mesma transação da mudança.
 */
final class AceitasDaRaiz
{
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly EmpresasJoomla $empresas,
        private readonly EstagiosDoFluxo $estagios
    ) {
    }

    public function desde(string $raiz, \DateTimeImmutable $inicio): int
    {
        $ids     = $this->empresas->daRaiz($raiz);
        $estagio = $this->estagios->estagio(Etapas::ACEITA);

        if ($ids === [] || $estagio <= 0) {
            return 0;
        }

        $db       = $this->db;
        $contexto = Contexto::PROSPECCOES_PROSPECCAO;
        $ativo    = Situacao::Ativo->value;
        $dia      = $inicio->format('Y-m-d');

        return (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName(Tabelas::PROSPECCOES, 'p'))
                ->join('INNER', $db->quoteName('#__workflow_associations', 'a'), $db->quoteName('a.item_id') . ' = '
                    . $db->quoteName('p.id') . ' AND ' . $db->quoteName('a.extension') . ' = :contexto')
                ->whereIn($db->quoteName('p.empresa_id'), $ids)
                ->where($db->quoteName('a.stage_id') . ' = ' . $estagio)
                ->where($db->quoteName('p.situacao') . ' = :ativo')
                ->where($db->quoteName('p.data_decisao') . ' >= :inicio')
                ->bind(':contexto', $contexto)
                ->bind(':ativo', $ativo)
                ->bind(':inicio', $dia)
        )->loadResult();
    }
}
