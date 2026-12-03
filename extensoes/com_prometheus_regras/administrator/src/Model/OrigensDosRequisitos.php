<?php

namespace Prometheus\Component\Regras\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * De onde vem um requisito da transição: as transições dos fluxos do com_workflow que são do Prometheus e os
 * componentes do Prometheus instalados (quem confere). Os títulos dos fluxos e das transições ficam no .sys.ini do
 * componente dono.
 */
final class OrigensDosRequisitos
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  array<int, string>  Id da transição => "Fluxo: transição", traduzidos.
     */
    public function transicoes(): array
    {
        $db        = $this->db;
        $prefixo   = 'com\_prometheus\_%';
        $publicado = 1;
        $linhas    = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['t.id', 't.title', 'w.extension']))
                ->select($db->quoteName('w.title', 'fluxo'))
                ->from($db->quoteName('#__workflow_transitions', 't'))
                ->join('INNER', $db->quoteName('#__workflows', 'w'), $db->quoteName('w.id') . ' = '
                    . $db->quoteName('t.workflow_id'))
                ->where($db->quoteName('w.extension') . ' LIKE :prefixo')
                ->where($db->quoteName('t.published') . ' = :publicado')
                ->bind(':prefixo', $prefixo)
                ->bind(':publicado', $publicado, ParameterType::INTEGER)
                ->order($db->quoteName(['w.title', 't.ordering']))
        )->loadObjectList();

        $transicoes = [];

        foreach ($linhas as $linha) {
            $this->carregarIdioma(strtok((string) $linha->extension, '.') ?: '');
            $transicoes[(int) $linha->id] = Text::sprintf(
                'COM_PROMETHEUS_REGRAS_TRANSICAO_DO_FLUXO',
                Text::_((string) $linha->fluxo),
                Text::_((string) $linha->title)
            );
        }

        return $transicoes;
    }

    /**
     * @return  array<string, string>  Elemento => nome traduzido, dos componentes do Prometheus instalados.
     */
    public function componentes(): array
    {
        $db      = $this->db;
        $prefixo = 'com\_prometheus\_%';
        $tipo    = 'component';
        $nomes   = [];

        $elementos = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('element'))
                ->from($db->quoteName('#__extensions'))
                ->where($db->quoteName('type') . ' = :tipo')
                ->where($db->quoteName('element') . ' LIKE :prefixo')
                ->bind(':tipo', $tipo)
                ->bind(':prefixo', $prefixo)
                ->order($db->quoteName('element'))
        )->loadColumn();

        foreach ($elementos as $elemento) {
            $nomes[(string) $elemento] = $this->nome((string) $elemento);
        }

        return $nomes;
    }

    /**
     * Nome traduzido de um componente (o do seu .sys.ini); sem tradução, o elemento.
     */
    public function nome(string $componente): string
    {
        $this->carregarIdioma($componente);
        $chave = strtoupper($componente);

        return Factory::getApplication()->getLanguage()->hasKey($chave) ? Text::_($chave) : $componente;
    }

    private function carregarIdioma(string $componente): void
    {
        if (preg_match('/^com_prometheus_[a-z0-9_]+$/', $componente)) {
            Factory::getApplication()->getLanguage()->load(
                $componente . '.sys',
                JPATH_ADMINISTRATOR . '/components/' . $componente
            );
        }
    }
}
