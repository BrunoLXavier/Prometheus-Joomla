<?php

namespace Prometheus\Plugin\System\Ficha\Extension;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Language\Text;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A tarefa diária do plugin no agendador (TASKS_MAP): a renovação das vigências por ano civil (RenovacaoAgendada) e a
 * retenção das tentativas de confirmar um pedido de privacidade (RetencaoDasTentativas). Uma não depende da outra:
 * cada uma roda com a sua captura e o seu registro, e a tarefa falha se alguma falhou (o agendador avisa).
 */
final class RotinaDiaria
{
    private const IDIOMA = 'plg_system_prometheusficha';

    private const FALHOU = 'PLG_SYSTEM_PROMETHEUSFICHA_PARTE_FALHOU';

    public function __construct(private readonly CMSApplicationInterface $app)
    {
    }

    /**
     * @param   callable(string, string): void  $registrar  O logTask() do plugin: a mensagem e a prioridade.
     *
     * @return  bool  Se as duas partes rodaram sem falha.
     */
    public function executar(callable $registrar): bool
    {
        $this->carregarIdioma();

        $renovacao = new RenovacaoAgendada($this->app);
        $retencao  = new RetencaoDasTentativas($this->app);
        $partes    = [
            'PLG_SYSTEM_PROMETHEUSFICHA_PARTE_RENOVACAO' => $renovacao->executar(...),
            'PLG_SYSTEM_PROMETHEUSFICHA_PARTE_RETENCAO'  => $retencao->executar(...),
        ];
        $semFalha = true;

        foreach ($partes as $parte => $executar) {
            try {
                $registro = $executar();

                if ($registro !== '') {
                    $registrar($registro, 'info');
                }
            } catch (\Throwable $erro) {
                $semFalha = false;
                $registrar(Text::sprintf(self::FALHOU, Text::_($parte), $erro::class, $erro->getMessage()), 'error');
            }
        }

        return $semFalha;
    }

    /**
     * O agendador roda na CLI ou na visita de qualquer pessoa, no idioma dela ou no padrão do site; sem o arquivo do
     * plugin nele, o registro sai em pt-BR, idioma de queda do Prometheus (RF-I18N-003).
     */
    private function carregarIdioma(): void
    {
        $idioma = $this->app->getLanguage();

        if (!$idioma->hasKey('PLG_SYSTEM_PROMETHEUSFICHA_N_VIGENCIAS_COPIADAS')) {
            $idioma->load(self::IDIOMA, JPATH_PLUGINS . '/system/prometheusficha', 'pt-BR');
        }
    }
}
