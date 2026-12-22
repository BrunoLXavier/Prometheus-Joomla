<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As prospecções pela identificação que a tela mostra (SIGLA-NNN/AAAA), para a busca de outra lista (as Dispensas):
 * o número e o ano filtram no banco e a identificação inteira, com a sigla atual da raiz, confere cada uma.
 */
final class BuscaPelaIdentificacao
{
    /** Quantas prospecções o número e o ano podem trazer para conferir a identificação. */
    // O corte porque cada candidata monta a identificação no PHP e vai num IN: "1" sozinho casaria com quase todas.
    private const CANDIDATAS = 200;

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly ConsultaDasProspeccoes $consulta
    ) {
    }

    /**
     * @return  list<int>  As prospecções cuja identificação contém o texto; vazia se o texto não tem algarismo (só a
     *                     sigla acharia todas as da empresa: isso é a busca da lista das Prospecções).
     */
    public function ids(string $texto): array
    {
        $texto = trim($texto);

        if (!preg_match('/\d/', $texto)) {
            return [];
        }

        $posicao = strrpos($texto, '-');
        $numero  = $posicao === false ? $texto : substr($texto, $posicao + 1);
        $termo   = '%' . $this->db->escape($numero, true) . '%';
        $db      = $this->db;
        $linhas  = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'empresa_id', 'numero_cliente', 'ano']))
                ->from($db->quoteName(Tabelas::PROSPECCOES))
                ->where('CONCAT(LPAD(' . $db->quoteName('numero_cliente') . ', 3, 0), ' . $db->quote('/') . ', '
                    . $db->quoteName('ano') . ') LIKE :termo')
                ->bind(':termo', $termo),
            0,
            self::CANDIDATAS
        )->loadObjectList();

        $ids = [];

        foreach ($linhas as $linha) {
            if (mb_stripos($this->consulta->identificacao($linha), $texto) !== false) {
                $ids[] = (int) $linha->id;
            }
        }

        return $ids;
    }
}
