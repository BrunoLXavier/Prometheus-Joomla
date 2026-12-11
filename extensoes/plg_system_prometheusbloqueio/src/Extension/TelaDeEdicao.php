<?php

namespace Prometheus\Plugin\System\Bloqueio\Extension;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Bloqueio\Posse;
use Prometheus\Biblioteca\Joomla\Adaptador\BloqueioJoomla;
use Prometheus\Biblioteca\Joomla\Mvc\RegistrosComBloqueio;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A ficha (view=<ficha>&layout=edit&id=N, ou a edição de uma seção dela na janela, layout=secao) de um registro com
 * bloqueio de edição de um componente do Prometheus, aberta agora na administração, e quem tem a posse dele. Fora
 * disso, nada (da() devolve null).
 */
final class TelaDeEdicao
{
    private const OPCAO = '/^com_prometheus_[a-z0-9_]+$/';

    private const FICHA = '/^[a-z0-9_]+$/';

    /** As telas que escrevem no registro: a ficha inteira e a seção da ficha aberta na janela. */
    private const LAYOUTS = ['edit', 'secao'];

    private ?Posse $posse = null;

    private int $usuario = 0;

    /**
     * @param   string          $opcao     com_prometheus_<capacidade>.
     * @param   string          $ficha     A visão da ficha, que também nomeia o controlador (<ficha>.edit).
     * @param   int             $id        Registro.
     * @param   BloqueioJoomla  $bloqueio  Bloqueio das tabelas do componente.
     */
    private function __construct(
        public readonly string $opcao,
        public readonly string $ficha,
        public readonly int $id,
        public readonly BloqueioJoomla $bloqueio
    ) {
    }

    public static function da(CMSApplicationInterface $app, DatabaseInterface $db): ?self
    {
        $entrada = $app->getInput();
        $opcao   = (string) $entrada->getCmd('option');
        $ficha   = strtolower((string) $entrada->getCmd('view'));
        $id      = (int) $entrada->getInt('id');
        $usuario = (int) $app->getIdentity()?->id;

        if (
            !$app->isClient('administrator') || $usuario <= 0 || $id <= 0 || $entrada->getCmd('task', '') !== ''
            || !\in_array($entrada->getCmd('layout'), self::LAYOUTS, true) || !preg_match(self::OPCAO, $opcao)
            || !preg_match(self::FICHA, $ficha)
        ) {
            return null;
        }

        $tabelas = self::tabelas($app, $opcao);

        if (!isset($tabelas[$opcao . '.' . $ficha])) {
            return null;
        }

        $tela          = new self($opcao, $ficha, $id, new BloqueioJoomla($db, $tabelas));
        $tela->usuario = $usuario;
        $tela->posse   = $tela->bloqueio->de($tela->contexto(), $id);

        return $tela;
    }

    /**
     * @return  array<string, string>  Contexto => tabela do componente, se ele publica as tabelas com bloqueio.
     */
    public static function tabelas(CMSApplicationInterface $app, string $opcao): array
    {
        try {
            $componente = $app->bootComponent($opcao);
        } catch (\Throwable) {
            return [];
        }

        return $componente instanceof RegistrosComBloqueio ? $componente->tabelasComBloqueio() : [];
    }

    public function contexto(): string
    {
        return $this->opcao . '.' . $this->ficha;
    }

    /**
     * @return  Posse|null  Quem tem o registro aberto para edição; null se ninguém.
     */
    public function posse(): ?Posse
    {
        return $this->posse;
    }

    public function deOutraPessoa(): bool
    {
        return $this->posse !== null && $this->posse->usuarioId !== $this->usuario;
    }
}
