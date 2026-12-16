<?php

namespace Prometheus\Biblioteca\Joomla\Email;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Factory\MVCFactoryServiceInterface;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Um modelo de e-mail do com_mails, que o Administrador edita em Sistema › Modelos de e-mail: o padrão (sem idioma),
 * com as chaves do .ini do componente no assunto e no corpo, que o com_mails traduz no idioma de quem recebe. Grava
 * pelo modelo do próprio com_mails, o caminho que o núcleo indica no lugar do MailTemplate::createTemplate().
 */
final class ModeloDoComMails
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * Cria o modelo que falta; o que já existe fica como o Administrador o deixou. Idempotente.
     *
     * @param   string                       $opcao   O componente dono (com_prometheus_<capacidade>).
     * @param   string                       $modelo  O código do modelo (<opção>.<nome>).
     * @param   array{0: string, 1: string}  $chaves  As chaves do assunto e do corpo.
     * @param   list<string>                 $marcas  As marcas que o texto pode usar.
     *
     * @throws  \RuntimeException  O com_mails recusou a gravação ou não respondeu.
     */
    public function garantir(string $opcao, string $modelo, array $chaves, array $marcas): void
    {
        $db     = $this->db;
        $existe = (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName('#__mail_templates'))
                ->where($db->quoteName('template_id') . ' = :modelo')
                ->bind(':modelo', $modelo, ParameterType::STRING)
        )->loadResult();

        if ($existe > 0) {
            return;
        }

        $mails = Factory::getApplication()->bootComponent('com_mails');

        if (!$mails instanceof MVCFactoryServiceInterface) {
            throw new \RuntimeException($opcao . ': o com_mails não respondeu');
        }

        $model  = $mails->getMVCFactory()->createModel('Template', 'Administrator', ['ignore_request' => true]);
        $gravou = $model instanceof AdminModel && $model->save([
            'template_id' => $modelo,
            'extension'   => $opcao,
            'language'    => '',
            'subject'     => $chaves[0],
            'body'        => $chaves[1],
            'htmlbody'    => '',
            'attachments' => '',
            'params'      => json_encode(['tags' => $marcas]),
        ]);

        if (!$gravou) {
            throw new \RuntimeException($opcao . ': o modelo de e-mail ' . $modelo . ' não gravou');
        }
    }
}
