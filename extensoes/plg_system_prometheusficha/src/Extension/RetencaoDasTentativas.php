<?php

namespace Prometheus\Plugin\System\Ficha\Extension;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A retenção das tentativas de confirmar um pedido de privacidade (RS-21), na rotina diária do plugin, depois da
 * renovação das vigências: a tentativa nova já apaga as velhas, e esta apaga as que ficariam sem tentativa depois
 * delas, sem uma tarefa a mais no agendador. A regra é dos Contatos; aqui só a chamada.
 */
final class RetencaoDasTentativas
{
    private const CONTATOS = 'com_prometheus_contatos';

    public function __construct(private readonly CMSApplicationInterface $app)
    {
    }

    /**
     * @return  string  O registro da execução, para o log da tarefa; vazio com os Contatos desligados.
     *
     * @throws  \RuntimeException  Falha do banco ou parâmetro sem vigência: a tarefa sai com falha e o agendador avisa.
     */
    public function executar(): string
    {
        if (!ComponentHelper::isEnabled(self::CONTATOS)) {
            return '';
        }

        $contatos = $this->app->bootComponent(self::CONTATOS);

        if (!$contatos instanceof ContatosComponent) {
            throw new \RuntimeException(self::CONTATOS);
        }

        // O idioma do registro já foi carregado pela RenovacaoAgendada, com a queda para o pt-BR.
        return Text::plural(
            'PLG_SYSTEM_PROMETHEUSFICHA_N_TENTATIVAS_APAGADAS',
            $contatos->casos()->apagarTentativasVencidas()->executar()
        );
    }
}
