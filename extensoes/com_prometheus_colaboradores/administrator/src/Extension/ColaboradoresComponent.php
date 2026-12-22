<?php

namespace Prometheus\Component\Colaboradores\Administrator\Extension;

use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\User\User;
use Joomla\Database\DatabaseInterface;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Evento\OuveLeituraDoRegistro;
use Prometheus\Biblioteca\Evento\OuveUsoDoValor;
use Prometheus\Biblioteca\Evento\RespondeLeituraDoRegistro;
use Prometheus\Biblioteca\Evento\UsoDoValorEvent;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Biblioteca\Joomla\Campo\FonteDeRelacao;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Instalacao\SementeDoComponente;
use Prometheus\Biblioteca\Joomla\Mvc\PerfilAdministrador;
use Prometheus\Biblioteca\Joomla\Mvc\RegistrosComBloqueio;
use Prometheus\Component\Colaboradores\Administrator\Dominio\ChaveDaFila;
use Prometheus\Component\Colaboradores\Administrator\Dominio\FilaRecusada;
use Prometheus\Component\Colaboradores\Administrator\Dominio\TipoDeFila;
use Prometheus\Component\Colaboradores\Administrator\Infraestrutura\CadastroDeColaboradoresJoomla;
use Prometheus\Component\Colaboradores\Administrator\Infraestrutura\CargaPorEvento;
use Prometheus\Component\Colaboradores\Administrator\Infraestrutura\ConsultaDosColaboradores;
use Prometheus\Component\Colaboradores\Administrator\Infraestrutura\ContasInternas;
use Prometheus\Component\Colaboradores\Administrator\Infraestrutura\FilasDasAreasJoomla;
use Prometheus\Component\Colaboradores\Administrator\Infraestrutura\Tabelas;
use Prometheus\Component\Colaboradores\Administrator\Infraestrutura\UsoDosValores;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Regras\Administrator\Extension\RegrasService;
use Psr\Container\ContainerInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Componente dos Colaboradores (RF-ORG-003, D-18, C34, RN-34, RN-35, RN-37, manual 7.2.16): a equipe do ISI SVP, com
 * áreas, perfil, aptidões, conta de acesso, a carga (a moldura, até a entrega 3) e as filas de condução e de execução
 * de cada área. É o serviço público (ColaboradoresService) e o rótulo do colaborador no campo de relação; responde
 * quantos colaboradores usam um valor de domínio.
 */
class ColaboradoresComponent extends MVCComponent implements
    BootableExtensionInterface,
    ColaboradoresService,
    FonteDeRelacao,
    SementeDoComponente,
    RegistrosComBloqueio,
    OuveUsoDoValor,
    OuveLeituraDoRegistro
{
    use RespondeLeituraDoRegistro;

    protected const FICHAS_COM_HISTORICO = ['colaborador' => ''];

    /**
     * O Joomla deduziria com_colaboradores do namespace; controladores e modelos a repassam na constante OPCAO.
     */
    public const OPCAO = 'com_prometheus_colaboradores';

    public const CONTEXTO      = Contexto::COLABORADORES_COLABORADOR;
    public const CONTEXTO_FILA = Contexto::COLABORADORES_FILA;

    /** Reordenar uma fila (decisão 4A): Coordenação e Administrador. */
    public const ACAO_REORDENAR = 'prometheus.fila_reordenar';

    /** Ligar a conta de acesso (o usuário do Joomla) ao colaborador: só o Administrador (manual 7.2.16). */
    public const ACAO_CONTA = 'prometheus.conta_ligar';

    /** Parâmetros dos limites da carga (RN-34, RN-35), lidos das Regras. */
    public const LIMITE_CONDUCAO = 'conducao.limite_por_lider';
    public const LIMITE_EXECUCAO = 'execucao.limite_por_responsavel';

    /** Tipo de fila => rótulo (o mesmo nas abas, na ficha e nas mensagens). */
    public const TIPOS_DE_FILA = [
        'conducao' => 'COM_PROMETHEUS_COLABORADORES_FILA_CONDUCAO',
        'execucao' => 'COM_PROMETHEUS_COLABORADORES_FILA_EXECUCAO',
    ];

    public const TABELAS = [self::CONTEXTO => Tabelas::COLABORADORES, self::CONTEXTO_FILA => Tabelas::FILAS];

    /**
     * Contêiner filho onde o provider.php registrou os adaptadores e os casos de uso.
     */
    private ContainerInterface $container;

    public function boot(ContainerInterface $container): void
    {
        $this->container = $container;
    }

    public function tabelasComBloqueio(): array
    {
        return self::TABELAS;
    }

    public function casos(): CasosDoComponente
    {
        return $this->container->get(CasosDoComponente::class);
    }

    public function consulta(): ConsultaDosColaboradores
    {
        return $this->container->get(ConsultaDosColaboradores::class);
    }

    /**
     * Só o perfil Administrador liga a conta, mesmo que a ação tenha sido concedida a outro grupo (como a exclusão
     * definitiva): sem a Configuração para dizer quem é o Administrador, ninguém liga.
     */
    public function podeLigarConta(?User $usuario): bool
    {
        if ($usuario === null || !$usuario->authorise(self::ACAO_CONTA, self::OPCAO)) {
            return false;
        }

        $configuracao = Factory::getApplication()->bootComponent(Fontes::CONFIGURACAO);

        return $configuracao instanceof PerfilAdministrador && $configuracao->ehAdministrador((int) $usuario->id);
    }

    /**
     * @param   int  $atual  A conta ligada agora (0 sem conta): entra na lista mesmo fora dos grupos internos.
     *
     * @return  array<int, string>  As contas que se podem ligar: id => "Nome (login)".
     */
    public function contas(int $atual): array
    {
        $db     = $this->container->get(DatabaseInterface::class);
        $contas = (new ContasInternas($db))->contas();

        if ($atual > 0 && !isset($contas[$atual])) {
            $nome = (new CadastroDeColaboradoresJoomla($db))->nomeDaConta($atual);
            $contas[$atual] = (string) $nome;
        }

        return $contas;
    }

    /**
     * @param   list<int>  $ids  Os colaboradores.
     *
     * @return  array<int, array<string, int|null>>  Colaborador => tipo da fila => a carga; null sem dado (ninguém
     *                                               respondeu ao evento, como até a entrega 3).
     */
    public function cargas(array $ids): array
    {
        return $ids === [] ? [] : (new CargaPorEvento())->cargas($ids);
    }

    /**
     * @return  array<string, string|null>  Tipo da fila => o limite vigente da carga (RN-34, RN-35); null sem o
     *                                      parâmetro.
     */
    public function limites(): array
    {
        return [
            'conducao' => $this->parametro(self::LIMITE_CONDUCAO),
            'execucao' => $this->parametro(self::LIMITE_EXECUCAO),
        ];
    }

    /**
     * @return  array{areas: list<array{area: string, principal: bool}>, competencias: list<string>,
     *                setores: list<string>}  O perfil gravado, para a ficha.
     */
    public function perfilDe(int $id): array
    {
        $cadastro = new CadastroDeColaboradoresJoomla($this->container->get(DatabaseInterface::class));

        return [
            'areas'        => $this->consulta()->areasDos([$id])[$id] ?? [],
            'competencias' => $cadastro->competenciasDe($id)->itens,
            'setores'      => $cadastro->setoresDe($id)->itens,
        ];
    }

    public function colaborador(int $id): ?array
    {
        return $this->consulta()->colaborador($id);
    }

    public function doUsuario(int $usuarioId): int
    {
        return $this->consulta()->doUsuario($usuarioId);
    }

    public function fila(string $area, string $tipo): array
    {
        $fila = $this->consulta()->fila($area, $tipo);

        return $fila === null
            ? []
            : array_map(fn (\stdClass $m) => (int) $m->colaborador_id, $this->consulta()->membros((int) $fila->id));
    }

    /**
     * @return  list<int>  Os membros da fila na ordem automática (Fila::automatica()), para a tela de reordenar.
     */
    public function ordemAutomatica(int $filaId): array
    {
        return (new FilasDasAreasJoomla($this->container->get(DatabaseInterface::class)))->porId($filaId)->automatica();
    }

    public function designar(int $colaboradorId, string $area, string $tipo): void
    {
        $chave = new ChaveDaFila($area, TipoDeFila::from($tipo));
        $db    = $this->container->get(DatabaseInterface::class);

        try {
            $this->casos()->transacao()->executar(function () use ($db, $colaboradorId, $chave): void {
                // A fila trancada: duas designações na mesma área esperam uma pela outra, sem versão desatualizada.
                (new FilasDasAreasJoomla($db))->travar($chave);
                $this->casos()->designarNaFila()->executar(
                    $colaboradorId,
                    $chave,
                    (int) Factory::getApplication()->getIdentity()?->id
                );
            });
        } catch (FilaRecusada $e) {
            $this->carregarIdioma();

            throw new \DomainException(Text::_(match ($e->codigo) {
                FilaRecusada::VERSAO_DESATUALIZADA => 'COM_PROMETHEUS_COLABORADORES_ERRO_FILA_MUDOU_NA_FICHA',
                FilaRecusada::ORDEM_INVALIDA       => 'COM_PROMETHEUS_COLABORADORES_ERRO_FORA_DA_FILA',
                default                            => 'COM_PROMETHEUS_COLABORADORES_ERRO_FILA_INEXISTENTE',
            }), 0, $e);
        }
    }

    public function buscar(string $texto, int $limite, bool $aptoConduzir = false): array
    {
        return $this->consulta()->buscar($texto, $limite, $aptoConduzir);
    }

    public function rotulo(string $entidade, int $id): ?string
    {
        return $entidade === 'colaborador' ? ($this->colaborador($id)['nome'] ?? null) : null;
    }

    public function usoDoValor(UsoDoValorEvent $event): void
    {
        $this->carregarIdioma();
        $uso = $this->container->get(UsoDosValores::class)->uso($event->getDominio(), $event->getCodigo());

        if ($uso !== null) {
            $event->addResult($uso);
        }
    }

    /**
     * @throws  \RuntimeException  Sem a Configuração ou as Regras, ou item que não gravou.
     */
    public function semear(): void
    {
        $app          = Factory::getApplication();
        $configuracao = $app->bootComponent('com_prometheus_configuracao');
        $regras       = $app->bootComponent('com_prometheus_regras');

        if (!$configuracao instanceof ConfiguracaoService || !$regras instanceof RegrasService) {
            throw new \RuntimeException(self::OPCAO . ': a semente exige a Configuração e as Regras');
        }

        $db = $this->container->get(DatabaseInterface::class);

        (new SementeDosColaboradores(
            $configuracao,
            $regras,
            new CodigosSemeadosJoomla($db, Tabelas::SEMEADOS),
            new FilasDasAreasJoomla($db)
        ))->semear();
    }

    public function carregarIdioma(): void
    {
        Factory::getApplication()->getLanguage()->load(self::OPCAO, JPATH_ADMINISTRATOR . '/components/' . self::OPCAO);
    }

    private function parametro(string $codigo): ?string
    {
        $regras = Factory::getApplication()->bootComponent('com_prometheus_regras');

        try {
            return $regras instanceof RegrasService ? $regras->valor($codigo) : null;
        } catch (\DomainException) {
            return null;
        }
    }
}
