<?php

namespace Prometheus\Component\Configuracao\Administrator\Extension;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\Table\Table;
use Joomla\CMS\User\CurrentUserInterface;
use Joomla\CMS\User\User;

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
        $dono = $this->tabela('Dominio');

        if (!$dono->load(['codigo' => $dominio])) {
            throw new \RuntimeException('dominio: ' . $dominio);
        }

        foreach ($valores as $valor) {
            $tabela = $this->tabela('Valor');

            if ($tabela->load(['dominio_id' => (int) $dono->id, 'codigo' => $valor->codigo])) {
                continue;
            }

            $dados = [
                'dominio_id' => (int) $dono->id,
                'codigo'     => $valor->codigo,
                'ordem'      => $valor->ordem,
                'protegido'  => (int) $valor->protegido,
            ] + $valor->colunas('rotulo');

            if (!$tabela->save($dados)) {
                throw new \RuntimeException('valor: ' . $dominio . '.' . $valor->codigo);
            }
        }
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
