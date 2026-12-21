<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Language;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\Exception\ExecutionFailureException;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Auditoria\AcaoAuditada;
use Prometheus\Biblioteca\Auditoria\EventoDeAuditoria;
use Prometheus\Biblioteca\Joomla\Adaptador\AuditoriaJoomla;
use Prometheus\Biblioteca\Joomla\Campo\DinheiroNaTela;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Email\EmailNoIdioma;
use Prometheus\Biblioteca\Joomla\Email\ModeloDoComMails;
use Prometheus\Biblioteca\Relogio\RelogioDoSistema;
use Prometheus\Component\Auditoria\Administrator\Extension\AuditoriaService;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresService;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasService;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\AvisosDoTicket;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\AvisoDoTicket;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesComponent;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O aviso do ticket médio no banco do Joomla e pelo modelo do com_mails (com_prometheus_prospeccoes.ticket), que o
 * Administrador edita em Sistema › Modelos de e-mail, no idioma da administração de quem recebe. Vai a cada conta
 * ativa do grupo da Coordenação (o das Opções da Configuração) que não tem a marca da faixa (decisão 8B). A falha vai
 * ao log prometheus.php.
 */
final class AvisosDoTicketJoomla implements AvisosDoTicket
{
    public const OPCAO  = 'com_prometheus_prospeccoes';
    public const MODELO = 'com_prometheus_prospeccoes.ticket';

    /** O nome, na trilha do aviso, da faixa máxima avisada (decimal na moeda base). */
    private const FAIXA_AVISADA = 'faixa_maxima';

    /** As marcas que o texto do modelo pode usar (o nome de quem recebe entra sozinho). */
    public const MARCAS = ['nome', 'prospeccao', 'empresa', 'lider', 'minima', 'maxima', 'ticket', 'etapa', 'link'];

    public function __construct(
        private readonly DatabaseInterface $db,
        private readonly SolucaoTecnicaJoomla $solucao = new SolucaoTecnicaJoomla()
    ) {
    }

    /**
     * O modelo padrão, com as chaves do .ini; o que já existe fica como o Administrador o deixou.
     *
     * @throws  \RuntimeException  O com_mails recusou a gravação.
     */
    public function semearModelo(): void
    {
        (new ModeloDoComMails($this->db))->garantir(
            self::OPCAO,
            self::MODELO,
            ['COM_PROMETHEUS_PROSPECCOES_EMAIL_TICKET_SUBJECT', 'COM_PROMETHEUS_PROSPECCOES_EMAIL_TICKET_BODY'],
            self::MARCAS
        );
    }

    public function situacao(int $id): AvisoDoTicket
    {
        $db      = $this->db;
        $avisada = $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('faixa_avisada'))
                ->from($db->quoteName(Tabelas::PROSPECCOES))
                ->where($db->quoteName('id') . ' = :id')
                ->bind(':id', $id, ParameterType::INTEGER)
        )->loadResult();

        $maxima = $this->solucao->doId($id)?->valor()->maxima;

        return (new AvisoDoTicket(
            $maxima,
            $this->solucao->parametro(SolucaoTecnicaJoomla::TICKET),
            $avisada === null ? null : (string) $avisada
        ))->comPessoas($this->coordenacao(), $maxima === null ? [] : $this->marcadas($id, $maxima));
    }

    /**
     * @return  list<int>  Quem tem a marca do aviso desta faixa máxima (decimal na moeda base).
     */
    private function marcadas(int $id, string $faixa): array
    {
        $db = $this->db;

        return array_map('intval', $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('user_id'))
                ->from($db->quoteName(Tabelas::AVISOS))
                ->where($db->quoteName('prospeccao_id') . ' = :id')
                ->where($db->quoteName('faixa') . ' = CAST(:faixa AS DECIMAL(20,4))')
                ->bind(':id', $id, ParameterType::INTEGER)
                ->bind(':faixa', $faixa)
        )->loadColumn());
    }

    public function marcar(int $id, string $faixa): void
    {
        $linha = (object) ['id' => $id, 'faixa_avisada' => $faixa];

        $this->db->updateObject(Tabelas::PROSPECCOES, $linha, 'id');
    }

    public function marcarPessoa(int $id, int $usuarioId, string $faixa): void
    {
        $linha = (object) [
            'prospeccao_id' => $id,
            'user_id'       => $usuarioId,
            'faixa'         => $faixa,
            'enviado_em'    => Factory::getDate()->toSql(),
        ];

        try {
            $this->db->insertObject(Tabelas::AVISOS, $linha);
        } catch (ExecutionFailureException $e) {
            // A marca que outra gravação pôs antes (o índice único; 1062 no mysqli, SQLSTATE 23000 no PDO): o aviso
            // já saiu a essa pessoa.
            if (!\in_array($e->getCode(), [1062, 23000], true)) {
                throw $e;
            }
        }
    }

    public function tomarAVez(int $id): bool
    {
        return (new VezDoAviso($this->db))->tomar($id);
    }

    public function liberarAVez(int $id): void
    {
        (new VezDoAviso($this->db))->liberar($id);
    }

    public function enviarA(int $id, AvisoDoTicket $aviso, int $usuarioId): bool
    {
        $marcas = $this->marcas($id);

        try {
            return (new EmailNoIdioma($this->db))->enviar(
                self::OPCAO,
                self::MODELO,
                $usuarioId,
                fn (string $tag) => $marcas + $this->noIdioma($id, $aviso, $this->idioma($tag))
            ) !== false;
        } catch (\Throwable $erro) {
            $this->registrar($id, 'a ' . $usuarioId . ': ' . $erro->getMessage());

            return false;
        }
    }

    /**
     * @return  list<int>  As contas ativas do grupo da Coordenação.
     */
    private function coordenacao(): array
    {
        $configuracao = Factory::getApplication()->bootComponent('com_prometheus_configuracao');
        $grupo        = $configuracao instanceof ConfiguracaoService
            ? $configuracao->gruposDosPerfis()['coordenacao'] : 0;

        if ($grupo <= 0) {
            return [];
        }

        $contas = array_map('intval', Access::getUsersByGroup($grupo));

        if ($contas === []) {
            return [];
        }

        $db = $this->db;

        return array_map('intval', $db->setQuery(
            $db->createQuery()
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__users'))
                ->whereIn($db->quoteName('id'), $contas)
                ->where($db->quoteName('block') . ' = 0')
                ->order($db->quoteName('id'))
        )->loadColumn());
    }

    /**
     * O motivo é texto gravado como dado: sai no idioma padrão da administração (sem arquivo nele, no pt-BR), com a
     * faixa e o ticket, e o evento é do sistema (usuário 0, "Sistema" no Histórico).
     */
    public function registrarEnvio(int $id, AvisoDoTicket $aviso): void
    {
        $idioma = $this->idioma((string) ComponentHelper::getParams('com_languages')->get('administrator', 'pt-BR'));

        if (!$idioma->hasKey('COM_PROMETHEUS_PROSPECCOES_TICKET_AVISO_TRILHA')) {
            $idioma = $this->idioma('pt-BR');
        }

        $base   = Fontes::moedaBase();
        $motivo = sprintf(
            $idioma->_('COM_PROMETHEUS_PROSPECCOES_TICKET_AVISO_TRILHA'),
            $base === null ? (string) $aviso->maxima : DinheiroNaTela::formatar($aviso->maxima, $base, $idioma),
            $base === null ? (string) $aviso->ticket : DinheiroNaTela::formatar($aviso->ticket, $base, $idioma)
        );

        (new AuditoriaJoomla($this->db, new RelogioDoSistema()))->registrar(
            (new EventoDeAuditoria(ProspeccoesComponent::CONTEXTO, $id, AcaoAuditada::AVISO_POR_EMAIL, 0))
                ->comValores([], [self::FAIXA_AVISADA => $aviso->maxima, 'ticket' => $aviso->ticket])
                ->comMotivo($motivo)
        );
    }

    public function enviadoEm(int $id, string $faixa): ?string
    {
        $auditoria = Factory::getApplication()->bootComponent('com_prometheus_auditoria');
        $ultimo    = $auditoria instanceof AuditoriaService
            ? $auditoria->ultimoEvento(ProspeccoesComponent::CONTEXTO, $id, AcaoAuditada::AVISO_POR_EMAIL) : null;
        $avisada   = (string) ($ultimo['depois'][self::FAIXA_AVISADA] ?? '');

        return $ultimo !== null && $avisada !== '' && $faixa !== '' && bccomp($avisada, $faixa, 4) === 0
            ? $ultimo['criado'] : null;
    }

    /**
     * @return  array<string, string>  O que não depende do idioma: a prospecção, a empresa, o Líder e o link.
     */
    private function marcas(int $id): array
    {
        $app         = Factory::getApplication();
        $prospeccoes = $app->bootComponent(self::OPCAO);
        $prospeccao  = $prospeccoes instanceof ProspeccoesService ? $prospeccoes->prospeccao($id) : null;
        $empresas    = $app->bootComponent('com_prometheus_empresas');
        $colabs      = $app->bootComponent('com_prometheus_colaboradores');

        return [
            'prospeccao' => (string) ($prospeccao['identificacao'] ?? ''),
            'empresa'    => (string) ($empresas instanceof EmpresasService && $prospeccao !== null
                ? ($empresas->empresa($prospeccao['empresaId'])['razaoSocial'] ?? '') : ''),
            'lider'      => (string) ($colabs instanceof ColaboradoresService && $prospeccao !== null
                ? ($colabs->colaborador($prospeccao['liderId'])['nome'] ?? '') : ''),
            'link'       => Uri::root() . 'administrator/index.php?option=' . self::OPCAO . '&view=ficha&id=' . $id,
        ];
    }

    /**
     * @return  array<string, string>  No idioma de quem recebe: a faixa e o ticket na moeda base e a etapa.
     */
    private function noIdioma(int $id, AvisoDoTicket $aviso, Language $idioma): array
    {
        $prospeccoes = Factory::getApplication()->bootComponent(self::OPCAO);
        $status      = $prospeccoes instanceof ProspeccoesService
            ? (string) ($prospeccoes->prospeccao($id)['status'] ?? '') : '';
        $base        = Fontes::moedaBase();
        $minima      = $this->solucao->doId($id)?->valor()->minima;

        return [
            'minima' => $base === null ? '' : DinheiroNaTela::formatar($minima, $base, $idioma),
            'maxima' => $base === null ? '' : DinheiroNaTela::formatar($aviso->maxima, $base, $idioma),
            'ticket' => $base === null ? '' : DinheiroNaTela::formatar($aviso->ticket, $base, $idioma),
            'etapa'  => $prospeccoes instanceof ProspeccoesService && $status !== ''
                ? $prospeccoes->nomeDoStatusEm($status, $idioma) : $status,
        ];
    }

    /**
     * Um idioma que não é o da tela, com os textos deste componente.
     */
    private function idioma(string $tag): Language
    {
        $idioma = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);
        $idioma->load(self::OPCAO, JPATH_ADMINISTRATOR . '/components/' . self::OPCAO);

        return $idioma;
    }

    private function registrar(int $id, string $mensagem): void
    {
        Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
        Log::add(self::OPCAO . ': aviso do ticket da prospecção ' . $id . ': ' . $mensagem, Log::ERROR, 'prometheus');
    }
}
