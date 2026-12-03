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
 * preenchem o que está vazio ou abaixo do mínimo: o que o Administrador escolheu fica.
 */
final class OpcoesDoComponente
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * As Opções ainda vazias: o Administrador nunca as gravou, nem a instalação gravou os padrões.
     */
    public static function vazias(Extension $componente): bool
    {
        return \in_array((string) $componente->params, ['', '{}'], true);
    }

    /**
     * Os padrões do config.xml, que o instalador do Joomla não grava (ADR 0012), em componente de Opções vazias.
     *
     * @throws  \RuntimeException  config.xml ausente ou ilegível, ou Opções que não gravaram.
     */
    public function gravarPadroes(Extension $componente): void
    {
        if (!self::vazias($componente)) {
            return;
        }

        $config              = JPATH_ADMINISTRATOR . '/components/' . $componente->element . '/config.xml';
        $componente->params = (string) json_encode((object) PadroesDoConfig::ler($config));

        if (!$componente->store()) {
            throw new \RuntimeException((string) $componente->element);
        }
    }

    /**
     * Só depois dos padrões: com as Opções ainda vazias, gravar estes campos tiraria do componente a marca de
     * "Opções nunca gravadas" e os padrões não se gravariam mais.
     *
     * @param   array<string, string>  $valores  Campo => valor, gravados só nos campos vazios.
     *
     * @throws  \RuntimeException  Opções ainda vazias (os padrões faltam) ou que não gravaram.
     */
    public function preencherVazios(string $componente, array $valores): void
    {
        $extensao = new Extension($this->db);

        if (!$extensao->load(['type' => 'component', 'element' => $componente])) {
            return;
        }

        if (self::vazias($extensao)) {
            throw new \RuntimeException($componente);
        }

        $this->alterar($extensao, static function (array $opcoes) use ($valores): array {
            foreach ($valores as $campo => $valor) {
                if (empty($opcoes[$campo])) {
                    $opcoes[$campo] = $valor;
                }
            }

            return $opcoes;
        });
    }

    /**
     * @param   array<string, int>  $minimos  Campo => mínimo; o campo ausente ou abaixo dele passa a valer o mínimo.
     *
     * @throws  \RuntimeException  Componente que não existe ou Opções que não gravaram.
     */
    public function elevarAoMinimo(string $componente, array $minimos): void
    {
        $extensao = new Extension($this->db);

        if (!$extensao->load(['type' => 'component', 'element' => $componente])) {
            throw new \RuntimeException($componente);
        }

        $this->alterar($extensao, static function (array $opcoes) use ($minimos): array {
            foreach ($minimos as $campo => $minimo) {
                $opcoes[$campo] = max((int) ($opcoes[$campo] ?? 0), $minimo);
            }

            return $opcoes;
        });
    }

    /**
     * @param   \Closure(array<string, mixed>): array<string, mixed>  $mudar  As Opções lidas => as Opções a gravar.
     *
     * @throws  \RuntimeException  Opções que não gravaram.
     */
    private function alterar(Extension $extensao, \Closure $mudar): void
    {
        $antes  = json_decode((string) $extensao->params, true) ?: [];
        $opcoes = $mudar($antes);

        if ($opcoes === $antes) {
            return;
        }

        $extensao->params = (string) json_encode($opcoes);

        if (!$extensao->store()) {
            throw new \RuntimeException((string) $extensao->element);
        }
    }
}
