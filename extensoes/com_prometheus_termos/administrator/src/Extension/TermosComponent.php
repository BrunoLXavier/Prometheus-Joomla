<?php

namespace Prometheus\Component\Termos\Administrator\Extension;

use Joomla\CMS\Extension\BootableExtensionInterface;
use Joomla\CMS\Extension\MVCComponent;
use Prometheus\Biblioteca\Evento\Contexto;
use Prometheus\Biblioteca\Evento\OuveLeituraDoRegistro;
use Prometheus\Biblioteca\Evento\RespondeLeituraDoRegistro;
use Prometheus\Biblioteca\ExclusaoDefinitiva\ExcluirDefinitivamente;
use Prometheus\Biblioteca\Inativacao\Inativar;
use Prometheus\Biblioteca\Inativacao\Reativar;
use Prometheus\Biblioteca\Joomla\Instalacao\SementeDoComponente;
use Prometheus\Biblioteca\Joomla\Mvc\CasosDeUsoComuns;
use Prometheus\Biblioteca\Joomla\Mvc\RegistrosComBloqueio;
use Prometheus\Component\Termos\Administrator\Aplicacao\ConferirTermo;
use Prometheus\Component\Termos\Administrator\Aplicacao\GravarSinonimos;
use Prometheus\Component\Termos\Administrator\Aplicacao\ImportarDicionario;
use Prometheus\Component\Termos\Administrator\Aplicacao\SemearDicionario;
use Prometheus\Component\Termos\Administrator\Aplicacao\TermosAfetados;
use Prometheus\Component\Termos\Administrator\Dominio\ArquivoDoDicionario;
use Prometheus\Component\Termos\Administrator\Dominio\ArquivoRecusado;
use Prometheus\Component\Termos\Administrator\Dominio\TermoDoDicionario;
use Prometheus\Component\Termos\Administrator\Infraestrutura\ArquivoEnviado;
use Prometheus\Component\Termos\Administrator\Infraestrutura\DicionarioJoomla;
use Prometheus\Component\Termos\Administrator\Infraestrutura\Exportacao;
use Prometheus\Component\Termos\Administrator\Infraestrutura\PendenciasDeTraducao;
use Psr\Container\ContainerInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Componente dos Termos: o dicionário dos termos do domínio (RF-I18N-006), as traduções pendentes (RF-I18N-004) e a
 * importação e a exportação do dicionário (RF-I18N-005). Os textos de interface ficam nos .ini de cada extensão e nas
 * sobreposições nativas do Joomla; aqui eles só são conferidos e exportados.
 */
class TermosComponent extends MVCComponent implements
    BootableExtensionInterface,
    SementeDoComponente,
    CasosDeUsoComuns,
    RegistrosComBloqueio,
    OuveLeituraDoRegistro
{
    use RespondeLeituraDoRegistro;

    protected const FICHAS_COM_HISTORICO = ['termo' => ''];

    /**
     * O Joomla deduziria com_termos do namespace; controladores e modelos a repassam na constante OPCAO.
     */
    public const OPCAO = 'com_prometheus_termos';

    public const CONTEXTO_TERMO = Contexto::TERMOS_TERMO;

    public const TABELAS = [Contexto::TERMOS_TERMO => DicionarioJoomla::TERMOS];

    /**
     * O dicionario.json versionado, que o build copia para o pacote (ferramentas/montar-pacote.sh).
     */
    public const SEMENTE = '/components/com_prometheus_termos/semente/dicionario.json';

    /**
     * Contêiner filho onde o provider.php registrou o repositório e os casos de uso.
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

    public function semear(): void
    {
        $semente = new SementeDoDicionario($this->container->get(SemearDicionario::class));
        $semente->semear(JPATH_ADMINISTRATOR . self::SEMENTE);
    }

    public function conferirTermo(): ConferirTermo
    {
        return $this->container->get(ConferirTermo::class);
    }

    public function gravarSinonimos(): GravarSinonimos
    {
        return $this->container->get(GravarSinonimos::class);
    }

    public function termosAfetados(): TermosAfetados
    {
        return $this->container->get(TermosAfetados::class);
    }

    public function importarDicionario(): ImportarDicionario
    {
        return $this->container->get(ImportarDicionario::class);
    }

    /**
     * @param   array<string, mixed>  $envio  A entrada do arquivo em $_FILES.
     *
     * @return  list<TermoDoDicionario>
     *
     * @throws  ArquivoRecusado
     */
    public function lerArquivoEnviado(array $envio): array
    {
        return ArquivoDoDicionario::ler(ArquivoEnviado::ler($envio));
    }

    /**
     * @return  string|null  Caminho do zip temporário (quem chama o apaga depois de entregar); null se não há o que
     *                       exportar.
     */
    public function exportar(bool $comDicionario, bool $comSobreposicoes): ?string
    {
        $arquivos = $this->container->get(Exportacao::class)->arquivos($comDicionario, $comSobreposicoes);

        return $arquivos === [] ? null : Exportacao::zip($arquivos);
    }

    /**
     * @return  list<Pendencia>
     */
    public function pendencias(): array
    {
        return $this->container->get(PendenciasDeTraducao::class)->todas();
    }

    public function inativar(string $contexto): Inativar
    {
        return $this->casoComum(Inativar::class, $contexto);
    }

    public function reativar(string $contexto): Reativar
    {
        return $this->casoComum(Reativar::class, $contexto);
    }

    public function excluirDefinitivamente(string $contexto): ExcluirDefinitivamente
    {
        return $this->casoComum(ExcluirDefinitivamente::class, $contexto);
    }

    /**
     * @template  T of object
     *
     * @param   class-string<T>  $classe    Caso de uso.
     * @param   string           $contexto  Contexto pedido.
     *
     * @return  T
     */
    private function casoComum(string $classe, string $contexto): object
    {
        if ($contexto !== self::CONTEXTO_TERMO) {
            throw new \InvalidArgumentException('contexto: ' . $contexto);
        }

        return $this->container->get($classe);
    }
}
