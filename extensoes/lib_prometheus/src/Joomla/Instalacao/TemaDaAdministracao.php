<?php

namespace Prometheus\Biblioteca\Joomla\Instalacao;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O estilo padrão da administração (#__template_styles, home = '1'). O pacote põe o tpl_prometheus_admin como padrão
 * só na instalação que o criou, para não desfazer a escolha do Administrador; antes de desinstalar, devolve a
 * administração ao template pai, porque o Joomla recusa desinstalar o template padrão.
 */
final class TemaDaAdministracao
{
    private const ADMINISTRACAO = 1;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @param   string  $titulo  O título do estilo.
     *
     * @return  bool  Se o template tem estilo e ele virou o padrão; false se o estilo não existe.
     */
    public function ativar(string $template, string $titulo): bool
    {
        $estilo = $this->primeiroEstilo($template);

        if ($estilo === null) {
            return false;
        }

        $query = $this->db->createQuery()
            ->update($this->db->quoteName('#__template_styles'))
            ->set($this->db->quoteName('title') . ' = :titulo')
            ->where($this->db->quoteName('id') . ' = :estilo')
            ->bind(':titulo', $titulo)
            ->bind(':estilo', $estilo, ParameterType::INTEGER);
        $this->db->setQuery($query)->execute();
        $this->tornarPadrao($estilo);

        return true;
    }

    /**
     * Se o padrão é um estilo do template, o primeiro estilo do pai dele vira o padrão.
     *
     * @throws  \RuntimeException  Se o padrão é do template e o pai não tem estilo.
     */
    public function devolverAoPai(string $template): void
    {
        $query = $this->db->createQuery()
            ->select($this->db->quoteName('parent'))
            ->from($this->db->quoteName('#__template_styles'))
            ->where($this->db->quoteName('client_id') . ' = ' . self::ADMINISTRACAO)
            ->where($this->db->quoteName('home') . ' = ' . $this->db->quote('1'))
            ->where($this->db->quoteName('template') . ' = :template')
            ->bind(':template', $template);
        // Sem linha, o padrão não é um estilo do template.
        $pai   = $this->db->setQuery($query)->loadResult();

        if ($pai === null) {
            return;
        }

        $volta = $pai === '' ? null : $this->primeiroEstilo((string) $pai);
        $this->tornarPadrao($volta ?? throw new \RuntimeException($template));
    }

    private function primeiroEstilo(string $template): ?int
    {
        $query = $this->db->createQuery()
            ->select('MIN(' . $this->db->quoteName('id') . ')')
            ->from($this->db->quoteName('#__template_styles'))
            ->where($this->db->quoteName('client_id') . ' = ' . self::ADMINISTRACAO)
            ->where($this->db->quoteName('template') . ' = :template')
            ->bind(':template', $template);
        $id    = (int) $this->db->setQuery($query)->loadResult();

        return $id > 0 ? $id : null;
    }

    private function tornarPadrao(int $estilo): void
    {
        $query = $this->db->createQuery()
            ->update($this->db->quoteName('#__template_styles'))
            ->set($this->db->quoteName('home') . ' = CASE WHEN ' . $this->db->quoteName('id') . ' = :estilo THEN '
                . $this->db->quote('1') . ' ELSE ' . $this->db->quote('0') . ' END')
            ->where($this->db->quoteName('client_id') . ' = ' . self::ADMINISTRACAO)
            ->bind(':estilo', $estilo, ParameterType::INTEGER);
        $this->db->setQuery($query)->execute();
    }
}
