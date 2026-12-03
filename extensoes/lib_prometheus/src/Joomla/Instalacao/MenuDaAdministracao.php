<?php

namespace Prometheus\Biblioteca\Joomla\Instalacao;

use Joomla\CMS\Table\Extension;
use Joomla\CMS\Table\Module;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O módulo mod_menu da administração que mostra um preset de menu (o "Prometheus"), achado pelo preset nos parâmetros.
 * Um módulo cujo preset sumiu cai no preset "default" e duplica o menu inteiro do Joomla: quem chama só cria o módulo
 * com o preset presente, e a desinstalação o remove.
 */
final class MenuDaAdministracao
{
    private const MODULO = 'mod_menu';
    private const POSICAO = 'menu';
    private const ADMINISTRACAO = 1;

    /** Nível de acesso Public: o menu esconde sozinho os itens sem core.manage de quem vê. */
    private const ACESSO = 1;

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * Cria o módulo se ele ainda não existe e o preset está presente: no componente dono, instalado e ligado (o
     * com_menus só lê presets de componente ligado).
     *
     * @return  bool  Se o módulo existe agora; false se o preset ainda não chegou.
     *
     * @throws  \RuntimeException  Se não gravou.
     */
    public function garantir(string $componente, string $preset, string $titulo): bool
    {
        $dono = new Extension($this->db);
        $dono->load(['type' => 'component', 'element' => $componente]);

        $arquivo = JPATH_ADMINISTRATOR . '/components/' . $componente . '/presets/' . $preset . '.xml';

        if (!$dono->enabled || !is_file($arquivo)) {
            return false;
        }

        if ($this->localizar($preset) === []) {
            $this->criar($preset, $titulo);
        }

        return true;
    }

    /**
     * @return  list<int>  Os módulos mod_menu da administração com o preset.
     */
    public function localizar(string $preset): array
    {
        $consulta = $this->db->createQuery()
            ->select($this->db->quoteName(['id', 'params']))
            ->from($this->db->quoteName('#__modules'))
            ->where($this->db->quoteName('module') . ' = ' . $this->db->quote(self::MODULO))
            ->where($this->db->quoteName('client_id') . ' = ' . self::ADMINISTRACAO);
        $ids      = [];

        foreach ($this->db->setQuery($consulta)->loadObjectList() as $modulo) {
            $params = json_decode((string) $modulo->params, true);

            if (\is_array($params) && ($params['preset'] ?? null) === $preset && ($params['menutype'] ?? '*') === '*') {
                $ids[] = (int) $modulo->id;
            }
        }

        return $ids;
    }

    /**
     * Cria o módulo publicado na posição do menu, depois dos que já estão lá, em todas as páginas.
     *
     * @throws  \RuntimeException  Se não gravou (nada fica pela metade).
     */
    private function criar(string $preset, string $titulo): int
    {
        $modulo = new Module($this->db);
        $dados  = [
            'title'     => $titulo,
            'position'  => self::POSICAO,
            'module'    => self::MODULO,
            'client_id' => self::ADMINISTRACAO,
            'published' => 1,
            'access'    => self::ACESSO,
            'showtitle' => 0,
            'ordering'  => $this->proximaOrdem(),
            'language'  => '*',
            'params'    => json_encode(['menutype' => '*', 'preset' => $preset, 'check' => '0', 'cache' => '0']),
        ];

        if (!$modulo->save($dados)) {
            throw new \RuntimeException($preset);
        }

        $id = (int) $modulo->id;

        try {
            $this->ligarATodasAsPaginas($id);
        } catch (\RuntimeException $e) {
            $this->apagar($id);

            throw $e;
        }

        return $id;
    }

    public function remover(string $preset): void
    {
        foreach ($this->localizar($preset) as $id) {
            $this->apagar($id);
        }
    }

    private function ligarATodasAsPaginas(int $id): void
    {
        $todas    = 0;
        $consulta = $this->db->createQuery()
            ->insert($this->db->quoteName('#__modules_menu'))
            ->columns($this->db->quoteName(['moduleid', 'menuid']))
            ->values(':modulo, :pagina')
            ->bind(':modulo', $id, ParameterType::INTEGER)
            ->bind(':pagina', $todas, ParameterType::INTEGER);

        $this->db->setQuery($consulta)->execute();
    }

    private function apagar(int $id): void
    {
        $consulta = $this->db->createQuery()
            ->delete($this->db->quoteName('#__modules_menu'))
            ->where($this->db->quoteName('moduleid') . ' = :modulo')
            ->bind(':modulo', $id, ParameterType::INTEGER);

        $this->db->setQuery($consulta)->execute();
        (new Module($this->db))->delete($id);
    }

    private function proximaOrdem(): int
    {
        $consulta = $this->db->createQuery()
            ->select('MAX(' . $this->db->quoteName('ordering') . ')')
            ->from($this->db->quoteName('#__modules'))
            ->where($this->db->quoteName('position') . ' = ' . $this->db->quote(self::POSICAO))
            ->where($this->db->quoteName('client_id') . ' = ' . self::ADMINISTRACAO);

        return (int) $this->db->setQuery($consulta)->loadResult() + 1;
    }
}
