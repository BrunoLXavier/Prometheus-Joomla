<?php

namespace Prometheus\Component\Termos\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Prometheus\Component\Termos\Administrator\Aplicacao\Porta\Dicionario;
use Prometheus\Component\Termos\Administrator\Dominio\ConferenciaDeSinonimos;
use Prometheus\Component\Termos\Administrator\Extension\Pendencia;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Traduções pendentes (RF-I18N-004): as dos arquivos de idioma, as dos cadastros e as dos modelos de e-mail, conferidas
 * contra o dicionário em vigor. Montadas a cada pedido: são poucas centenas de chaves por idioma.
 */
final class PendenciasDeTraducao
{
    public function __construct(
        private readonly Dicionario $dicionario,
        private readonly ArquivosDeIdioma $arquivos,
        private readonly DatabaseInterface $db
    ) {
    }

    /**
     * @return  list<Pendencia>
     */
    public function todas(): array
    {
        $conferencia = new ConferenciaDeSinonimos($this->dicionario->ativos());

        return array_merge(
            (new PendenciasDosCadastros($this->db, $conferencia))->todas(),
            (new PendenciasDosArquivos($this->arquivos, $conferencia))->todas()
        );
    }
}
