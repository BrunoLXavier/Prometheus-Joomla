<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Extension;

use Joomla\Database\DatabaseDriver;
use Prometheus\Component\Prospeccoes\Administrator\Infraestrutura\BuscaPelaIdentificacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A prospecção em telas de outros componentes (BuscaDeRelacao da biblioteca): o rótulo é a identificação, e a busca
 * acha pela identificação.
 */
trait FonteDaProspeccao
{
    public function rotulo(string $entidade, int $id): ?string
    {
        return $entidade === 'prospeccao' ? ($this->consulta()->prospeccao($id)['identificacao'] ?? null) : null;
    }

    /**
     * @return  list<int>
     */
    public function registrosDaBusca(string $entidade, string $texto): array
    {
        if ($entidade !== 'prospeccao') {
            return [];
        }

        return (new BuscaPelaIdentificacao($this->container->get(DatabaseDriver::class), $this->consulta()))
            ->ids($texto);
    }
}
