<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Joomla\CMS\Workflow\Workflow;
use Joomla\Database\DatabaseDriver;
use Joomla\Database\ParameterType;
use Joomla\Database\QueryInterface;
use Joomla\Registry\Registry;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Joomla\Fluxo\TransicaoComHistorico;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\FluxoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Transicao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O fluxo "Prospecção" no com_workflow. O código do status sai da chave do título do estágio
 * (COM_PROMETHEUS_PROSPECCOES_STATUS_<CÓDIGO>), que a semente grava; a transição de exceção tem a marca
 * prometheus_excecao nas opções.
 */
final class FluxoJoomla implements FluxoDaProspeccao
{
    public const PREFIXO_DO_STATUS = 'COM_PROMETHEUS_PROSPECCOES_STATUS_';

    public const MARCA_DA_EXCECAO = 'prometheus_excecao';

    public function __construct(private readonly DatabaseDriver $db)
    {
    }

    public function iniciar(int $id): void
    {
        $fluxo   = $this->fluxo();
        $estagio = (int) $fluxo->getDefaultStageByCategory(0);

        if ($estagio <= 0 || !$fluxo->createAssociation($id, $estagio)) {
            throw new \RuntimeException('fluxo: estágio inicial');
        }
    }

    public function transicao(int $transicaoId): ?Transicao
    {
        $linha = $this->db->setQuery(
            $this->consultaDasTransicoes()
                ->where($this->db->quoteName('t.id') . ' = :id')
                ->bind(':id', $transicaoId, ParameterType::INTEGER)
        )->loadObject();

        return $linha ? self::daLinha($linha) : null;
    }

    public function excecaoPara(string $status): ?int
    {
        $de     = -1;
        $titulo = self::PREFIXO_DO_STATUS . strtoupper($status);
        $linhas = $this->db->setQuery(
            $this->consultaDasTransicoes()
                ->where($this->db->quoteName('t.from_stage_id') . ' = :de')
                ->where($this->db->quoteName('para.title') . ' = :titulo')
                ->bind(':de', $de, ParameterType::INTEGER)
                ->bind(':titulo', $titulo)
        )->loadObjectList();

        foreach ($linhas as $linha) {
            if (self::daLinha($linha)->excecao) {
                return (int) $linha->id;
            }
        }

        return null;
    }

    public function executar(int $id, int $transicaoId): bool
    {
        return TransicaoComHistorico::executar($this->fluxo(), [$id], $transicaoId, $this->db);
    }

    /**
     * @return  string|null  O código do status a partir do título do estágio; null se não é do Prometheus.
     */
    public static function statusDoTitulo(string $titulo): ?string
    {
        return str_starts_with($titulo, self::PREFIXO_DO_STATUS)
            ? strtolower(substr($titulo, \strlen(self::PREFIXO_DO_STATUS))) : null;
    }

    private function fluxo(): Workflow
    {
        return new Workflow(Contexto::PROSPECCOES_PROSPECCAO, Factory::getApplication(), $this->db);
    }

    private function consultaDasTransicoes(): QueryInterface
    {
        $db       = $this->db;
        $contexto = Contexto::PROSPECCOES_PROSPECCAO;
        $ligada   = 1;

        return $db->createQuery()
            ->select($db->quoteName(['t.id', 't.options']))
            ->select($db->quoteName('de.title', 'de_titulo'))
            ->select($db->quoteName('para.title', 'para_titulo'))
            ->from($db->quoteName('#__workflow_transitions', 't'))
            ->join('INNER', $db->quoteName('#__workflows', 'w'), $db->quoteName('w.id') . ' = '
                . $db->quoteName('t.workflow_id'))
            ->join('INNER', $db->quoteName('#__workflow_stages', 'para'), $db->quoteName('para.id') . ' = '
                . $db->quoteName('t.to_stage_id'))
            ->join('LEFT', $db->quoteName('#__workflow_stages', 'de'), $db->quoteName('de.id') . ' = '
                . $db->quoteName('t.from_stage_id'))
            ->where($db->quoteName('w.extension') . ' = :contexto')
            ->where($db->quoteName('t.published') . ' = :ligada')
            ->bind(':contexto', $contexto)
            ->bind(':ligada', $ligada, ParameterType::INTEGER);
    }

    private static function daLinha(object $linha): ?Transicao
    {
        $para = self::statusDoTitulo((string) $linha->para_titulo);

        if ($para === null) {
            return null;
        }

        return new Transicao(
            (int) $linha->id,
            $linha->de_titulo === null ? null : self::statusDoTitulo((string) $linha->de_titulo),
            $para,
            (bool) (new Registry((string) $linha->options))->get(self::MARCA_DA_EXCECAO, false)
        );
    }
}
