<?php

namespace Prometheus\Component\Termos\Administrator\Model;

use Joomla\CMS\Factory;
use Prometheus\Biblioteca\Joomla\Mvc\ModeloDeLista;
use Prometheus\Component\Termos\Administrator\Extension\TermosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Traduções pendentes (RF-I18N-004): montadas em memória a cada pedido pelo serviço do componente, filtradas por
 * idioma, origem e texto, e paginadas como as outras listas.
 */
class TraducoesModel extends ModeloDeLista
{
    protected const string OPCAO = TermosComponent::OPCAO;

    /** Campos da pendência por que a lista se ordena; o primeiro é a ordem padrão. */
    private const ORDENAVEIS = ['texto', 'origem', 'idioma', 'onde'];

    /**
     * @var list<\Prometheus\Component\Termos\Administrator\Extension\Pendencia>|null
     */
    private ?array $filtradas = null;

    /**
     * @var list<\Prometheus\Component\Termos\Administrator\Extension\Pendencia>|null
     */
    private ?array $todas = null;

    /**
     * @param   mixed  ...$argumentos  Os do construtor do ListModel, repassados sem mudança.
     */
    public function __construct(mixed ...$argumentos)
    {
        parent::__construct(...$argumentos);

        $this->filter_fields = self::ORDENAVEIS;
    }

    /**
     * @param   string|null  $ordering   Ordem.
     * @param   string|null  $direction  Direção.
     *
     * @return  void
     */
    protected function populateState($ordering = null, $direction = null)
    {
        parent::populateState($ordering ?? self::ORDENAVEIS[0], $direction ?? 'ASC');
    }

    /**
     * @param   string  $id  Prefixo.
     *
     * @return  string
     */
    protected function getStoreId($id = '')
    {
        return parent::getStoreId($id . ':' . $this->getState('filter.idioma') . ':' . $this->getState('filter.origem')
            . ':' . $this->getState('filter.search') . ':' . $this->getState('list.fullordering'));
    }

    /**
     * @return  list<\Prometheus\Component\Termos\Administrator\Extension\Pendencia>
     */
    public function getItems()
    {
        return \array_slice($this->filtradas(), (int) $this->getStart(), (int) $this->getState('list.limit') ?: null);
    }

    /**
     * @return  int
     */
    public function getTotal()
    {
        return \count($this->filtradas());
    }

    /**
     * @return  array<string, int>  Idioma => quantas pendências, sem os filtros (o quadro do topo).
     */
    public function porIdioma(): array
    {
        $contagem = ['pt-BR' => 0, 'en-US' => 0, 'es-ES' => 0];

        foreach ($this->todas() as $pendencia) {
            $contagem[$pendencia->idioma] = ($contagem[$pendencia->idioma] ?? 0) + 1;
        }

        return $contagem;
    }

    /**
     * @return  list<\Prometheus\Component\Termos\Administrator\Extension\Pendencia>
     */
    private function filtradas(): array
    {
        if ($this->filtradas !== null) {
            return $this->filtradas;
        }

        $idioma = (string) $this->getState('filter.idioma');
        $origem = (string) $this->getState('filter.origem');
        $busca  = mb_strtolower(trim((string) $this->getState('filter.search')));

        $filtradas = array_values(array_filter(
            $this->todas(),
            fn ($p) => ($idioma === '' || $p->idioma === $idioma) && ($origem === '' || $p->origem === $origem)
                && ($busca === '' || str_contains(mb_strtolower($p->texto . ' ' . $p->onde), $busca))
        ));

        return $this->filtradas = $this->ordenadas($filtradas);
    }

    /**
     * A lista vem do serviço, em memória: ordena aqui, pelo campo da coluna e, no empate, pelo texto.
     *
     * @param   list<\Prometheus\Component\Termos\Administrator\Extension\Pendencia>  $pendencias
     *
     * @return  list<\Prometheus\Component\Termos\Administrator\Extension\Pendencia>
     */
    private function ordenadas(array $pendencias): array
    {
        $campo = (string) $this->getState('list.ordering');
        $campo = \in_array($campo, self::ORDENAVEIS, true) ? $campo : self::ORDENAVEIS[0];
        $sinal = strtoupper((string) $this->getState('list.direction')) === 'DESC' ? -1 : 1;

        usort($pendencias, fn ($a, $b) => $sinal
            * (strnatcasecmp($a->{$campo}, $b->{$campo}) ?: strnatcasecmp($a->texto, $b->texto)));

        return $pendencias;
    }

    /**
     * @return  list<\Prometheus\Component\Termos\Administrator\Extension\Pendencia>
     */
    private function todas(): array
    {
        if ($this->todas === null) {
            /** @var TermosComponent $componente */
            $componente  = Factory::getApplication()->bootComponent(TermosComponent::OPCAO);
            $this->todas = $componente->pendencias();
        }

        return $this->todas;
    }
}
