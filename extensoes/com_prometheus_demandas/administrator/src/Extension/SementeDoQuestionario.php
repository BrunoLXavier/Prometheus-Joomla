<?php

namespace Prometheus\Component\Demandas\Administrator\Extension;

use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Adaptador\CodigosSemeadosJoomla;
use Prometheus\Component\Demandas\Administrator\Dominio\Opcao;
use Prometheus\Component\Demandas\Administrator\Dominio\Pergunta;
use Prometheus\Component\Demandas\Administrator\Dominio\Ponto;
use Prometheus\Component\Demandas\Administrator\Dominio\Questionario;
use Prometheus\Component\Demandas\Administrator\Infraestrutura\RepositorioDoQuestionarioJoomla;
use Prometheus\Component\Demandas\Administrator\Infraestrutura\Tabelas;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A versão 2 do questionário (decisão 4A): as 16 perguntas da versão congelada, em português, lidas do
 * semente/questionario-versao-2.json. Idempotente pelo número da versão: com a versão 2 no banco (ou já semeada uma
 * vez), nada muda. Publicada se ainda não há versão em uso.
 */
final class SementeDoQuestionario
{
    public const NUMERO = 2;

    private const MARCA = 'versao:2';

    private const ARQUIVO = '/components/' . DemandasComponent::OPCAO . '/semente/questionario-versao-2.json';

    public function __construct(private readonly DatabaseInterface $db, private readonly CodigosSemeadosJoomla $marcas)
    {
    }

    /**
     * @throws  \RuntimeException  Arquivo da semente que não se lê.
     */
    public function semear(): void
    {
        // Na reinstalação e na atualização a marca já existe: gravá-la de novo duplicaria a chave.
        if (isset($this->marcas->todos()[self::MARCA])) {
            return;
        }

        if ($this->existe()) {
            $this->marcas->marcar([self::MARCA]);

            return;
        }

        $repositorio = new RepositorioDoQuestionarioJoomla($this->db);
        $agora       = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $emUso       = $repositorio->emUso();
        $id          = $repositorio->criar(self::NUMERO, $this->versao(), 0, $agora);

        if ($emUso === null) {
            $repositorio->publicar($id, 0, $agora);
        }

        $this->marcas->marcar([self::MARCA]);
    }

    private function existe(): bool
    {
        $db     = $this->db;
        $numero = self::NUMERO;

        return (int) $db->setQuery(
            $db->createQuery()
                ->select('COUNT(*)')
                ->from($db->quoteName(Tabelas::VERSOES))
                ->where($db->quoteName('numero') . ' = :numero')
                ->bind(':numero', $numero, ParameterType::INTEGER)
        )->loadResult() > 0;
    }

    private function versao(): Questionario
    {
        $texto = file_get_contents(JPATH_ADMINISTRATOR . self::ARQUIVO);
        $dados = $texto === false ? null : json_decode($texto, true, 16, JSON_THROW_ON_ERROR);

        if (!\is_array($dados) || !\is_array($dados['perguntas'] ?? null)) {
            throw new \RuntimeException(DemandasComponent::OPCAO . ': semente do questionário ilegível');
        }

        return new Questionario(0, self::NUMERO, Questionario::RASCUNHO, array_map(
            fn (array $p) => new Pergunta(
                (string) $p['enunciado'],
                array_map(fn (array $o) => new Opcao(
                    (string) $o['texto'],
                    array_map(
                        fn (array $n) => new Ponto(
                            (string) $n['dimensao'],
                            (string) $n['resultado'],
                            (int) $n['pontos']
                        ),
                        (array) ($o['pontos'] ?? [])
                    ),
                    (string) ($o['sigla'] ?? ''),
                    (string) ($o['ajuda'] ?? '')
                ), (array) $p['opcoes']),
                (string) ($p['ajuda'] ?? ''),
                (string) ($p['papel'] ?? '')
            ),
            $dados['perguntas']
        ));
    }
}
