<?php

namespace Prometheus\Component\Auditoria\Administrator\Infraestrutura;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Log\Log;
use Prometheus\Biblioteca\Joomla\Mvc\RegistrosComBloqueio;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As tabelas com check-out dos componentes do Prometheus ligados, pelo serviço público de cada um
 * (RegistrosComBloqueio): a auditoria não conhece as classes nem as tabelas deles por conta própria.
 */
final class MapaDosBloqueios
{
    private const PREFIXO = 'com_prometheus_';

    /**
     * @var array<string, string>|null
     */
    private ?array $tabelas = null;

    public function __construct(private readonly CMSApplicationInterface $app)
    {
    }

    /**
     * @return  array<string, string>  Contexto => tabela (#__...).
     */
    public function tabelas(): array
    {
        if ($this->tabelas !== null) {
            return $this->tabelas;
        }

        $tabelas = [];

        foreach (array_keys(ComponentHelper::getComponents()) as $opcao) {
            if (str_starts_with($opcao, self::PREFIXO)) {
                $tabelas += $this->doComponente($opcao);
            }
        }

        return $this->tabelas = $tabelas;
    }

    public function contextoDa(string $tabela): ?string
    {
        $contexto = array_search($tabela, $this->tabelas(), true);

        return $contexto === false ? null : $contexto;
    }

    /**
     * Componente que não inicia não derruba a lista: fica de fora, com a falha no log.
     *
     * @return  array<string, string>
     */
    private function doComponente(string $opcao): array
    {
        try {
            $componente = $this->app->bootComponent($opcao);
        } catch (\Throwable $erro) {
            Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
            Log::add($opcao . ': ' . $erro->getMessage(), Log::ERROR, 'prometheus');

            return [];
        }

        return $componente instanceof RegistrosComBloqueio ? $componente->tabelasComBloqueio() : [];
    }
}
