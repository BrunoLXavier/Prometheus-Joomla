<?php

namespace Prometheus\Biblioteca\Joomla\Instalacao;

use Joomla\CMS\Table\Extension;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Joomla\Config\PadroesDoConfig;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As Opções (params) de um componente instalado, gravadas pela tabela Extension do núcleo, nunca por SQL direto. Só
 * preenchem o que está vazio: o que o Administrador escolheu fica.
 */
final class OpcoesDoComponente
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * Os padrões do config.xml, que o instalador do Joomla não grava (ADR 0012), em componente de Opções vazias.
     *
     * @throws  \RuntimeException  Se não gravou.
     */
    public function gravarPadroes(Extension $componente): void
    {
        if (!\in_array($componente->params, ['', '{}'], true)) {
            return;
        }

        try {
            $config  = JPATH_ADMINISTRATOR . '/components/' . $componente->element . '/config.xml';
            $padroes = PadroesDoConfig::ler($config);
        } catch (\RuntimeException) {
            return;
        }

        $componente->params = (string) json_encode((object) $padroes);

        if (!$componente->store()) {
            throw new \RuntimeException((string) $componente->element);
        }
    }

    /**
     * @param   array<string, string>  $valores  Campo => valor, gravados só nos campos vazios.
     *
     * @throws  \RuntimeException  Se não gravou.
     */
    public function preencherVazios(string $componente, array $valores): void
    {
        $extensao = new Extension($this->db);

        if (!$extensao->load(['type' => 'component', 'element' => $componente])) {
            return;
        }

        $opcoes = json_decode((string) $extensao->params, true) ?: [];
        $antes  = $opcoes;

        foreach ($valores as $campo => $valor) {
            if (empty($opcoes[$campo])) {
                $opcoes[$campo] = $valor;
            }
        }

        if ($opcoes === $antes) {
            return;
        }

        $extensao->params = (string) json_encode($opcoes);

        if (!$extensao->store()) {
            throw new \RuntimeException($componente);
        }
    }
}
