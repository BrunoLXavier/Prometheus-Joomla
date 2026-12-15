<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Valor\Situacao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\NovaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\RepositorioDeProspeccoes;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\AvaliacaoDaTemperatura;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\FotoDaProspeccao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Qualificacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\RegistroDaApresentacao;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\Temperatura;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As prospecções no banco do Joomla. O status é o estágio da associação do com_workflow.
 */
final class RepositorioDeProspeccoesJoomla implements RepositorioDeProspeccoes
{
    private const QUALIFICACAO = [
        'resultado_aderencia', 'area', 'areas_apoio', 'natureza', 'decisao_aderencia', 'trl_inicial',
    ];

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly EmpresasJoomla $empresas,
        private readonly EstagiosDoFluxo $estagios
    ) {
    }

    public function proximoSequencial(string $escopo, int $ano): int
    {
        $db = $this->db;

        // A linha fica travada até o fim da transação: duas criações no mesmo ano não pegam o mesmo número.
        $db->setQuery(
            $db->createQuery()->setQuery(
                'INSERT INTO ' . $db->quoteName(Tabelas::SEQUENCIAS) . ' ('
                . implode(', ', $db->quoteName(['escopo', 'ano', 'ultimo'])) . ') VALUES (:escopo, :ano, 1)'
                . ' ON DUPLICATE KEY UPDATE ' . $db->quoteName('ultimo') . ' = ' . $db->quoteName('ultimo') . ' + 1'
            )->bind(':escopo', $escopo)->bind(':ano', $ano, ParameterType::INTEGER)
        )->execute();

        return (int) $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('ultimo'))
                ->from($db->quoteName(Tabelas::SEQUENCIAS))
                ->where($db->quoteName('escopo') . ' = :escopo')
                ->where($db->quoteName('ano') . ' = :ano')
                ->bind(':escopo', $escopo)
                ->bind(':ano', $ano, ParameterType::INTEGER)
        )->loadResult();
    }

    public function criar(NovaProspeccao $nova): int
    {
        $abertura = $nova->abertura ?? throw new \LogicException('abertura');
        $agora    = gmdate('Y-m-d H:i:s');
        $linha    = (object) [
            'codigo'         => $nova->codigo,
            'numero_cliente' => $nova->numero,
            'ano'            => (int) $abertura->format('Y'),
            'data_abertura'  => $abertura->format('Y-m-d'),
            'empresa_id'     => $nova->empresaId,
            'porta_entrada'  => $nova->porta,
            'lider_id'       => $nova->liderId,
            'demanda_id'     => $nova->demandaId ?: null,
            'situacao'       => Situacao::Ativo->value,
            'created'        => $agora,
            'created_by'     => $nova->criadoPor,
            'modified'       => $agora,
            'modified_by'    => $nova->criadoPor,
        ];

        $this->db->insertObject(Tabelas::PROSPECCOES, $linha, 'id');

        return (int) $linha->id;
    }

    public function travar(int $id): ?string
    {
        $db = $this->db;

        // FOR UPDATE: a segunda transição da mesma prospecção espera a primeira terminar e lê o status novo.
        $existe = $db->setQuery(
            'SELECT ' . $db->quoteName('id') . ' FROM ' . $db->quoteName(Tabelas::PROSPECCOES) . ' WHERE '
            . $db->quoteName('id') . ' = ' . $id . ' FOR UPDATE'
        )->loadResult();

        return $existe ? $this->status($id) : null;
    }

    public function foto(int $id): ?FotoDaProspeccao
    {
        $linha  = $this->linha($id);
        $status = $linha ? $this->status($id) : null;

        if ($linha === null || $status === null) {
            return null;
        }

        $empresa = $this->empresas->dados((int) $linha->empresa_id);

        return new FotoDaProspeccao($this->pessoas($id), self::qualificacao($linha), [
            'porte'         => (string) ($empresa['porte'] ?? ''),
            'uf'            => (string) ($empresa['uf'] ?? ''),
            'liderId'       => (int) $linha->lider_id,
            'temperatura'   => (string) $linha->temperatura,
            'linkPasta'     => trim((string) $linha->link_pasta),
            'linkCanal'     => trim((string) $linha->link_canal),
            'decisao'       => (string) $linha->decisao_aderencia,
            'justificativa' => (string) $linha->justificativa_aderencia,
        ], self::registroDaApresentacao($linha));
    }

    public function apresentacao(int $id): ?RegistroDaApresentacao
    {
        $linha = $this->linha($id);

        return $linha === null ? null : self::registroDaApresentacao($linha);
    }

    public function marcarPercepcoes(int $id, \DateTimeImmutable $quando): ?string
    {
        $anterior = $this->linha($id)->percepcoes_registradas_em ?? null;
        $linha    = (object) [
            'id'                        => $id,
            'percepcoes_registradas_em' => $quando->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
        ];

        $this->db->updateObject(Tabelas::PROSPECCOES, $linha, 'id');

        return $anterior === null ? null : (string) $anterior;
    }

    public function respostasDaTemperatura(int $id): ?array
    {
        $linha = $this->linha($id);

        if ($linha === null) {
            return null;
        }

        $respostas = [];

        foreach (Temperatura::QUESTOES as $questao) {
            $valor               = $linha->{'temperatura_' . $questao};
            $respostas[$questao] = $valor === null ? null : (string) $valor;
        }

        return ['respostas' => $respostas, 'abertura' => (string) $linha->data_abertura];
    }

    public function gravarTemperatura(
        int $id,
        ?AvaliacaoDaTemperatura $avaliacao,
        string $momento,
        \DateTimeImmutable $quando
    ): array {
        $atual = $this->linha($id);
        $antes = [
            'temperatura'        => ($atual->temperatura ?? '') === '' ? null : (string) $atual->temperatura,
            'temperatura_pontos' => ($atual->temperatura_pontos ?? null) === null
                ? null : (string) $atual->temperatura_pontos,
        ];
        $linha = (object) [
            'id'                      => $id,
            'temperatura'             => $avaliacao?->temperatura(),
            'temperatura_soma'        => $avaliacao?->soma,
            'temperatura_fator'       => $avaliacao?->fator,
            'temperatura_pontos'      => $avaliacao?->pontos,
            'temperatura_corte'       => $avaliacao?->minimoQuente,
            'temperatura_avaliada_em' => $quando->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            'temperatura_momento'     => $momento,
        ];

        $this->db->updateObject(Tabelas::PROSPECCOES, $linha, 'id', true);

        return $antes;
    }

    public function gravarQualificacao(int $id, Qualificacao $qualificacao): array
    {
        $antes = array_intersect_key((array) $this->linha($id), array_flip(self::QUALIFICACAO));
        $linha = (object) [
            'id'                  => $id,
            'resultado_aderencia' => $qualificacao->resultado,
            'area'                => $qualificacao->area,
            'areas_apoio'         => implode(',', $qualificacao->areasDeApoio),
            'natureza'            => $qualificacao->natureza,
            // A decisão da Coordenação só vale para o resultado que a pede (RN-60).
            'decisao_aderencia'   => $qualificacao->pedeDecisao() ? ($antes['decisao_aderencia'] ?? null) : null,
            // O TRL inicial já preenchido não troca numa nova resposta (RF-DEM-014).
            'trl_inicial'         => $antes['trl_inicial'] ?? $qualificacao->trlInicial(),
            'modified'            => gmdate('Y-m-d H:i:s'),
        ];

        $this->db->updateObject(Tabelas::PROSPECCOES, $linha, 'id', true);

        return $antes;
    }

    public function trocarLider(int $id, int $colaboradorId): int
    {
        $anterior = (int) ($this->linha($id)->lider_id ?? 0);
        $linha    = (object) ['id' => $id, 'lider_id' => $colaboradorId, 'modified' => gmdate('Y-m-d H:i:s')];

        $this->db->updateObject(Tabelas::PROSPECCOES, $linha, 'id');

        return $anterior;
    }

    /**
     * @return  string|null  O código do status pelo estágio da associação.
     */
    public function status(int $id): ?string
    {
        $db       = $this->db;
        $contexto = Contexto::PROSPECCOES_PROSPECCAO;
        $estagio  = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('a.stage_id'))
                ->from($db->quoteName('#__workflow_associations', 'a'))
                ->where($db->quoteName('a.item_id') . ' = :id')
                ->where($db->quoteName('a.extension') . ' = :contexto')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':contexto', $contexto)
        )->loadResult();

        return $estagio === null ? null : $this->estagios->status((int) $estagio);
    }

    private function linha(int $id): ?object
    {
        $db = $this->db;

        return $db->setQuery(
            $db->createQuery()
                ->select('*')
                ->from($db->quoteName(Tabelas::PROSPECCOES))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject() ?: null;
    }

    /**
     * @return  list<array{grupo: string, pontoFocal: bool}>
     */
    private function pessoas(int $id): array
    {
        $db = $this->db;

        return array_map(
            fn (object $p) => ['grupo' => (string) $p->grupo, 'pontoFocal' => (bool) $p->ponto_focal],
            $db->setQuery(
                $db->createQuery()
                    ->select($db->quoteName(['grupo', 'ponto_focal']))
                    ->from($db->quoteName(Tabelas::PESSOAS))
                    ->where($db->quoteName('prospeccao_id') . ' = :id')
                    ->bind(':id', $id, ParameterType::INTEGER)
            )->loadObjectList()
        );
    }

    private static function qualificacao(object $linha): Qualificacao
    {
        $apoio = array_values(array_filter(explode(',', (string) $linha->areas_apoio)));

        return (new Qualificacao(
            (string) $linha->resultado_aderencia,
            (string) $linha->area,
            array_values(array_diff($apoio, [(string) $linha->area])),
            (string) $linha->natureza
        ))->comDecisao(
            (string) $linha->resultado_aderencia === Qualificacao::AVALIAR ? (string) $linha->decisao_aderencia : ''
        );
    }

    private static function registroDaApresentacao(object $linha): RegistroDaApresentacao
    {
        $em = $linha->percepcoes_registradas_em ?? null;

        return new RegistroDaApresentacao([
            'formato'      => (string) $linha->formato_apresentacao,
            'data'         => (string) $linha->data_apresentacao,
            'percepcoes'   => (string) $linha->percepcoes_oportunidades,
            'percepcoesEm' => $em === null ? null : new \DateTimeImmutable((string) $em, new \DateTimeZone('UTC')),
            'outrasDatas'  => [(string) $linha->data_visita, (string) $linha->data_resumo_cliente],
        ]);
    }
}
