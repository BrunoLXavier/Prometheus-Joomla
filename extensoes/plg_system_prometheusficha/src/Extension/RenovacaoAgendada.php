<?php

namespace Prometheus\Plugin\System\Ficha\Extension;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Language\Text;
use Prometheus\Biblioteca\Relogio\RelogioDoSistema;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A rotina "renovar as vigências anuais" do agendador (RN-11, decisão 7D): pede ao serviço público das Regras a cópia
 * das vigências por ano civil que faltam no ano de hoje. A regra é das Regras; aqui só a rotina e o registro dela.
 */
final class RenovacaoAgendada
{
    public const ROTINA = 'prometheus.regras.renovar_anuais';

    /**
     * O TASKS_MAP do plugin: o prefixo das chaves de idioma ganha _TITLE e _DESC; o método é o renovar() do plugin.
     */
    public const ROTINAS = [
        self::ROTINA => ['langConstPrefix' => 'PLG_SYSTEM_PROMETHEUSFICHA_TAREFA_RENOVAR', 'method' => 'renovar'],
    ];

    private const IDIOMA = 'plg_system_prometheusficha';

    public function __construct(private readonly CMSApplicationInterface $app)
    {
    }

    /**
     * @return  string  O registro da execução, para o log da tarefa.
     *
     * @throws  \RuntimeException  Regras desligadas: a tarefa sai com falha e o agendador avisa.
     */
    public function executar(): string
    {
        $regras = $this->app->bootComponent('com_prometheus_regras');

        if (!$regras instanceof RegrasService) {
            throw new \RuntimeException('com_prometheus_regras');
        }

        $copiadas = $regras->renovarVigenciasAnuais((new RelogioDoSistema())->agora());

        // O agendador roda na CLI ou na visita de qualquer pessoa, no idioma dela ou no padrão do site; sem o arquivo
        // do plugin nele, o registro sai em pt-BR, idioma de queda do Prometheus (RF-I18N-003).
        $idioma = $this->app->getLanguage();

        if (!$idioma->hasKey('PLG_SYSTEM_PROMETHEUSFICHA_N_VIGENCIAS_COPIADAS')) {
            $idioma->load(self::IDIOMA, JPATH_PLUGINS . '/system/prometheusficha', 'pt-BR');
        }

        return Text::plural('PLG_SYSTEM_PROMETHEUSFICHA_N_VIGENCIAS_COPIADAS', $copiadas);
    }
}
