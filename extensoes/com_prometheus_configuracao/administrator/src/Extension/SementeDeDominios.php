<?php

namespace Prometheus\Component\Configuracao\Administrator\Extension;

use Joomla\CMS\Event\Model\AfterSaveEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Table\Table;
use Joomla\CMS\User\CurrentUserInterface;
use Joomla\CMS\User\User;
use Prometheus\Biblioteca\Evento\Contexto;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Domínios e valores que os outros componentes semeiam (RD-19), pelas tabelas da Configuração (com as conferências de
 * formato e quem criou). Cria só o que falta pelo código; o que existe fica como o Administrador o deixou. Quem semeia
 * anota o que já semeou e não pede de novo o que o Administrador excluiu (SementeDoComponente).
 */
final class SementeDeDominios
{
    public function __construct(private readonly MVCFactoryInterface $fabrica)
    {
    }

    /**
     * @throws  \RuntimeException  Domínio que não gravou.
     */
    public function dominio(ItemDaSemente $dominio, string $usadoEm): void
    {
        $tabela = $this->tabela('Dominio');

        if ($tabela->load(['codigo' => $dominio->codigo])) {
            return;
        }

        $dados = ['codigo' => $dominio->codigo, 'usado_em' => $usadoEm] + $dominio->colunas('nome');

        if (!$tabela->save($dados)) {
            throw new \RuntimeException('dominio: ' . $dominio->codigo);
        }
    }

    /**
     * @param   string               $dominio  Código do domínio, que já existe.
     * @param   list<ItemDaSemente>  $valores  Valores a criar, se faltarem.
     *
     * @throws  \RuntimeException  Domínio que não existe ou valor que não gravou.
     */
    public function valores(string $dominio, array $valores): void
    {
        $dono = $this->dono($dominio);

        foreach ($valores as $valor) {
            $this->gravarValor($dono, $valor);
        }
    }

    /**
     * Marca protegido o valor que existe e ainda não é; o resto dele fica como está.
     *
     * @throws  \RuntimeException  Domínio que não existe ou valor que não gravou.
     */
    public function proteger(string $dominio, string $codigo): void
    {
        $valor  = $this->tabela('Valor');
        $existe = $valor->load(['dominio_id' => (int) $this->dono($dominio)->id, 'codigo' => $codigo]);

        if (!$existe || $valor->protegido) {
            return;
        }

        $valor->protegido = 1;

        if (!$valor->store()) {
            throw new \RuntimeException('valor: ' . $dominio . '.' . $codigo);
        }
    }

    /**
     * Um valor criado fora do cadastro (a tag nova digitada numa ficha): grava como a semente e avisa os plugins de
     * conteúdo como o cadastro avisaria (onContentAfterSave no contexto do valor), para a Auditoria registrar a
     * criação. O valor que já existe fica como está, sem aviso.
     *
     * @throws  \RuntimeException  Domínio que não existe ou valor que não gravou.
     */
    public function valorCriado(string $dominio, ItemDaSemente $valor): void
    {
        $tabela = $this->gravarValor($this->dono($dominio), $valor);

        if ($tabela === null) {
            return;
        }

        PluginHelper::importPlugin('content');
        $evento = new AfterSaveEvent('onContentAfterSave', [
            'context' => Contexto::CONFIGURACAO_VALOR,
            'subject' => $tabela,
            'isNew'   => true,
            'data'    => ['codigo' => $valor->codigo] + $valor->colunas('rotulo'),
        ]);
        Factory::getApplication()->getDispatcher()->dispatch($evento->getName(), $evento);
    }

    /**
     * @throws  \RuntimeException  Domínio que não existe.
     */
    private function dono(string $dominio): Table
    {
        $dono = $this->tabela('Dominio');

        if (!$dono->load(['codigo' => $dominio])) {
            throw new \RuntimeException('dominio: ' . $dominio);
        }

        return $dono;
    }

    /**
     * @return  Table|null  A linha criada; null se o código já existia.
     *
     * @throws  \RuntimeException  Valor que não gravou.
     */
    private function gravarValor(Table $dono, ItemDaSemente $valor): ?Table
    {
        $tabela = $this->tabela('Valor');

        if ($tabela->load(['dominio_id' => (int) $dono->id, 'codigo' => $valor->codigo])) {
            return null;
        }

        $dados = [
            'dominio_id' => (int) $dono->id,
            'codigo'     => $valor->codigo,
            'ordem'      => $valor->ordem,
            'protegido'  => (int) $valor->protegido,
        ] + $valor->colunas('rotulo');

        if (!$tabela->save($dados)) {
            throw new \RuntimeException('valor: ' . $dono->codigo . '.' . $valor->codigo);
        }

        return $tabela;
    }

    private function tabela(string $nome): Table
    {
        $tabela = $this->fabrica->createTable($nome, 'Administrator');

        if ($tabela instanceof CurrentUserInterface) {
            $tabela->setCurrentUser(Factory::getApplication()->getIdentity() ?? new User());
        }

        return $tabela;
    }
}
