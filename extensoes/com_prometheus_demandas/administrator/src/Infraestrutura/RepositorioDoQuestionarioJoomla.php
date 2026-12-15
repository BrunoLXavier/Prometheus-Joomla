<?php

namespace Prometheus\Component\Demandas\Administrator\Infraestrutura;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Component\Demandas\Administrator\Aplicacao\Porta\RepositorioDoQuestionario;
use Prometheus\Component\Demandas\Administrator\Dominio\Ponto;
use Prometheus\Component\Demandas\Administrator\Dominio\Questionario;
use Prometheus\Component\Demandas\Administrator\Dominio\RespostasDadas;
use Prometheus\Component\Demandas\Administrator\Dominio\ResultadoDoQuestionario;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * As versões do questionário e as respostas no banco do Joomla.
 */
final class RepositorioDoQuestionarioJoomla implements RepositorioDoQuestionario
{
    private readonly PerguntasJoomla $perguntas;

    public function __construct(private readonly DatabaseInterface $db)
    {
        $this->perguntas = new PerguntasJoomla($db);
    }

    public function emUso(): ?Questionario
    {
        $id = $this->idNaSituacao(Questionario::PUBLICADA);

        return $id > 0 ? $this->versao($id) : null;
    }

    public function versao(int $id): ?Questionario
    {
        $db    = $this->db;
        $linha = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['id', 'numero', 'situacao']))
                ->from($db->quoteName(Tabelas::VERSOES))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject();

        return $linha ? new Questionario(
            (int) $linha->id,
            (int) $linha->numero,
            (string) $linha->situacao,
            $this->perguntas->da($id)
        ) : null;
    }

    public function idDoRascunho(): int
    {
        return $this->idNaSituacao(Questionario::RASCUNHO);
    }

    public function travar(int $id): ?string
    {
        $db       = $this->db;
        // FOR UPDATE: a segunda publicação ou gravação do mesmo rascunho espera a primeira e lê a situação nova.
        $situacao = $db->setQuery(
            'SELECT ' . $db->quoteName('situacao') . ' FROM ' . $db->quoteName(Tabelas::VERSOES) . ' WHERE '
            . $db->quoteName('id') . ' = ' . $id . ' FOR UPDATE'
        )->loadResult();

        return $situacao === null ? null : (string) $situacao;
    }

    public function criarRascunho(Questionario $base, int $usuarioId, \DateTimeImmutable $quando): int
    {
        $db     = $this->db;
        $numero = 1 + (int) $db->setQuery(
            $db->createQuery()->select('MAX(' . $db->quoteName('numero') . ')')->from($db->quoteName(Tabelas::VERSOES))
        )->loadResult();

        return $this->criar($numero, $base, $usuarioId, $quando);
    }

    /**
     * Cria a versão com o número dado (a semente cria a versão 2 assim).
     */
    public function criar(int $numero, Questionario $base, int $usuarioId, \DateTimeImmutable $quando): int
    {
        $sql   = $quando->format('Y-m-d H:i:s');
        $linha = (object) [
            'numero'      => $numero,
            'situacao'    => Questionario::RASCUNHO,
            'created'     => $sql,
            'created_by'  => $usuarioId,
            'modified'    => $sql,
            'modified_by' => $usuarioId,
        ];
        $this->db->insertObject(Tabelas::VERSOES, $linha, 'id');
        $this->perguntas->gravar((int) $linha->id, $base->perguntas);

        return (int) $linha->id;
    }

    public function gravarPerguntas(int $id, array $perguntas, int $usuarioId, \DateTimeImmutable $quando): void
    {
        $this->perguntas->gravar($id, $perguntas);
        $this->tocar($id, $usuarioId, $quando, []);
    }

    public function publicar(int $id, int $usuarioId, \DateTimeImmutable $quando): int
    {
        $anterior = $this->idNaSituacao(Questionario::PUBLICADA);

        if ($anterior > 0) {
            $this->tocar($anterior, $usuarioId, $quando, ['situacao' => Questionario::ARQUIVADA]);
        }

        $this->tocar($id, $usuarioId, $quando, [
            'situacao'      => Questionario::PUBLICADA,
            'publicada'     => $quando->format('Y-m-d H:i:s'),
            'publicada_por' => $usuarioId,
        ]);

        return $anterior;
    }

    public function gravarResposta(
        int $prospeccaoId,
        RespostasDadas $respostas,
        ResultadoDoQuestionario $resultado,
        int $usuarioId
    ): int {
        $linha = (object) [
            'prospeccao_id'       => $prospeccaoId,
            'versao_id'           => $respostas->versao->id,
            'versao_numero'       => $respostas->versao->numero,
            'resultado_aderencia' => $resultado->aderencia,
            'area'                => $resultado->area,
            'areas_apoio'         => implode(',', $resultado->areasDeApoio),
            'natureza'            => $resultado->natureza,
            'created'             => gmdate('Y-m-d H:i:s'),
            'created_by'          => $usuarioId,
        ];
        $this->db->insertObject(Tabelas::RESPOSTAS, $linha, 'id');

        foreach ($respostas->itens() as $ordem => $item) {
            $itemDaLinha = (object) [
                'resposta_id'      => (int) $linha->id,
                'ordem'            => $ordem + 1,
                'enunciado'        => $item['enunciado'],
                'opcao'            => $item['opcao'],
                'sigla'            => $item['sigla'] === '' ? null : $item['sigla'],
                'papel'            => $item['papel'] === '' ? null : $item['papel'],
                'pontos_aderencia' => $item['pontos'][Ponto::ADERENCIA],
                'pontos_area'      => $item['pontos'][Ponto::AREA],
                'pontos_natureza'  => $item['pontos'][Ponto::NATUREZA],
            ];
            $this->db->insertObject(Tabelas::RESPOSTA_ITENS, $itemDaLinha);
        }

        return (int) $linha->id;
    }

    private function idNaSituacao(string $situacao): int
    {
        $db = $this->db;

        return (int) $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName(Tabelas::VERSOES))
                ->where($db->quoteName('situacao') . ' = :situacao')
                ->bind(':situacao', $situacao)
                ->order($db->quoteName('numero') . ' DESC'),
            0,
            1
        )->loadResult();
    }

    /**
     * @param   array<string, mixed>  $campos
     */
    private function tocar(int $id, int $usuarioId, \DateTimeImmutable $quando, array $campos): void
    {
        $linha = (object) ([
            'id'          => $id,
            'modified'    => $quando->format('Y-m-d H:i:s'),
            'modified_by' => $usuarioId,
        ] + $campos);
        $this->db->updateObject(Tabelas::VERSOES, $linha, 'id');
    }
}
