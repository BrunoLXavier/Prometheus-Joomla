<?php

namespace Prometheus\Component\Termos\Administrator\Aplicacao;

use Prometheus\Biblioteca\Bloqueio\Posse;

/**
 * A importação mudaria termos que outra pessoa tem abertos para edição (RF-BAS-003 a 007): ela é recusada inteira,
 * na prévia e ao aplicar, e nada é gravado. Quem importa espera a pessoa fechar a ficha e envia o arquivo de novo.
 */
final class TermosEmEdicao extends \DomainException
{
    /**
     * @param   array<string, Posse|null>  $termos  Código do termo => quem o edita (null se a posse mudou de mãos
     *                                               entre a leitura e a gravação).
     */
    public function __construct(public readonly array $termos)
    {
        parent::__construct('TERMOS_EM_EDICAO');
    }
}
