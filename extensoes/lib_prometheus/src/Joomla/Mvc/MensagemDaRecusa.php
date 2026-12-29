<?php

namespace Prometheus\Biblioteca\Joomla\Mvc;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\UserFactoryInterface;
use Prometheus\Biblioteca\Bloqueio\Posse;
use Prometheus\Biblioteca\Bloqueio\SemBloqueio;
use Prometheus\Biblioteca\ExclusaoDefinitiva\Dependencia;
use Prometheus\Biblioteca\ExclusaoDefinitiva\ExclusaoRecusada;
use Prometheus\Biblioteca\Inativacao\InativacaoRecusada;
use Prometheus\Biblioteca\Inativacao\RegistroInexistente;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Joomla\Idioma;
use Prometheus\Biblioteca\Valor\MotivoVazio;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Traduz a recusa de um caso de uso comum para a mensagem da tela. Sai como HTML (a fila de mensagens do Joomla não
 * escapa): todo texto que veio de usuário ou de outro componente entra escapado.
 */
final class MensagemDaRecusa
{
    private const CODIGOS = [
        InativacaoRecusada::PROTEGIDO    => 'LIB_PROMETHEUS_ERRO_PROTEGIDO',
        InativacaoRecusada::ESTA_INATIVO => 'LIB_PROMETHEUS_ERRO_JA_INATIVO',
        InativacaoRecusada::ESTA_ATIVO   => 'LIB_PROMETHEUS_ERRO_JA_ATIVO',
    ];

    /**
     * @throws  \DomainException  A recusa não é de um caso de uso comum: segue para quem chamou.
     */
    public static function de(\DomainException $e): string
    {
        return match (true) {
            $e instanceof MotivoVazio         => Text::_('LIB_PROMETHEUS_ERRO_MOTIVO_VAZIO'),
            $e instanceof RegistroInexistente => Text::_('LIB_PROMETHEUS_ERRO_REGISTRO_INEXISTENTE'),
            $e instanceof SemBloqueio         => self::bloqueio($e->posse),
            $e instanceof InativacaoRecusada  => Text::_(self::CODIGOS[$e->codigo]),
            $e instanceof ExclusaoRecusada    => self::exclusao($e),
            default                           => throw $e,
        };
    }

    /**
     * O campo obrigatório que voltou vazio ao servidor (o botão que não usa a validação do navegador): a mensagem cita
     * o rótulo, para a lista de erros pôr o "→ Ir".
     */
    public static function campoVazio(string $rotulo): string
    {
        Idioma::carregar();

        return Text::sprintf('LIB_PROMETHEUS_ERRO_CAMPO_VAZIO', self::escapar($rotulo));
    }

    private static function bloqueio(?Posse $posse): string
    {
        if ($posse === null) {
            return Text::_('LIB_PROMETHEUS_ERRO_SEM_BLOQUEIO');
        }

        $nome  = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($posse->usuarioId)->name;
        if ($posse->desde === null) {
            return Text::sprintf('LIB_PROMETHEUS_ERRO_EM_EDICAO_POR_SEM_HORA', self::escapar((string) $nome));
        }

        $desde = DataNaTela::comHora($posse->desde);

        return Text::sprintf('LIB_PROMETHEUS_ERRO_EM_EDICAO_POR', self::escapar((string) $nome), $desde);
    }

    private static function exclusao(ExclusaoRecusada $e): string
    {
        if ($e->codigo === ExclusaoRecusada::PROTEGIDO) {
            return Text::_('LIB_PROMETHEUS_ERRO_PROTEGIDO');
        }

        $itens = array_map(fn (Dependencia $d) => '<li>' . self::dependencia($d) . '</li>', $e->dependencias);

        return Text::_('LIB_PROMETHEUS_ERRO_COM_DEPENDENCIAS') . '<ul>' . implode('', $itens) . '</ul>';
    }

    private static function dependencia(Dependencia $d): string
    {
        $texto = Text::sprintf('LIB_PROMETHEUS_DEPENDENCIA', self::escapar($d->descricao), $d->quantidade);

        return $d->link === '' ? $texto : '<a href="' . self::escapar($d->link) . '">' . $texto . '</a>';
    }

    private static function escapar(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
    }
}
