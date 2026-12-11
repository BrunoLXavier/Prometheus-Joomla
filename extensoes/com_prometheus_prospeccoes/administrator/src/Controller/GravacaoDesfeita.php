<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Controller;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O save() do núcleo recusou sem exceção (validação ou tabela) depois de as tags novas serem criadas: lançada só para
 * a transação desfazer a criação. A mensagem e o redirecionamento já são os do núcleo.
 */
final class GravacaoDesfeita extends \RuntimeException
{
}
