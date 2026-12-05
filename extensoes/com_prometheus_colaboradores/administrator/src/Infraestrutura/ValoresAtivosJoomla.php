<?php

namespace Prometheus\Component\Colaboradores\Administrator\Infraestrutura;

use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Component\Colaboradores\Administrator\Aplicacao\Porta\ValoresAtivos;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os domínios pelo serviço público da Configuração (bootComponent), com o código exato. Sem ela, nenhum código
 * confere: recusa.
 */
final class ValoresAtivosJoomla implements ValoresAtivos
{
    public function ativo(string $dominio, string $codigo): bool
    {
        $fonte = Fontes::dosCampos();

        if ($fonte === null) {
            return false;
        }

        try {
            $valor = $fonte->valor($dominio, $codigo);

            // A busca no banco não diferencia maiúsculas: "C" acharia o "c" do domínio e gravaria outro código.
            return $valor->codigo() === $codigo && $valor->ativo();
        } catch (\DomainException) {
            return false;
        }
    }
}
