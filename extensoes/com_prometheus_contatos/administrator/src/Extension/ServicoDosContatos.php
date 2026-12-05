<?php

namespace Prometheus\Component\Contatos\Administrator\Extension;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\User\User;
use Prometheus\Biblioteca\ExclusaoDefinitiva\Dependencia;
use Prometheus\Biblioteca\Inativacao\ComandoComMotivo;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Mvc\PermissaoComMotivo;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\ConsultaDosContatos;
use Prometheus\Component\Contatos\Administrator\Infraestrutura\PosseTemporaria;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O que o ContatosService responde, montado aqui para a classe Extension ficar curta.
 */
final class ServicoDosContatos
{
    public function __construct(
        private readonly ConsultaDosContatos $consulta,
        private readonly CasosDoComponente $casos,
        private readonly PosseTemporaria $posse
    ) {
    }

    /**
     * @param   list<int>  $ids  Contatos.
     *
     * @return  list<array{id: int, nome: string, email: string, telefone: string, observacoes: string,
     *                     finalidade: string, empresas: list<array{empresa: string, cargo: string}>}>
     */
    public function exportar(array $ids): array
    {
        $dados = [];

        foreach (array_unique(array_map('intval', $ids)) as $id) {
            $contato = $this->consulta->contato($id);

            if ($contato === null) {
                continue;
            }

            $dados[] = [
                'id'          => $id,
                'nome'        => self::nome($contato),
                'email'       => (string) $contato['email'],
                'telefone'    => (string) $contato['telefone'],
                'observacoes' => (string) $contato['observacoes'],
                'finalidade'  => self::finalidade($contato['finalidade']),
                'empresas'    => array_map(
                    fn (array $l) => ['empresa' => self::empresa($l['empresa_id']), 'cargo' => (string) $l['cargo']],
                    $this->consulta->empresasDe($id)
                ),
            ];
        }

        return $dados;
    }

    /**
     * @param   list<int>  $ids  Contatos.
     */
    public function anonimizar(array $ids, string $motivo): int
    {
        $usuario = Factory::getApplication()->getIdentity();

        if (!self::podeAnonimizar($usuario)) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $caso   = $this->casos->anonimizar();
        $quem   = (int) $usuario->id;
        $feitos = 0;

        foreach (array_unique(array_map('intval', $ids)) as $id) {
            if (($this->consulta->contato($id)['situacao'] ?? '') === 'anonimizado') {
                continue;
            }

            $this->posse->executar($id, $quem, fn () => $caso->executar(new ComandoComMotivo($id, $quem, $motivo)));
            $feitos++;
        }

        return $feitos;
    }

    /**
     * @param   list<int>  $ids  Contatos.
     */
    public function impedimentoParaAnonimizar(array $ids): ?string
    {
        $usuario = Factory::getApplication()->getIdentity();

        if (!self::podeAnonimizar($usuario)) {
            return ContatosService::IMPEDIMENTO_SEM_PERMISSAO;
        }

        foreach (array_unique(array_map('intval', $ids)) as $id) {
            $anonimizado = ($this->consulta->contato($id)['situacao'] ?? '') === 'anonimizado';

            if (!$anonimizado && $this->posse->abertoPorOutro($id, (int) $usuario->id)) {
                return ContatosService::IMPEDIMENTO_EM_EDICAO;
            }
        }

        return null;
    }

    /**
     * @return  list<array{id: int, nome: string, cargo: string, email: string, situacao: string}>
     */
    public function ligadosAEmpresa(int $empresaId): array
    {
        return array_map(
            fn (array $c) => ['nome' => self::nome($c)] + $c,
            $this->consulta->ligadosAEmpresa($empresaId)
        );
    }

    /**
     * O rótulo do contato no campo de relação: o nome e, se houver, o e-mail.
     */
    public function rotulo(int $id): ?string
    {
        $contato = $this->consulta->contato($id);

        if ($contato === null) {
            return null;
        }

        $nome = self::nome($contato);

        return $contato['email'] === '' ? $nome : $nome . ' · ' . $contato['email'];
    }

    /**
     * Antes da exclusão definitiva de uma empresa: os contatos ligados a ela, de qualquer situação (RF-BAS-002).
     */
    public function dependenciaDaEmpresa(int $empresaId): ?Dependencia
    {
        $quantos = \count($this->consulta->ligadosAEmpresa($empresaId));

        return $quantos === 0 ? null : new Dependencia(
            Text::_('COM_PROMETHEUS_CONTATOS_DEPENDENCIA_CONTATOS'),
            $quantos,
            Route::_('index.php?option=' . ContatosComponent::OPCAO
                . '&view=contatos&filter[situacao]=todos&filter[empresa_id]=' . $empresaId, false)
        );
    }

    private static function podeAnonimizar(?User $usuario): bool
    {
        $acoes = ContatosComponent::ACOES_COM_MOTIVO;

        return PermissaoComMotivo::pode('anonimizar', $usuario, ContatosComponent::OPCAO, $acoes);
    }

    /**
     * O nome para a tela: o gravado; o anonimizado antes da decisão 7B, sem nome gravado, aparece como "Contato
     * anonimizado nº <id>" no idioma de quem vê (RD-04).
     *
     * @param   array{id: int, nome: string, situacao: string}  $contato  Contato.
     */
    public static function nome(array $contato): string
    {
        return $contato['situacao'] === 'anonimizado' && (string) $contato['nome'] === ''
            ? Text::sprintf('COM_PROMETHEUS_CONTATOS_NOME_ANONIMIZADO', $contato['id'])
            : (string) $contato['nome'];
    }

    /**
     * @return  string  A razão social e a sigla da empresa, pelo serviço público das Empresas; "#id" sem ele.
     */
    public static function empresa(int $empresaId): string
    {
        $empresas = Factory::getApplication()->bootComponent('com_prometheus_empresas');
        $empresa  = $empresas instanceof EmpresasService ? $empresas->empresa($empresaId) : null;

        if ($empresa === null) {
            return '#' . $empresaId;
        }

        return $empresa['sigla'] === '' ? $empresa['razaoSocial'] : $empresa['sigla'] . ' · ' . $empresa['razaoSocial'];
    }

    private static function finalidade(?string $codigo): string
    {
        $fonte = Fontes::dosCampos();

        return $codigo === null || $codigo === '' ? '' : ($fonte?->rotulo('finalidade_tratamento', $codigo) ?? $codigo);
    }
}
