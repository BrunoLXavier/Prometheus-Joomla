<?php

namespace Prometheus\Plugin\Content\Auditoria\Extension;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Application\CMSWebApplicationInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Table\Table;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que o plugin pede ao banco e ao com_prometheus_auditoria: o registro como está gravado e a gravação do evento.
 * Se a auditoria não responde, a gravação do registro já aconteceu (o evento vem depois dela): a falha vai para o log
 * e quem gravou é avisado, para não passar em silêncio.
 */
final class Trilha
{
    private const OPCAO = 'com_prometheus_auditoria';

    public function __construct(
        private readonly CMSApplicationInterface $app,
        private readonly DatabaseInterface $db
    ) {
    }

    /**
     * @return  array<string, mixed>|null  O registro inteiro como está no banco; null se não existe.
     */
    public function linha(Table $tabela, int $id): ?array
    {
        $db = $this->db;

        return $db->setQuery(
            $db->createQuery()
                ->select('*')
                ->from($db->quoteName($tabela->getTableName()))
                ->where($db->quoteName($tabela->getKeyName()) . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadAssoc();
    }

    public function registrar(EventoDeAuditoria $completo): void
    {
        try {
            $this->servico()->registrarMudanca($completo);
        } catch (\Throwable $erro) {
            $this->falhou($completo->contexto . ' ' . $completo->registroId, $erro);
        }
    }

    /**
     * Alteração sem o estado anterior (o evento de antes não chegou ou o registro não estava no banco).
     */
    public function semAntes(string $registro): void
    {
        $this->falhou($registro, new \RuntimeException('alteração sem o estado anterior; evento não gravado'));
    }

    public function contextoDaTabela(string $tabela): ?string
    {
        try {
            return $this->servico()->contextoDaTabela($tabela);
        } catch (\Throwable $erro) {
            $this->falhou($tabela, $erro);

            return null;
        }
    }

    private function servico(): AuditoriaService
    {
        $servico = $this->app->bootComponent(self::OPCAO);

        if (!$servico instanceof AuditoriaService) {
            throw new \RuntimeException(self::OPCAO);
        }

        return $servico;
    }

    private function falhou(string $onde, \Throwable $erro): void
    {
        Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
        Log::add('auditoria: ' . $onde . ': ' . $erro::class . ': ' . $erro->getMessage(), Log::ERROR, 'prometheus');

        if ($this->app instanceof CMSWebApplicationInterface) {
            $this->app->enqueueMessage(Text::_('PLG_CONTENT_PROMETHEUSAUDITORIA_ERRO_GRAVAR'), 'warning');
        }
    }
}
