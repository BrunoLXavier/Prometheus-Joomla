<?php

namespace Prometheus\Component\Empresas\Administrator\Controller;

use Joomla\CMS\Access\Exception\NotAllowed;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Router\Route;
use Prometheus\Component\Empresas\Administrator\Aplicacao\PedidoDeSigla;
use Prometheus\Component\Empresas\Administrator\Dominio\Cnpj;
use Prometheus\Component\Empresas\Administrator\Dominio\EmpresaRecusada;
use Prometheus\Component\Empresas\Administrator\Extension\EmpresasComponent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Ficha da empresa (RF-ORG-001, 002, 005 a 007). A empresa nova tem o CNPJ conferido e normalizado antes de gravar,
 * e grava com a sigla da raiz numa transação só; "Nova unidade desta matriz" (add&matriz=) só de matriz ativa. Os
 * pedidos JSON da ficha: o aviso do CNPJ, a busca da empresa (campo de relação dos outros componentes) e a da CNAE,
 * com o segmento.
 */
class EmpresaController extends FichaDoCadastro
{
    use PedidosDaFicha;

    protected const string LISTA = 'empresas';

    /**
     * Para onde a aba de outra extensão (onPrometheusAbasDaFicha) pode sair: a ficha nova ou existente de um registro
     * de um componente do Prometheus, com no máximo um número na URL (o id ou o registro que a ficha nova recebe).
     */
    private const DESTINO_DE_SAIDA = '#^index\.php\?option=com_prometheus_[a-z]+&task=[a-z]+\.(?:add|edit)'
        . '(?:&[a-z_]+=\d+)?$#';

    /** Os campos da matriz que a unidade nova recebe (RF-ORG-002); faltam as 6 posições finais do CNPJ e a UF. */
    private const DA_MATRIZ = ['razao_social', 'tipo', 'porte', 'fonte_porte', 'cnae'];

    /**
     * @return  bool
     */
    public function add()
    {
        $matrizId = (int) $this->input->getInt('matriz');

        try {
            $conferir = $this->componente()->casos()->conferirMatrizDaUnidade();
            $matriz   = $matrizId > 0 ? $conferir->executar($matrizId) : null;
        } catch (EmpresaRecusada $e) {
            $this->setMessage($this->mensagem($e), 'error');
            $this->setRedirect(Route::_('index.php?option=' . $this->option . '&view=' . $this->view_list, false));

            return false;
        }

        if (!parent::add()) {
            return false;
        }

        if ($matriz !== null) {
            $tabela = $this->getModel()->getTable();
            $tabela->load($matrizId);
            // Com o CNPJ que se digitava ("Copiar os dados da matriz"), se for da mesma raiz; senão, só a raiz.
            $cnpj  = Cnpj::talvez($this->input->getString('cnpj', ''));
            $dados = ['cnpj' => $cnpj !== null && $cnpj->raiz() === $matriz['raiz']
                ? $cnpj->comMascara()
                : Cnpj::mascararRaiz($matriz['raiz']) . '/'];

            foreach (self::DA_MATRIZ as $campo) {
                $dados[$campo] = $tabela->$campo;
            }

            $this->app->setUserState($this->option . '.edit.' . $this->context . '.data', $dados);
        }

        return true;
    }

    /**
     * @param   string|null  $key     Chave primária.
     * @param   string|null  $urlVar  Nome do id na URL.
     *
     * @return  bool
     */
    public function save($key = null, $urlVar = null)
    {
        $this->checkToken();

        $id    = (int) $this->input->getInt('id');
        $dados = (array) $this->input->post->get('jform', [], 'array');

        if (!$this->podeGravar($id, $dados)) {
            return false;
        }

        if ($id > 0) {
            return parent::save($key, $urlVar);
        }

        try {
            $cnpj = $this->componente()->casos()->conferirCnpjNovo()->executar((string) ($dados['cnpj'] ?? ''));
        } catch (EmpresaRecusada $e) {
            return $this->recusar($this->mensagem($e), $dados, 0);
        }

        $this->input->post->set('jform', ['cnpj' => $cnpj->numero, 'raiz' => $cnpj->raiz(), 'ordem' => $cnpj->ordem()]
            + $dados);
        $gravou = false;

        try {
            $this->componente()->casos()->transacao()->executar(
                function () use (&$gravou, $key, $urlVar): void {
                    $gravou = parent::save($key, $urlVar);
                }
            );
        } catch (EmpresaRecusada $e) {
            return $this->recusar($this->mensagem($e), $dados, 0);
        }

        return $gravou;
    }

    /**
     * A sigla da raiz nasce com a primeira empresa dela, na transação da gravação (RF-ORG-006).
     *
     * @param   BaseDatabaseModel     $model      Modelo da ficha.
     * @param   array<string, mixed>  $validData  Dados validados.
     *
     * @return  void
     */
    protected function postSaveHook(BaseDatabaseModel $model, $validData = [])
    {
        parent::postSaveHook($model, $validData);

        if ((int) ($validData['id'] ?? 0) > 0) {
            return;
        }

        $this->componente()->casos()->gerarSiglaDaRaiz((int) $this->app->getIdentity()->id)->executar(new PedidoDeSigla(
            (string) $validData['raiz'],
            (string) $validData['razao_social'],
            (int) $model->getState($model->getName() . '.id'),
            (int) $this->app->getIdentity()->id
        ));
    }

    /**
     * "Nova unidade desta matriz": devolve a ficha da matriz e abre a empresa nova com os dados dela.
     */
    public function novaUnidade(): bool
    {
        return $this->sairPara('index.php?option=' . $this->option . '&task=empresa.add&matriz=');
    }

    /**
     * "Novo contrato anterior": devolve a ficha e abre o contrato novo desta empresa.
     */
    public function novoContrato(): bool
    {
        return $this->sairPara('index.php?option=' . $this->option . '&task=contrato.add&empresa_id=');
    }

    private function mensagem(EmpresaRecusada $e): string
    {
        if ($e->codigo === EmpresaRecusada::CNPJ_REPETIDO) {
            $link = '<a href="' . $this->escapar($this->linkDaFicha($e->empresaId)) . '">'
                . Text::_('COM_PROMETHEUS_EMPRESAS_ABRIR_EMPRESA') . '</a>';

            return Text::sprintf('COM_PROMETHEUS_EMPRESAS_ERRO_CNPJ_REPETIDO', $link);
        }

        return Text::_(match ($e->codigo) {
            EmpresaRecusada::CNPJ_INVALIDO  => 'COM_PROMETHEUS_EMPRESAS_ERRO_CNPJ_INVALIDO',
            EmpresaRecusada::MATRIZ_INATIVA => 'COM_PROMETHEUS_EMPRESAS_ERRO_MATRIZ_INATIVA',
            EmpresaRecusada::NAO_E_MATRIZ   => 'COM_PROMETHEUS_EMPRESAS_ERRO_NAO_E_MATRIZ',
            default                         => 'COM_PROMETHEUS_EMPRESAS_ERRO_SEM_SIGLA',
        });
    }

    /**
     * Unidade da aba Unidades: devolve esta ficha e abre a outra (link com o token na URL).
     */
    public function abrirUnidade(): bool
    {
        return $this->sairPara('index.php?option=' . $this->option . '&task=empresa.edit&id=', 'get', 'alvo');
    }

    /**
     * Contrato da aba Contratos anteriores: devolve esta ficha e abre o contrato (link com o token na URL).
     */
    public function abrirContrato(): bool
    {
        return $this->sairPara('index.php?option=' . $this->option . '&task=contrato.edit&id=', 'get', 'alvo');
    }

    /**
     * Link de uma aba de outra extensão (a dos Contatos): devolve esta ficha e abre a ficha do outro componente
     * (link com o token na URL). Só destino interno do Prometheus, conferido pelo formato.
     */
    public function sair(): bool
    {
        $this->checkToken('get');

        $destino = $this->input->getString('destino', '');

        if (!preg_match(self::DESTINO_DE_SAIDA, $destino)) {
            throw new NotAllowed(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        return $this->sairPara($destino, 'get', '');
    }

    /**
     * Devolve a ficha aberta (check-in) antes de ir a outra tela, para ela não ficar bloqueada até expirar.
     *
     * @param   string  $destino  URL que termina no id de quem se abre (ou completa, sem $alvo).
     * @param   string  $metodo   Onde vem o token: post (botão da barra) ou get (link).
     * @param   string  $alvo     Variável da requisição com o id de quem se abre; vazia, o destino já vem completo.
     */
    private function sairPara(string $destino, string $metodo = 'post', string $alvo = 'id'): bool
    {
        $this->checkToken($metodo);

        $id = (int) $this->input->getInt('id');
        $this->attemptCheckin($this->getModel(), $id, 'id');
        $this->releaseEditId($this->option . '.edit.' . $this->context, $id);
        $this->setRedirect(Route::_($destino . ($alvo === '' ? '' : (int) $this->input->getInt($alvo)), false));

        return true;
    }

    /**
     * A empresa que já existe (CNPJ repetido, aviso do CNPJ) se consulta só para leitura, sem check-out.
     */
    private function linkDaFicha(int $id): string
    {
        return Route::_('index.php?option=' . $this->option . '&view=leitura&ficha=empresa&id=' . $id, false);
    }

    private function escapar(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
    }

    private function componente(): EmpresasComponent
    {
        /** @var EmpresasComponent */
        return $this->app->bootComponent($this->option);
    }
}
