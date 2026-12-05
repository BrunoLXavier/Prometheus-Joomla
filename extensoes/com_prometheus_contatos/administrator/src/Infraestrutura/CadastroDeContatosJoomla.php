<?php

namespace Prometheus\Component\Contatos\Administrator\Infraestrutura;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Component\Contatos\Administrator\Aplicacao\Porta\CadastroDeContatos;
use Prometheus\Component\Contatos\Administrator\Dominio\ContatoRecusado;
use Prometheus\Component\Contatos\Administrator\Dominio\SituacaoDoContato;
use Prometheus\Component\Contatos\Administrator\Extension\ContatosComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Os contatos gravados em #__prometheus_contatos_contato.
 */
final class CadastroDeContatosJoomla implements CadastroDeContatos
{
    /** Os campos que a anonimização apaga (RD-04), além da situação. */
    public const PESSOAIS = ['nome', 'email', 'telefone', 'observacoes', 'finalidade'];

    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    public function situacao(int $id): ?SituacaoDoContato
    {
        $db    = $this->db;
        $valor = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('situacao'))
                ->from($db->quoteName(Tabelas::CONTATOS))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadResult();

        return $valor === null ? null : SituacaoDoContato::from((string) $valor);
    }

    public function dadosPessoais(int $id): array
    {
        $db    = $this->db;
        $linha = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName([...self::PESSOAIS, 'situacao']))
                ->from($db->quoteName(Tabelas::CONTATOS))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadAssoc();

        return array_map(fn ($valor) => $valor === null ? null : (string) $valor, $linha ?? []);
    }

    public function anonimizar(int $id, int $usuarioId, string $motivo, string $nome): void
    {
        $db       = $this->db;
        $agora    = Factory::getDate()->toSql();
        $situacao = SituacaoDoContato::Anonimizado->value;
        $consulta = $db->createQuery()->update($db->quoteName(Tabelas::CONTATOS));

        foreach (['email', 'telefone'] as $coluna) {
            $consulta->set($db->quoteName($coluna) . " = ''");
        }

        foreach (['observacoes', 'finalidade', 'motivo_inativacao'] as $coluna) {
            $consulta->set($db->quoteName($coluna) . ' = NULL');
        }

        $db->setQuery(
            $consulta
                ->set($db->quoteName('nome') . ' = :nome')
                ->set($db->quoteName('situacao') . ' = :situacao')
                ->set($db->quoteName('anonimizado') . ' = :agora')
                ->set($db->quoteName('anonimizado_by') . ' = :usuario')
                ->set($db->quoteName('motivo_anonimizacao') . ' = :motivo')
                ->set($db->quoteName('modified') . ' = :agora2')
                ->set($db->quoteName('modified_by') . ' = :usuario2')
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':nome', $nome)
                ->bind(':situacao', $situacao)
                ->bind([':agora', ':agora2'], $agora)
                ->bind([':usuario', ':usuario2'], $usuarioId, ParameterType::INTEGER)
                ->bind(':motivo', $motivo)
                ->bind(':id', $id, ParameterType::INTEGER)
        )->execute();
    }

    /**
     * "Contato anonimizado nº <id>", gravado sempre em pt-BR, qualquer que seja o idioma de quem anonimiza, para a
     * busca e a exportação acharem o registro pelo mesmo texto (decisão 7B). Sem o arquivo pt-BR do componente,
     * recusa: a chave crua nunca vira nome.
     */
    public function nomeAnonimizado(int $id): string
    {
        $chave  = 'COM_PROMETHEUS_CONTATOS_NOME_ANONIMIZADO';
        $idioma = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage('pt-BR');
        $pasta  = JPATH_ADMINISTRATOR . '/components/' . ContatosComponent::OPCAO;

        if (!$idioma->load(ContatosComponent::OPCAO, $pasta, 'pt-BR', true, false) || !$idioma->hasKey($chave)) {
            throw new ContatoRecusado(ContatoRecusado::NOME_ANONIMIZADO);
        }

        return sprintf($idioma->_($chave), $id);
    }
}
