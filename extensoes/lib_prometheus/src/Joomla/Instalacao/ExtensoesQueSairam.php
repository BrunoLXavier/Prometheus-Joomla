<?php

namespace Prometheus\Biblioteca\Joomla\Instalacao;

use Joomla\CMS\Installer\Installer;
use Joomla\CMS\Table\Extension;
use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que saiu do pacote numa versão nova. O instalador do Joomla, ao atualizar um pacote, não desinstala a extensão que
 * deixou de estar no manifesto: ela fica presa ao pacote (com blockChildUninstall não se desinstala sozinha) e a
 * desinstalação do pacote, que segue o manifesto novo, também não a leva. Nem apaga arquivo que saiu de uma extensão.
 */
final class ExtensoesQueSairam
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * Desinstala a extensão se ela está instalada e pertence ao pacote; a de outro dono fica.
     *
     * @return  bool  Se desinstalou.
     *
     * @throws  \RuntimeException  Se o instalador do Joomla recusou.
     */
    public function desinstalar(int $pacoteId, string $tipo, string $elemento): bool
    {
        $extensao = new Extension($this->db);

        if (!$pacoteId || !$extensao->load(['type' => $tipo, 'element' => $elemento])) {
            return false;
        }

        if ((int) $extensao->package_id !== $pacoteId) {
            return false;
        }

        $instalador = new Installer();
        $instalador->setDatabase($this->db);
        $instalador->setPackageUninstall(true);

        if (!$instalador->uninstall($tipo, (int) $extensao->extension_id)) {
            throw new \RuntimeException($elemento);
        }

        return true;
    }

    /**
     * Apaga os arquivos que saíram de uma pasta da extensão e a pasta, se ficou vazia. Só os nomes listados: o que
     * mais estiver lá não é do Prometheus e fica.
     *
     * @param   list<string>  $arquivos  Nomes dos arquivos dentro da pasta.
     *
     * @throws  \RuntimeException  Arquivo ou pasta que não se apagou.
     */
    public static function apagarArquivos(string $pasta, array $arquivos): void
    {
        foreach ($arquivos as $arquivo) {
            $caminho = $pasta . '/' . $arquivo;

            if (is_file($caminho) && !unlink($caminho)) {
                throw new \RuntimeException($caminho);
            }
        }

        if (is_dir($pasta) && \count(scandir($pasta) ?: []) === 2 && !rmdir($pasta)) {
            throw new \RuntimeException($pasta);
        }
    }
}
