<?php

namespace Prometheus\Biblioteca\Joomla\Campo;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Relação com um registro de outro componente, escolhido por busca de texto (a seleção do núcleo com busca remota).
 * O rótulo do registro já escolhido vem do componente dono (FonteDeRelacao); a busca, da tarefa <entidade>.buscar dele.
 * Com consultar="true", o "Consultar" abre a leitura do escolhido na janela (visão leitura do dono); com novo="true", o
 * "Novo" aparece quando a busca não acha, abre o cadastro do dono na janela e, salvo, o registro volta escolhido
 * (BotoesDaRelacao). Os dois só aparecem para quem tem a permissão no dono, que o servidor dele confere de novo.
 *
 * O atributo opcional filtro ("chave=valor", só letras minúsculas, dígitos e sublinhado) vai na busca do dono.
 *
 * <field name="empresa_id" type="Relacao" componente="com_prometheus_empresas" entidade="empresa" novo="true"
 *     consultar="true" addfieldprefix="Prometheus\Biblioteca\Joomla\Campo" />
 */
class RelacaoField extends ListField
{
    /**
     * Letras digitadas antes de a busca começar.
     */
    private const MINIMO_DA_BUSCA = 2;

    /**
     * @var string
     */
    protected $type = 'Relacao';

    /**
     * @var string
     */
    protected $layout = 'joomla.form.field.list-fancy-select';

    /**
     * @return  string
     */
    protected function getInput()
    {
        $url = Route::_(
            'index.php?option=' . $this->componente() . '&task=' . $this->entidade() . '.buscar&format=json&'
            . $this->filtro() . Session::getFormToken() . '=1',
            false
        );

        // O layout do núcleo não tem opção para a busca remota: os atributos entram no elemento que ele monta.
        $busca = ' remote-search url="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" term-key="busca"'
            . ' min-term-length="' . self::MINIMO_DA_BUSCA . '"';

        $campo = (string) preg_replace('/<joomla-field-fancy-select\b/', '$0' . $busca, parent::getInput(), 1);

        return (new BotoesDaRelacao($this->componente(), $this->entidade(), (int) $this->value > 0))->em(
            $campo,
            $this->sim('consultar'),
            $this->sim('novo') && !$this->readonly && !$this->disabled,
            Factory::getApplication()->getIdentity()
        );
    }

    private function sim(string $atributo): bool
    {
        return \in_array((string) $this->element[$atributo], ['true', '1'], true);
    }

    /**
     * @return  array<int, object>
     */
    protected function getOptions()
    {
        $opcoes = parent::getOptions();
        $id     = (int) $this->value;

        if ($id > 0) {
            $rotulo   = Fontes::daRelacao($this->componente())?->rotulo($this->entidade(), $id);
            $opcoes[] = HTMLHelper::_('select.option', $id, $rotulo ?? '#' . $id);
        }

        return $opcoes;
    }

    /**
     * @return  string  O filtro da busca com o "&" no fim; vazio sem filtro.
     */
    private function filtro(): string
    {
        $filtro = (string) $this->element['filtro'];

        return $filtro === '' ? '' : (preg_match('/^[a-z_]+=[a-z0-9_]+$/', $filtro) ? $filtro . '&'
            : throw new \UnexpectedValueException('filtro'));
    }

    private function componente(): string
    {
        $componente = (string) $this->element['componente'];

        return preg_match('/^com_prometheus_[a-z]+$/', $componente) ? $componente
            : throw new \UnexpectedValueException('componente');
    }

    private function entidade(): string
    {
        $entidade = (string) $this->element['entidade'];

        return preg_match('/^[a-z][a-z_]*$/', $entidade) ? $entidade : throw new \UnexpectedValueException('entidade');
    }
}
