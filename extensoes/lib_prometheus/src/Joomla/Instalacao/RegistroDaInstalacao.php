<?php

namespace Prometheus\Biblioteca\Joomla\Instalacao;

use Joomla\CMS\Table\Extension;
use Joomla\Database\DatabaseInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que o script do pacote faz uma vez só (grupos, ACL, menu e as Opções de componentes do núcleo), anotado nos
 * parâmetros do próprio pacote, que a atualização preserva: a versão seguinte não refaz o que o Administrador mudou
 * nem o que ele apagou. Reinstalar depois de desinstalar começa de novo (os grupos que ficaram são adotados pelo
 * título). Guarda também a data em que a versão atual se instalou (UTC), que o menu do usuário mostra com a versão.
 */
final class RegistroDaInstalacao
{
    /**
     * @var array{grupos: array<string, int>, acl: list<string>, menu: bool, opcoes: list<string>,
     *            instalado_em: string}
     */
    public array $feito;

    private readonly Extension $pacote;

    public function __construct(DatabaseInterface $db, string $pacote)
    {
        $this->pacote = new Extension($db);
        $this->pacote->load(['type' => 'package', 'element' => $pacote]);

        $lido        = json_decode((string) $this->pacote->params, true);
        $vazio       = ['grupos' => [], 'acl' => [], 'menu' => false, 'opcoes' => [], 'instalado_em' => ''];
        $this->feito = array_intersect_key((\is_array($lido) ? $lido : []) + $vazio, $vazio);
    }

    public function pacoteId(): int
    {
        return (int) $this->pacote->extension_id;
    }

    /**
     * A versão do pacote instalado, do manifesto que o Joomla guarda; vazia sem o pacote.
     */
    public function versao(): string
    {
        $manifesto = json_decode((string) $this->pacote->manifest_cache, true);

        return \is_array($manifesto) ? (string) ($manifesto['version'] ?? '') : '';
    }

    /**
     * @throws  \RuntimeException  Se não gravou.
     */
    public function gravar(): void
    {
        $this->pacote->params = (string) json_encode($this->feito);

        if (!$this->pacote->store()) {
            throw new \RuntimeException((string) $this->pacote->element);
        }
    }
}
