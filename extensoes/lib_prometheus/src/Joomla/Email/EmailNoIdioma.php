<?php

namespace Prometheus\Biblioteca\Joomla\Email;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Mail\MailerFactoryInterface;
use Joomla\CMS\Mail\MailTemplate;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Um e-mail de um modelo do com_mails a uma conta do sistema, no idioma da administração dela (ou no padrão da
 * administração), com os textos do componente dono (IdiomaDoEmail).
 */
final class EmailNoIdioma
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * @param   string    $opcao      O componente dono do modelo e dos textos.
     * @param   string    $modelo     O código do modelo.
     * @param   int       $usuarioId  A conta que recebe.
     * @param   \Closure  $marcas     fn (string $idioma): array<string, string>, as marcas no idioma de quem recebe
     *                                (o nome dele entra sozinho, em "nome").
     *
     * @return  bool|null  Se saiu; null para quem não recebe (conta inexistente, bloqueada ou sem e-mail).
     *
     * @throws  \Exception  O envio falhou (e-mail desligado, servidor fora do ar).
     */
    public function enviar(string $opcao, string $modelo, int $usuarioId, \Closure $marcas): ?bool
    {
        $usuario = Factory::getContainer()->get(UserFactoryInterface::class)->loadUserById($usuarioId);

        if ((int) $usuario->id === 0 || (int) $usuario->block === 1 || $usuario->email === '') {
            return null;
        }

        $idioma = (string) $usuario->getParam(
            'admin_language',
            ComponentHelper::getParams('com_languages')->get('administrator', 'pt-BR')
        ) ?: 'pt-BR';
        $email  = new MailTemplate(
            $modelo,
            $idioma,
            Factory::getContainer()->get(MailerFactoryInterface::class)->createMailer(),
            new IdiomaDoEmail(Factory::getContainer()->get(LanguageFactoryInterface::class), $opcao),
            $this->db
        );
        $email->addTemplateData(['nome' => $usuario->name] + $marcas($idioma));
        $email->addRecipient($usuario->email, $usuario->name);

        return $email->send();
    }
}
