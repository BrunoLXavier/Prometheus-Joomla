<?php

namespace Prometheus\Component\Auditoria\Administrator\Model;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Joomla\Campo\DataNaTela;
use Prometheus\Biblioteca\Joomla\Config\CamposDoFormulario;
use Prometheus\Biblioteca\Joomla\Idioma;
use Prometheus\Biblioteca\Joomla\Tela\ValorDoCampo;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Um evento da trilha e a tabela campo a campo com antes e depois (RD-12). O campo da RN-51 aparece mascarado mesmo
 * que tenha sido gravado inteiro. Os valores saem como a ficha os mostra (ValorDoCampo), em texto; a tela os escapa.
 */
class EventoModel extends BaseDatabaseModel
{
    /**
     * Ver AuditoriaComponent::OPCAO.
     *
     * @var string
     */
    protected $option = AuditoriaComponent::OPCAO;

    /**
     * Campos cujo valor é o id de um usuário.
     */
    private const USUARIOS = ['em_edicao_por', 'checked_out', 'created_by', 'modified_by'];

    /**
     * Campos cujo valor é uma data em UTC.
     */
    private const DATAS = ['desde', 'ultimo_sinal'];

    public function evento(int $id): ?\stdClass
    {
        $db = $this->getDatabase();

        $evento = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName(['a.id', 'a.contexto', 'a.registro_id', 'a.acao', 'a.usuario_id']))
                ->select($db->quoteName(['a.antes', 'a.depois', 'a.motivo', 'a.criado']))
                ->select($db->quoteName('u.name', 'quem'))
                ->from($db->quoteName(EventosModel::TABELA, 'a'))
                ->join(
                    'LEFT',
                    $db->quoteName('#__users', 'u'),
                    $db->quoteName('u.id') . ' = ' . $db->quoteName('a.usuario_id')
                )
                ->where($db->quoteName('a.id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadObject();

        return $evento ?: null;
    }

    /**
     * @return  list<array{campo: string, antes: string, depois: string}>
     */
    public function linhas(\stdClass $evento): array
    {
        $antes     = (array) json_decode((string) $evento->antes, true);
        $depois    = (array) json_decode((string) $evento->depois, true);
        $sensiveis = CamposDoFormulario::sensiveis($evento->contexto);
        $rotulos   = $this->rotulos($evento->contexto);
        $linhas    = [];

        foreach (array_unique(array_merge(array_keys($antes), array_keys($depois))) as $campo) {
            $campo    = (string) $campo;
            $linhas[] = [
                'campo'  => $this->rotulo($campo, $rotulos, $evento->acao),
                'antes'  => $this->valor($campo, $antes, $sensiveis, $evento),
                'depois' => $this->valor($campo, $depois, $sensiveis, $evento),
            ];
        }

        return $linhas;
    }

    /**
     * @return  array<string, string>  Campo => chave do rótulo, do formulário do registro (com o idioma do dono).
     */
    private function rotulos(string $contexto): array
    {
        $componente = CamposDoFormulario::componente($contexto);

        if ($componente !== null) {
            $pasta = JPATH_ADMINISTRATOR . '/components/' . $componente;
            Factory::getApplication()->getLanguage()->load($componente, $pasta);
        }

        return CamposDoFormulario::rotulos($contexto) + Rotulos::CAMPOS
            + ($contexto === Rotulos::GRUPO ? Rotulos::CAMPOS_DO_GRUPO : []);
    }

    /**
     * @param   array<string, string>  $rotulos  Campo => chave.
     */
    private function rotulo(string $campo, array $rotulos, string $acao): string
    {
        if ($acao === AcaoAuditada::PERMISSAO && str_contains($campo, '/')) {
            [$acaoDaAcl, $grupo] = explode('/', $campo, 2);

            return Text::sprintf('COM_PROMETHEUS_AUDITORIA_REGRA_DO_GRUPO', $acaoDaAcl, $this->grupo((int) $grupo));
        }

        return isset($rotulos[$campo]) ? Text::_($rotulos[$campo]) : $campo;
    }

    /**
     * @param   array<string, mixed>  $valores    Antes ou depois.
     * @param   array<string, string> $sensiveis  Campo => máscara.
     */
    private function valor(string $campo, array $valores, array $sensiveis, \stdClass $evento): string
    {
        $valor = $valores[$campo] ?? null;

        $ehRegra = $evento->acao === AcaoAuditada::PERMISSAO && str_contains($campo, '/');

        return match (true) {
            $valor === null, $valor === ''      => Text::_('COM_PROMETHEUS_AUDITORIA_VAZIO'),
            ($sensiveis[$campo] ?? null) === EventoDeAuditoria::MASCARA_PESSOAL,
            $valor === EventoDeAuditoria::MASCARA_PESSOAL => $this->textoDoDadoPessoal(),
            isset($sensiveis[$campo]),
            $valor === EventoDeAuditoria::MASCARA => Text::_('COM_PROMETHEUS_AUDITORIA_MASCARADO'),
            $ehRegra                             => Text::_($valor === 1 ? 'JLIB_RULES_ALLOWED' : 'JLIB_RULES_DENIED'),
            \in_array($campo, self::USUARIOS, true) => $this->usuario((int) $valor),
            \in_array($campo, self::DATAS, true) => DataNaTela::comHora($valor),
            \is_scalar($valor) => ValorDoCampo::texto($evento->contexto, $campo, $valor) ?? (string) $valor,
            default => (string) json_encode($valor, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        };
    }

    private function textoDoDadoPessoal(): string
    {
        Idioma::carregar();

        return Text::_(EventoDeAuditoria::MASCARA_PESSOAL);
    }

    private function usuario(int $id): string
    {
        $db   = $this->getDatabase();
        $nome = $db->setQuery(
            $db->createQuery()->select($db->quoteName('name'))->from($db->quoteName('#__users'))
                ->where($db->quoteName('id') . ' = :id')->bind(':id', $id, ParameterType::INTEGER)
        )->loadResult();

        return $nome !== null ? (string) $nome : Text::sprintf('COM_PROMETHEUS_AUDITORIA_USUARIO_N', $id);
    }

    private function grupo(int $id): string
    {
        $db    = $this->getDatabase();
        $titulo = $db->setQuery(
            $db->createQuery()->select($db->quoteName('title'))->from($db->quoteName('#__usergroups'))
                ->where($db->quoteName('id') . ' = :id')->bind(':id', $id, ParameterType::INTEGER)
        )->loadResult();

        return $titulo !== null ? (string) $titulo : Text::sprintf('COM_PROMETHEUS_AUDITORIA_GRUPO_N', $id);
    }
}
