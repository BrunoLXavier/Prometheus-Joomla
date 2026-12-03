<?php

namespace Prometheus\Biblioteca\Joomla\Adaptador;

use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Bloqueio\Bloqueio;
use Prometheus\Biblioteca\Bloqueio\Posse;
use Prometheus\Biblioteca\Bloqueio\PrazoDoBloqueio;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\Parametro\RepositorioDeParametros;
use Prometheus\Biblioteca\Relogio\Relogio;
use Prometheus\Biblioteca\Relogio\RelogioDoSistema;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Bloqueio sobre o check-out nativo (checked_out e checked_out_time da tabela do registro) e o último sinal de vida em
 * #__prometheus_bloqueio_sinal, que o plg_system_prometheusbloqueio cria (tarefa 1.8) com as colunas contexto,
 * registro_id, usuario_id e ultimo_sinal (DATETIME em UTC). Enquanto essa tabela não existe, a posse vem sem sinal.
 * O critério é o da tela Bloqueios ativos: checked_out > 0 é posse, mesmo sem checked_out_time (então "desde" fica
 * desconhecido). de() mostra a posse como está no banco; exigir() não aceita a posse vencida pelo parâmetro
 * bloqueio.expira_minutos (RF-BAS-005), que o plg_system_prometheusbloqueio encerra na tarefa agendada.
 */
final class BloqueioJoomla implements Bloqueio
{
    public const TABELA_DE_SINAIS = '#__prometheus_bloqueio_sinal';

    public const PARAMETRO_DO_PRAZO = 'bloqueio.expira_minutos';

    private ?bool $temSinais = null;

    /**
     * Se o erro ao ler o prazo já foi para o log nesta requisição: a faixa, o sinal e cada registro da tarefa
     * agendada leem o prazo, e um erro só basta.
     */
    private static bool $erroDoPrazoRegistrado = false;

    private readonly Relogio $relogio;

    /**
     * @param   DatabaseInterface      $db       Banco do Joomla.
     * @param   array<string, string>  $tabelas  Tabela de cada contexto (com_prometheus_x.entidade => #__tabela).
     * @param   Relogio|null           $relogio  Hora de agora; o do sistema se não vier.
     */
    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly array $tabelas,
        ?Relogio $relogio = null
    ) {
        $this->relogio = $relogio ?? new RelogioDoSistema();
    }

    public function de(string $contexto, int $id): ?Posse
    {
        $tabela = $this->tabelas[$contexto] ?? throw new \InvalidArgumentException('contexto: ' . $contexto);
        $db     = $this->db;

        $linha = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['checked_out', 'checked_out_time']))
                ->from($db->quoteName($tabela))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject();

        if (!$linha || (int) $linha->checked_out <= 0) {
            return null;
        }

        $usuario = (int) $linha->checked_out;

        $desde   = $linha->checked_out_time ? $this->utc((string) $linha->checked_out_time) : null;

        return new Posse($usuario, $desde, $this->ultimoSinal($contexto, $id, $usuario));
    }

    public function exigir(string $contexto, int $id, int $usuarioId): void
    {
        $posse = $this->de($contexto, $id);

        if ($posse === null || $posse->usuarioId !== $usuarioId) {
            throw new SemBloqueio($posse);
        }

        if ($this->prazo()?->venceu($posse)) {
            throw new SemBloqueio(null);
        }
    }

    /**
     * O prazo de agora, pelo parâmetro bloqueio.expira_minutos do com_prometheus_regras (alcançado pela porta
     * RepositorioDeParametros da biblioteca, que a classe Extension dele implementa).
     *
     * @return  PrazoDoBloqueio|null  null sem o componente ou sem vigência do parâmetro: então nenhuma posse vence.
     */
    public function prazo(): ?PrazoDoBloqueio
    {
        $agora = $this->relogio->agora();

        try {
            $regras  = Factory::getApplication()->bootComponent('com_prometheus_regras');
            $minutos = $regras instanceof RepositorioDeParametros
                ? (int) $regras->porCodigo(self::PARAMETRO_DO_PRAZO)->valorEm($agora)
                : 0;
        } catch (\Throwable $erro) {
            if (!self::$erroDoPrazoRegistrado) {
                self::$erroDoPrazoRegistrado = true;
                Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
                Log::add(self::PARAMETRO_DO_PRAZO . ': ' . $erro->getMessage(), Log::ERROR, 'prometheus');
            }

            return null;
        }

        return $minutos > 0 ? new PrazoDoBloqueio($minutos, $agora) : null;
    }

    private function ultimoSinal(string $contexto, int $id, int $usuario): ?\DateTimeImmutable
    {
        if (!$this->temSinais()) {
            return null;
        }

        $db    = $this->db;
        $sinal = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('ultimo_sinal'))
                ->from($db->quoteName(self::TABELA_DE_SINAIS))
                ->where($db->quoteName('contexto') . ' = :contexto')
                ->where($db->quoteName('registro_id') . ' = :id')
                ->where($db->quoteName('usuario_id') . ' = :usuario')
                ->bind(':contexto', $contexto)
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':usuario', $usuario, ParameterType::INTEGER)
        )->loadResult();

        return $sinal ? $this->utc((string) $sinal) : null;
    }

    private function temSinais(): bool
    {
        $this->temSinais ??= \in_array(
            $this->db->replacePrefix(self::TABELA_DE_SINAIS),
            $this->db->getTableList(),
            true
        );

        return $this->temSinais;
    }

    private function utc(string $data): \DateTimeImmutable
    {
        return new \DateTimeImmutable($data, new \DateTimeZone('UTC'));
    }
}
