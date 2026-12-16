<?php

namespace Prometheus\Component\Prospeccoes\Administrator\Infraestrutura;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;
use Prometheus\Biblioteca\Joomla\Campo\DinheiroNaTela;
use Prometheus\Biblioteca\Joomla\Campo\Fontes;
use Prometheus\Biblioteca\Joomla\Email\EmailNoIdioma;
use Prometheus\Biblioteca\Joomla\Email\ModeloDoComMails;
use Prometheus\Component\Colaboradores\Administrator\Extension\ColaboradoresService;
use Prometheus\Component\Configuracao\Administrator\Extension\ConfiguracaoService;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasService;
use Prometheus\Component\Prospeccoes\Administrator\Aplicacao\Porta\AvisosDoTicket;
use Prometheus\Component\Prospeccoes\Administrator\Dominio\AvisoDoTicket;
use Prometheus\Component\Prospeccoes\Administrator\Extension\ProspeccoesService;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * O aviso do ticket médio no banco do Joomla e pelo modelo do com_mails (com_prometheus_prospeccoes.ticket), que o
 * Administrador edita em Sistema › Modelos de e-mail, no idioma da administração de quem recebe. Vai a cada conta
 * ativa do grupo da Coordenação (o das Opções da Configuração). A falha vai ao log prometheus.php.
 */
final class AvisosDoTicketJoomla implements AvisosDoTicket
{
    public const OPCAO  = 'com_prometheus_prospeccoes';
    public const MODELO = 'com_prometheus_prospeccoes.ticket';

    /** As marcas que o texto do modelo pode usar (o nome de quem recebe entra sozinho). */
    public const MARCAS = ['nome', 'prospeccao', 'empresa', 'lider', 'minima', 'maxima', 'ticket', 'link'];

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
    public static function semearModelo(): void
    {
        (new ModeloDoComMails(Factory::getContainer()->get(DatabaseInterface::class)))->garantir(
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

        return new AvisoDoTicket(
            $this->solucao->doId($id)?->valor()->maxima,
            $this->solucao->parametro(SolucaoTecnicaJoomla::TICKET),
            $avisada === null ? null : (string) $avisada
        );
    }

    public function marcar(int $id, string $faixa): void
    {
        $linha = (object) ['id' => $id, 'faixa_avisada' => $faixa];

        $this->db->updateObject(Tabelas::PROSPECCOES, $linha, 'id');
    }

    public function enviar(int $id, AvisoDoTicket $aviso): bool
    {
        $pessoas = $this->coordenacao();

        if ($pessoas === []) {
            $this->registrar($id, 'nenhuma pessoa ativa na Coordenação');

            return false;
        }

        $marcas = $this->marcas($id, $aviso);
        $email  = new EmailNoIdioma($this->db);
        $todas  = true;

        foreach ($pessoas as $usuarioId) {
            try {
                $saiu = $email->enviar(self::OPCAO, self::MODELO, $usuarioId, fn () => $marcas);
            } catch (\Throwable $erro) {
                $saiu = false;
                $this->registrar($id, 'a ' . $usuarioId . ': ' . $erro->getMessage());
            }

            $todas = $todas && $saiu !== false;
        }

        return $todas;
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
     * @return  array<string, string>  A prospecção, a empresa, o Líder, a faixa e o ticket na moeda base, e o link.
     */
    private function marcas(int $id, AvisoDoTicket $aviso): array
    {
        $app         = Factory::getApplication();
        $prospeccoes = $app->bootComponent(self::OPCAO);
        $prospeccao  = $prospeccoes instanceof ProspeccoesService ? $prospeccoes->prospeccao($id) : null;
        $empresas    = $app->bootComponent('com_prometheus_empresas');
        $colabs      = $app->bootComponent('com_prometheus_colaboradores');
        $base        = Fontes::moedaBase();
        $valor       = $this->solucao->doId($id)?->valor();

        return [
            'prospeccao' => (string) ($prospeccao['identificacao'] ?? ''),
            'empresa'    => (string) ($empresas instanceof EmpresasService && $prospeccao !== null
                ? ($empresas->empresa($prospeccao['empresaId'])['razaoSocial'] ?? '') : ''),
            'lider'      => (string) ($colabs instanceof ColaboradoresService && $prospeccao !== null
                ? ($colabs->colaborador($prospeccao['liderId'])['nome'] ?? '') : ''),
            'minima'     => $base === null ? '' : DinheiroNaTela::formatar($valor?->minima, $base),
            'maxima'     => $base === null ? '' : DinheiroNaTela::formatar($aviso->maxima, $base),
            'ticket'     => $base === null ? '' : DinheiroNaTela::formatar($aviso->ticket, $base),
            'link'       => Uri::root() . 'administrator/index.php?option=' . self::OPCAO . '&view=ficha&id=' . $id,
        ];
    }

    private function registrar(int $id, string $mensagem): void
    {
        Log::addLogger(['text_file' => 'prometheus.php'], Log::ALL, ['prometheus']);
        Log::add(self::OPCAO . ': aviso do ticket da prospecção ' . $id . ': ' . $mensagem, Log::ERROR, 'prometheus');
    }
}
