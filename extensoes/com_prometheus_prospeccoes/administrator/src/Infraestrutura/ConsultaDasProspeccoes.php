<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Etapas;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Identificacao;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Leituras da prospecção para o serviço público, a ficha e as perguntas dos outros componentes.
 */
final class ConsultaDasProspeccoes
{
    /** Domínio => coluna que guarda o código; as listas (áreas de apoio, tags) separam os códigos por vírgula. */
    public const COLUNAS_DOS_DOMINIOS = [
        'area'                => ['area', 'areas_apoio'],
        'natureza_servico'    => ['natureza'],
        'temperatura'         => ['temperatura'],
        'papel_organizacao'   => ['papel_principal'],
        'porta_entrada'       => ['porta_entrada'],
        'resultado_aderencia' => ['resultado_aderencia'],
        'decisao_coordenacao' => ['decisao_aderencia'],
        'tag'                 => ['tags'],
        'formato_apresentacao' => ['formato_apresentacao'],
        'tipo_evidencia_aceite' => ['tipo_evidencia_aceite'],
        'motivo_nao_conversao'  => ['causa_nao_conversao'],
    ];

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly RepositorioDeProspeccoesJoomla $repositorio,
        private readonly EmpresasJoomla $empresas,
        private readonly EstagiosDoFluxo $estagios
    ) {
    }

    /**
     * @return  array{id: int, codigo: string, identificacao: string, empresaId: int, liderId: int, status: string,
     *                etapa: string, area: string, resultado: string, natureza: string, temperatura: string,
     *                abertura: string, situacao: string}|null
     */
    public function prospeccao(int $id): ?array
    {
        $db    = $this->db;
        $linha = $db->setQuery(
            $db->createQuery()
                ->select('*')
                ->from($db->quoteName(Tabelas::PROSPECCOES))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject();
        $status = $linha ? $this->repositorio->status($id) : null;

        if (!$linha || $status === null) {
            return null;
        }

        return [
            'id'            => $id,
            'codigo'        => (string) $linha->codigo,
            'identificacao' => $this->identificacao($linha),
            'empresaId'     => (int) $linha->empresa_id,
            'liderId'       => (int) $linha->lider_id,
            'status'        => $status,
            'etapa'         => Etapas::etapa($status),
            'area'          => (string) $linha->area,
            'resultado'     => (string) $linha->resultado_aderencia,
            'natureza'      => (string) $linha->natureza,
            'temperatura'   => (string) $linha->temperatura,
            'abertura'      => (string) $linha->data_abertura,
            'situacao'      => (string) $linha->situacao,
        ];
    }

    /**
     * Numa consulta só (a prospecção com o estágio dela) e com as empresas da raiz pedidas de uma vez ao serviço das
     * Empresas: o custo não cresce com a quantidade de prospecções.
     *
     * @return  list<array{id: int, identificacao: string, status: string, abertura: string}>  As da mesma raiz do
     *          CNPJ, as mais novas primeiro.
     */
    public function daRaiz(int $empresaId): array
    {
        $ids = $this->empresas->daMesmaRaiz($empresaId);

        if ($ids === []) {
            return [];
        }

        $db       = $this->db;
        $contexto = Contexto::PROSPECCOES_PROSPECCAO;
        $linhas   = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('p') . '.*')
                ->select($db->quoteName('a.stage_id', 'estagio'))
                ->from($db->quoteName(Tabelas::PROSPECCOES, 'p'))
                ->join('INNER', $db->quoteName('#__workflow_associations', 'a'), $db->quoteName('a.item_id') . ' = '
                    . $db->quoteName('p.id') . ' AND ' . $db->quoteName('a.extension') . ' = :contexto')
                ->whereIn($db->quoteName('p.empresa_id'), $ids)
                ->bind(':contexto', $contexto)
                ->order($db->quoteName('p.id') . ' DESC')
        )->loadObjectList();
        $empresas = $this->empresas->dadosDe($ids);
        $lista    = [];

        foreach ($linhas as $linha) {
            $status = (string) $this->estagios->status((int) $linha->estagio);

            if ($status !== '') {
                $lista[] = [
                    'id'            => (int) $linha->id,
                    'identificacao' => $this->montarIdentificacao($linha, $empresas[(int) $linha->empresa_id] ?? null),
                    'status'        => $status,
                    'abertura'      => (string) $linha->data_abertura,
                ];
            }
        }

        return $lista;
    }

    /**
     * SIGLA-NNN/AAAA com a sigla atual da raiz da empresa.
     *
     * @param   object  $linha  A linha da prospecção.
     */
    public function identificacao(object $linha): string
    {
        return $this->montarIdentificacao($linha, $this->empresas->dados((int) $linha->empresa_id));
    }

    /**
     * @param   array{sigla: string, raiz: string}|null  $empresa  A empresa já lida; sem ela, só o número e o ano.
     */
    private function montarIdentificacao(object $linha, ?array $empresa): string
    {
        $sigla = $empresa === null ? '' : ($empresa['sigla'] ?: $this->empresas->sigla($empresa['raiz']));

        return Identificacao::exibida($sigla, (int) $linha->numero_cliente, (int) $linha->ano);
    }

    /**
     * Prospecções ativas, a partir da Apresentação e não encerradas, em que cada colaborador é Líder (RN-78).
     *
     * @param   list<int>  $ids  Colaboradores.
     *
     * @return  array<int, int>  Colaborador => quantas.
     */
    public function cargaDeConducao(array $ids): array
    {
        $carga = array_fill_keys($ids, 0);

        if ($ids === []) {
            return $carga;
        }

        $db       = $this->db;
        $contexto = Contexto::PROSPECCOES_PROSPECCAO;
        $ativo    = Situacao::Ativo->value;
        $fora     = $this->estagios->estagios([Etapas::TRIAGEM, ...Etapas::FINAIS]) ?: [0];
        $linhas   = $db->setQuery(
            $db->createQuery()
                ->select([$db->quoteName('p.lider_id'), 'COUNT(*) AS ' . $db->quoteName('quantas')])
                ->from($db->quoteName(Tabelas::PROSPECCOES, 'p'))
                ->join('INNER', $db->quoteName('#__workflow_associations', 'a'), $db->quoteName('a.item_id') . ' = '
                    . $db->quoteName('p.id') . ' AND ' . $db->quoteName('a.extension') . ' = :contexto')
                ->whereIn($db->quoteName('p.lider_id'), $ids)
                ->whereNotIn($db->quoteName('a.stage_id'), $fora)
                ->where($db->quoteName('p.situacao') . ' = :ativo')
                ->bind(':contexto', $contexto)
                ->bind(':ativo', $ativo)
                ->group($db->quoteName('p.lider_id'))
        )->loadObjectList();

        foreach ($linhas as $linha) {
            $carga[(int) $linha->lider_id] = (int) $linha->quantas;
        }

        return $carga;
    }

    /**
     * @return  int  Quantas prospecções citam o registro (a empresa, o contato ou o colaborador).
     */
    public function citacoes(string $contexto, int $id): int
    {
        $db = $this->db;
        [$tabela, $colunas] = match ($contexto) {
            Contexto::EMPRESAS_EMPRESA          => [null, ['empresa_id']],
            Contexto::CONTATOS_CONTATO          => [Tabelas::PESSOAS, ['contato_id']],
            Contexto::COLABORADORES_COLABORADOR => [null, ['lider_id', 'agente_negocios_id',
                'responsavel_execucao_id']],
            default                             => [null, []],
        };

        if ($colunas === []) {
            return 0;
        }

        $ids = $tabela === null
            ? $this->quemCita(Tabelas::PROSPECCOES, 'id', $colunas, $id)
            : $this->quemCita($tabela, 'prospeccao_id', $colunas, $id);

        if ($contexto === Contexto::EMPRESAS_EMPRESA) {
            $ids = [...$ids, ...$this->quemCita(Tabelas::EMPRESAS, 'prospeccao_id', ['empresa_id'], $id),
                ...$this->quemCita(Tabelas::PARCEIROS, 'prospeccao_id', ['empresa_id'], $id)];
        } elseif ($contexto === Contexto::COLABORADORES_COLABORADOR) {
            $ids = [...$ids, ...$this->quemCita(Tabelas::PESSOAS, 'prospeccao_id', ['colaborador_id'], $id)];
        }

        return \count(array_unique($ids));
    }

    /**
     * @return  int  Quantas prospecções usam o valor do domínio.
     */
    public function usoDoValor(string $dominio, string $codigo): int
    {
        $db        = $this->db;

        // Os domínios das tabelas próprias: o tipo do parceiro e o item do handoff (a marca inativada também cita).
        $propria = [
            ParceirosJoomla::DOMINIO => [Tabelas::PARCEIROS, 'tipo'],
            HandoffJoomla::DOMINIO   => [Tabelas::HANDOFF, 'item'],
        ][$dominio] ?? null;

        if ($propria !== null) {
            return (int) $db->setQuery(
                $db->createQuery()
                    ->select('COUNT(DISTINCT ' . $db->quoteName('prospeccao_id') . ')')
                    ->from($db->quoteName($propria[0]))
                    ->where($db->quoteName($propria[1]) . ' = :codigo')
                    ->bind(':codigo', $codigo)
            )->loadResult();
        }

        $consulta  = $db->createQuery()->select('COUNT(*)')->from($db->quoteName(Tabelas::PROSPECCOES));
        $condicoes = [];

        foreach (self::COLUNAS_DOS_DOMINIOS[$dominio] ?? [] as $i => $coluna) {
            $condicoes[] = 'FIND_IN_SET(:codigo' . $i . ', ' . $db->quoteName($coluna) . ') > 0';
            $consulta->bind(':codigo' . $i, $codigo);
        }

        return $condicoes === [] ? 0
            : (int) $db->setQuery($consulta->where('(' . implode(' OR ', $condicoes) . ')'))->loadResult();
    }

    /**
     * @param   list<string>  $colunas
     *
     * @return  list<int>
     */
    private function quemCita(string $tabela, string $chave, array $colunas, int $id): array
    {
        $db       = $this->db;
        $consulta = $db->createQuery()->select($db->quoteName($chave))->from($db->quoteName($tabela));

        $condicoes = [];

        foreach ($colunas as $i => $coluna) {
            $condicoes[] = $db->quoteName($coluna) . ' = :id' . $i;
            $consulta->bind(':id' . $i, $id, ParameterType::INTEGER);
        }

        $consulta->where('(' . implode(' OR ', $condicoes) . ')');

        return array_map('intval', $db->setQuery($consulta)->loadColumn());
    }
}
