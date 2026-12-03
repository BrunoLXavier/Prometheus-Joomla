<?php

namespace Prometheus\Biblioteca\Joomla\Adaptador;

use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Bloqueio\EncerrarBloqueioVencido;
use Prometheus\Biblioteca\Joomla\Idioma;
use Prometheus\Biblioteca\Relogio\RelogioDoSistema;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Monta o EncerrarBloqueioVencido com os adaptadores do Joomla para as tabelas dadas e o executa com o prazo de agora.
 * Quem usa: a tarefa agendada do plg_system_prometheusbloqueio, para todos os registros abertos, e o check-out da ficha
 * (ModeloDeFicha), para o registro que alguém tenta abrir.
 */
final class ExpiracaoDoBloqueio
{
    private readonly BloqueioJoomla $bloqueio;

    private readonly EncerrarBloqueioVencido $caso;

    /**
     * @param   DatabaseInterface      $db       Banco do Joomla.
     * @param   array<string, string>  $tabelas  Tabela de cada contexto (com_prometheus_x.entidade => #__tabela).
     */
    public function __construct(DatabaseInterface $db, array $tabelas)
    {
        $relogio        = new RelogioDoSistema();
        $this->bloqueio = new BloqueioJoomla($db, $tabelas, $relogio);
        $this->caso     = new EncerrarBloqueioVencido(
            $this->bloqueio,
            new LiberacaoDoBloqueioJoomla($db, $tabelas),
            new AuditoriaJoomla($db, $relogio),
            new TransacaoJoomla($db)
        );
    }

    /**
     * @param   string  $contexto  com_prometheus_<capacidade>.<entidade>.
     * @param   int     $id        Registro.
     *
     * @return  bool  Se a posse estava vencida e foi encerrada; sem o parâmetro do prazo, nada vence.
     */
    public function encerrarSeVencido(string $contexto, int $id): bool
    {
        $prazo = $this->bloqueio->prazo();

        if ($prazo === null) {
            return false;
        }

        Idioma::carregar();

        return $this->caso->executar(
            $contexto,
            $id,
            $prazo,
            Text::plural('LIB_PROMETHEUS_BLOQUEIO_SEM_SINAL', $prazo->minutos)
        );
    }
}
