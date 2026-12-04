<?php

namespace Prometheus\Plugin\Privacy\Prometheus\Extension;

use Joomla\CMS\Event\Privacy\CanRemoveDataEvent;
use Joomla\CMS\Event\Privacy\ExportRequestEvent;
use Joomla\CMS\Event\Privacy\RemoveDataEvent;
use Joomla\CMS\Language\Text;
use Joomla\Component\Privacy\Administrator\Plugin\PrivacyPlugin;
use Joomla\Component\Privacy\Administrator\Removal\Status;
use Joomla\Event\SubscriberInterface;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os contatos das empresas no componente de privacidade nativo (RD-04, RS-21), pelo e-mail do pedido e só pelo serviço
 * público dos Contatos: a exportação traz os dados dos contatos e a remoção os anonimiza, como a ação "Anonimizar", com
 * o número do pedido como motivo (nunca o e-mail nem outro dado pessoal, que o motivo vai para a trilha). Sem contato
 * com o e-mail, não faz nada e o pedido segue sem erro. Concluir o pedido é do Administrador: a conferência prévia
 * recusa antes de tocar em qualquer contato quando quem conclui não pode anonimizar.
 */
final class PrivacidadeDosContatos extends PrivacyPlugin implements SubscriberInterface
{
    private const RECUSAS = [
        ContatosService::IMPEDIMENTO_SEM_PERMISSAO => 'PLG_PRIVACY_PROMETHEUS_SEM_PERMISSAO',
        ContatosService::IMPEDIMENTO_EM_EDICAO     => 'PLG_PRIVACY_PROMETHEUS_EM_EDICAO',
    ];

    /**
     * @return  array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            'onPrivacyCanRemoveData' => 'onPrivacyCanRemoveData',
            'onPrivacyRemoveData'    => 'onPrivacyRemoveData',
            'onPrivacyExportRequest' => 'onPrivacyExportRequest',
        ];
    }

    /**
     * Recusa o pedido que falharia no meio (sem permissão, contato aberto por outra pessoa).
     */
    public function onPrivacyCanRemoveData(CanRemoveDataEvent $event): void
    {
        $this->garantirIdioma();

        $status   = new Status();
        $servico  = $this->servico();
        $contatos = $servico?->porEmail((string) $event->getRequest()->email) ?? [];

        if ($servico !== null && $contatos !== []) {
            $impedimento = $servico->impedimentoParaAnonimizar($contatos);

            if ($impedimento !== null) {
                $status->canRemove = false;
                $status->reason    = Text::_(self::RECUSAS[$impedimento]);
            }
        }

        $event->addResult($status);
    }

    /**
     * Anonimiza os contatos com o e-mail do pedido; o motivo é o número do pedido.
     *
     * @throws  \RuntimeException  O Administrador não conclui o pedido: os contatos já anonimizados ficam assim, e ele
     *                             conclui de novo.
     */
    public function onPrivacyRemoveData(RemoveDataEvent $event): void
    {
        $this->garantirIdioma();

        $request  = $event->getRequest();
        $servico  = $this->servico();
        $contatos = $servico?->porEmail((string) $request->email) ?? [];

        if ($servico === null) {
            return;
        }

        if ($contatos === []) {
            $this->getApplication()->enqueueMessage(Text::_('PLG_PRIVACY_PROMETHEUS_SEM_CONTATO'), 'info');

            return;
        }

        try {
            $motivo = Text::sprintf('PLG_PRIVACY_PROMETHEUS_MOTIVO', (int) $request->id);
            $feitos = $servico->anonimizar($contatos, $motivo);
        } catch (\DomainException | \RuntimeException $e) {
            throw new \RuntimeException(Text::_('PLG_PRIVACY_PROMETHEUS_ERRO_REMOCAO'), 0, $e);
        }

        $this->getApplication()->enqueueMessage(Text::plural('PLG_PRIVACY_PROMETHEUS_N_ANONIMIZADOS', $feitos), 'info');
    }

    /**
     * Os contatos com o e-mail do pedido: nome, e-mail, telefone, finalidade, empresas e cargos.
     */
    public function onPrivacyExportRequest(ExportRequestEvent $event): void
    {
        $this->garantirIdioma();

        $servico = $this->servico();
        $ids     = $servico?->porEmail((string) $event->getRequest()->email) ?? [];

        if ($servico === null || $ids === []) {
            return;
        }

        $dominio = $this->createDomain('prometheus_contatos', Text::_('PLG_PRIVACY_PROMETHEUS_DOMINIO_CONTATOS'));

        foreach ($servico->exportar($ids) as $contato) {
            $empresas = array_map(
                static fn (array $e) => $e['cargo'] === '' ? $e['empresa'] : $e['empresa'] . ' — ' . $e['cargo'],
                $contato['empresas']
            );

            $dominio->addItem($this->createItemFromArray([
                'nome'        => $contato['nome'],
                'email'       => $contato['email'],
                'telefone'    => $contato['telefone'],
                'finalidade'  => $contato['finalidade'],
                'empresas'    => implode('; ', $empresas),
                'observacoes' => $contato['observacoes'],
            ], $contato['id']));
        }

        $event->addResult([$dominio]);
    }

    /**
     * Sem o arquivo de idioma de quem conclui o pedido, os textos saem em pt-BR (RF-I18N-003): o motivo da trilha e as
     * mensagens nunca ficam como chave crua.
     */
    private function garantirIdioma(): void
    {
        $idioma = $this->getApplication()->getLanguage();

        if (!$idioma->hasKey('PLG_PRIVACY_PROMETHEUS_MOTIVO')) {
            $idioma->load('plg_privacy_prometheus', JPATH_PLUGINS . '/privacy/prometheus', 'pt-BR');
        }
    }

    private function servico(): ?ContatosService
    {
        $componente = $this->getApplication()->bootComponent('com_prometheus_contatos');

        return $componente instanceof ContatosService ? $componente : null;
    }
}
