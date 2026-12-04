<?php

namespace Prometheus\Biblioteca\Joomla\Instalacao;

use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que o script do pacote faz antes de desinstalar as extensões dele, sem lançar exceção: devolve a administração ao
 * template pai (o Joomla recusa desinstalar o template padrão) e tira o módulo do menu (sem o preset, cairia no
 * "default" e duplicaria o menu do Joomla), anotando no registro que ele saiu, para a instalação seguinte o recriar.
 * Grupos e permissões ficam (há usuários).
 */
final class PassosDaDesinstalacao
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @return  list<array{0: string, 1: string}>  Passo e item que falharam, com os nomes de PassosDaInstalacao.
     */
    public function executar(string $template, string $preset): array
    {
        $falhas = [];

        try {
            (new TemaDaAdministracao($this->db))->devolverAoPai($template);
        } catch (\Throwable) {
            $falhas[] = [PassosDaInstalacao::TEMA, $template];
        }

        try {
            (new MenuDaAdministracao($this->db))->remover($preset);
            $registro                = new RegistroDaInstalacao($this->db, 'pkg_prometheus');
            $registro->feito['menu'] = false;
            $registro->gravar();
        } catch (\Throwable) {
            $falhas[] = [PassosDaInstalacao::MENU, $preset];
        }

        return $falhas;
    }
}
