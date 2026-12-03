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

    /**
     * @var list<\Prometheus\Component\Termos\Administrator\Extension\Pendencia>|null
     */
    private ?array $filtradas = null;

    /**
     * @var list<\Prometheus\Component\Termos\Administrator\Extension\Pendencia>|null
     */
    private ?array $todas = null;

    /**
     * @param   string  $id  Prefixo.
     *
     * @return  string
     */
    protected function getStoreId($id = '')
    {
        return parent::getStoreId($id . ':' . $this->getState('filter.idioma') . ':' . $this->getState('filter.origem')
            . ':' . $this->getState('filter.search'));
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

        return $this->filtradas = array_values(array_filter(
            $this->todas(),
            fn ($p) => ($idioma === '' || $p->idioma === $idioma) && ($origem === '' || $p->origem === $origem)
                && ($busca === '' || str_contains(mb_strtolower($p->texto . ' ' . $p->onde), $busca))
        ));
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
