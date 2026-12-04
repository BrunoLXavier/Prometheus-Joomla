# Pacote `pkg_prometheus`

O sistema é instalado e atualizado como um pacote que reúne componentes, módulos, plugins, templates e idiomas (`AGENTS.md`, seção 6). A divisão em extensões e o servidor de atualização saem do plano da migração. Fonte: `building-extensions/install-update/installation/package.md` e `manifest.md` do manual 6.2.

## Estrutura

```
pkg_prometheus/
├── pkg_prometheus.xml
├── script.php                    script do pacote (verificações e semente)
├── language/{pt-BR,en-US,es-ES}/pkg_prometheus.sys.ini
└── packages/
    ├── com_<nome>.zip
    ├── mod_<nome>.zip
    ├── plg_<grupo>_<elemento>.zip
    └── tpl_<nome>.zip
```

```xml
<?xml version="1.0" encoding="UTF-8"?>
<extension type="package" method="upgrade">
    <name>PKG_PROMETHEUS</name>
    <packagename>prometheus</packagename>
    <author>ISI SVP</author>
    <version>0.1.0</version>
    <description>PKG_PROMETHEUS_XML_DESCRIPTION</description>
    <scriptfile>script.php</scriptfile>
    <blockChildUninstall>true</blockChildUninstall>
    <languages folder="language">
        <language tag="pt-BR">pt-BR/pkg_prometheus.sys.ini</language>
        <language tag="en-US">en-US/pkg_prometheus.sys.ini</language>
        <language tag="es-ES">es-ES/pkg_prometheus.sys.ini</language>
    </languages>
    <files folder="packages">
        <file type="component" id="com_exemplo">com_exemplo.zip</file>
        <file type="plugin" id="prometheusauditoria" group="content">plg_content_prometheusauditoria.zip</file>
        <file type="module" id="mod_prometheus_alertas" client="administrator">mod_prometheus_alertas.zip</file>
        <file type="template" id="prometheus_portal" client="site">tpl_prometheus_portal.zip</file>
    </files>
</extension>
```

- O arquivo se chama `pkg_<packagename>.xml`; com outro nome, a desinstalação falha.
- O `id` de cada `<file>` é o valor da coluna `element` da extensão em `#__extensions` (componente `com_x`, módulo `mod_x`, plugin o nome do elemento, template o nome). Plugin exige `group`; módulo e template, `client`.
- `blockChildUninstall` impede desinstalar uma peça sozinha.
- A ordem em `<files>` é a ordem de instalação: componentes antes dos plugins e módulos que dependem deles.

## Manifesto de cada extensão

- `<extension type="..." method="upgrade">`: `method="upgrade"` em todo manifesto, para a atualização não exigir desinstalar.
- `<version>` em versionamento semântico; a regra de versão das peças e do pacote sai do plano.
- `<namespace path="src">` em toda extensão com classes ([SKILL.md](SKILL.md)).
- Componente: `<administration>` com `<menu>` e `<submenu>` (rótulos em chave de idioma), `<files folder="administrator">`, `<files folder="site">` se houver site, `<media destination="com_x" folder="media">`, `<install><sql>` e `<update><schemas>` ([banco.md](banco.md)).
- Sem `<uninstall><sql>` que apague tabela de negócio: desinstalar o pacote não pode virar exclusão em massa (`AGENTS.md`, seção 3). Se o plano quiser uma desinstalação que limpa dados, ela é ação irreversível e passa pelo Bruno.

## Script de instalação

```php
<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Language\Text;

return new class () implements InstallerScriptInterface {
    private string $minimoPhp = '8.3.0';
    private string $minimoJoomla = '6.2.0';

    public function preflight(string $type, InstallerAdapter $adapter): bool
    {
        if (version_compare(PHP_VERSION, $this->minimoPhp, '<') || version_compare(JVERSION, $this->minimoJoomla, '<')) {
            $adapter->getParent()->abort(Text::sprintf('PKG_PROMETHEUS_REQUISITO_MINIMO', $this->minimoPhp, $this->minimoJoomla));

            return false;
        }

        return true;
    }

    public function install(InstallerAdapter $adapter): bool { return true; }
    public function update(InstallerAdapter $adapter): bool { return true; }
    public function uninstall(InstallerAdapter $adapter): bool { return true; }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        // semente idempotente: grupos, permissões, domínios, parâmetros, dicionário
        return true;
    }
};
```

- O mínimo do Joomla acompanha a minor em uso (ADR 0004); o mínimo do PHP, o requisito técnico do Joomla 6. Recusar no `preflight` é seguro: nada foi instalado ainda.
- A semente roda em `postflight` e é idempotente: instalar de novo ou atualizar não duplica nem sobrescreve o que o Administrador mudou.
- Mensagem ao usuário em chave de idioma do `.sys.ini`. Durante a instalação, o idioma do pacote só está no zip: carregue-o de `$adapter->getParent()->getPath('source')` antes de traduzir. O instalador só copia os `.ini` dos idiomas instalados no site; sem nenhum dos três, aparecem chaves cruas.

### O `postflight` nunca aborta (ADR 0012)

Se o script de uma extensão aborta no `postflight` (exceção ou `abort()`), o núcleo apaga os arquivos mas deixa a linha em `#__extensions`, os itens de menu e o ativo: a extensão fica impossível de desinstalar. Por isso:

- Cada passo da semente confere o próprio `store()`/`save()`; se falha, desfaz o que criou, avisa com `enqueueMessage(..., 'warning')` ou `'error'` em chave de idioma e devolve `true`. A instalação seguinte (atualização) tenta de novo.
- Nada da semente roda no `install()`: o ativo do componente só existe depois do `finaliseInstall`, e o que se criasse antes ficaria sob a raiz da ACL.

### O que o script do pacote faz depois de instalar (ADR 0012)

O `script.php` do pacote guarda os dados (grupos, ACL da Base, perfis nas Opções, plugins protegidos, o que saiu do pacote) e chama `PassosDaInstalacao` da biblioteca (`Prometheus\Biblioteca\Joomla\Instalacao`). Os passos ficam na biblioteca, não em `pkg_prometheus/src/`: o Joomla só copia o `script.php` do pacote para `administrator/manifests/packages/prometheus/`, e a desinstalação roda dali. O `preflight` não usa a biblioteca (na instalação nova ela ainda não existe).

- **Namespace na mesma requisição.** O mapa de namespaces do Joomla é lido no início da requisição: biblioteca e componente instalados agora não carregam sozinhos no `postflight`. O script registra `Prometheus\Biblioteca\` no carregador do Composer do Joomla (`JPATH_LIBRARIES . '/vendor/autoload.php'`, `setPsr4()`), e `SementesDosComponentes` registra o `<namespace>\Administrator\` de cada componente (lido do `manifest_cache`) antes do `bootComponent()`.
- **O que saiu do pacote.** Atualizar um pacote não desinstala a extensão que saiu do manifesto: ela fica presa ao pacote (com `blockChildUninstall`, não sai sozinha) e a desinstalação do pacote, que segue o manifesto novo, também não a leva. `ExtensoesQueSairam::desinstalar()` a tira (com `setPackageUninstall(true)`), só se o `package_id` for o do pacote; e `apagarArquivos()` tira só os arquivos listados que saíram de uma extensão (o instalador também não os apaga).
- **Padrões das Opções.** O instalador não grava os padrões do `config.xml` (`params` fica `{}`; o fluxo de trabalho nasce desligado). Em componente com `params` ainda vazio (nunca gravado), `OpcoesDoComponente::gravarPadroes()` grava os campos com `default` (`PadroesDoConfig`), fora o tipo `rules`, pela tabela `Extension` do núcleo (nunca por SQL direto); `config.xml` ausente ou ilegível vira aviso e a instalação seguinte tenta de novo. Por isso todo campo das Opções leva `default` (mesmo `default=""`): sem nenhum, as Opções ficam `{}` e parecem nunca gravadas. Campos dentro de `<fields name>` aninhados ainda não são tratados.
- **Plugins ligados e protegidos.** Plugin nasce desligado; o script liga os novos. Marca `protected = 1` em `plg_workflow_prometheus` e `plg_system_prometheusficha`: conferido na 1.4, o Gerenciador de Extensões recusa desligá-los ("Edit state is not permitted"), e a desinstalação do pacote continua possível (ela confere a coluna `locked`, que não se marca). A tela de Plugins não confere a marca: o aviso de saúde da 1.11 cobre esse caminho.
- **Uma vez só.** Grupos, ACL, menu e as Opções de componentes do núcleo (`PassosDaInstalacao::OPCOES_DO_NUCLEO`: o mínimo de 12 caracteres da senha nas Opções de Usuários, que só sobe o campo, nunca o baixa) ficam anotados nos parâmetros do próprio pacote (`RegistroDaInstalacao`, `{"grupos": {código: id}, "acl": [...], "menu": bool, "opcoes": [componente]}`), que a atualização preserva: a versão seguinte não refaz o que o Administrador mudou nem recria o que ele apagou, e o passo que falhou (e por isso não foi anotado) é tentado de novo. Grupo que falha (pai ausente ou gravação) não perde os outros: vira aviso com o código e fica para a próxima. `*` na ACL com `access.xml` ilegível ou sem ações é falha, não ACL vazia anotada como feita. A desinstalação, ao tirar o módulo do menu, anota `menu: false`: se ela abortar depois, a próxima instalação o recria. Reinstalar depois de desinstalar começa do zero: os grupos que ficaram são adotados pelo título sob o mesmo pai, sem duplicar.
- **Grupos dos perfis** (especificação da entrega 1, "Escolhas"): "Prometheus: interno" filho de Registered, com os 11 perfis internos abaixo dele e `core.login.admin` na raiz da ACL; "Administrador do sistema" filho de Administrator; "Empresa / Parceiro convidado" filho de Registered, sem acesso à administração. O título é dado, gravado uma vez no idioma de quem instala; sem o `.sys.ini` do pacote nesse idioma (a CLI fala en-GB), em pt-BR. O código acha os perfis pelas Opções do `com_prometheus_configuracao` (`grupo_administrador`, `grupo_coordenacao`, `grupo_empresa`), que o script preenche só nos campos vazios, só com grupo que existe e só depois de gravados os padrões.
- **ACL da Base** por código de grupo (`AclDosPerfis`); `*` são todas as ações do `access.xml` do componente. O ativo que ainda não existe (componente de uma tarefa futura) fica para a instalação que o trouxer. Os perfis nas Opções vêm antes da ACL: `prometheus.excluir_definitivo` vai só ao grupo do Administrador das Opções (`grupo_administrador`, que pode não ser o criado pelo pacote), senão o `plg_user_prometheusgrupos` recusa a gravação do ativo; sem grupo nas Opções, o ativo falha e fica para a próxima. O `OpcoesDoComponente` atualiza também o cache do `ComponentHelper`, que o plugin lê na mesma requisição.
- **Menu "Prometheus".** `MenuDaAdministracao::garantir()` cria, se não existe, um módulo `mod_menu` da administração (tabela `Module` do núcleo, `client_id` 1, posição `menu`, publicado, acesso Public, depois dos que já estão na posição, `menutype` `*` e `preset` `prometheus`) ligado a todas as páginas (`#__modules_menu` com `menuid` 0), mas só com o preset presente no `com_prometheus_configuracao` instalado e ligado: um módulo cujo preset sumiu cai no preset `default` e duplica o menu inteiro. A desinstalação o remove.
- **Sementes.** A classe Extension do componente implementa `SementeDoComponente` (`semear(): void`, idempotente pelo código estável); o script a chama em toda instalação e atualização, depois de registrar o namespace do componente; ela só cria o que falta e não recria o que o Administrador excluiu definitivamente: guarda os códigos já semeados numa tabela técnica do componente (`codigo`, `semeado`; `#__prometheus_termos_semeado`, `#__prometheus_configuracao_moeda_semeada`), lida e marcada pelo `CodigosSemeadosJoomla` da biblioteca, e só cria código nunca semeado. Tabela nova num componente já em 1.0.0 entra no `install.mysql.utf8.sql` enquanto o 1.0.0 não foi publicado; a instalação que já tem o 1.0.0 do `main` não a recebe na atualização (o núcleo só roda `sql/updates` de versão maior que a registrada).
- Cada tarefa acrescenta a sua extensão ao `pkg_prometheus.xml`; o componente leva `sql/updates/mysql/<versão>.sql` da versão do manifesto (`ferramentas/verificar-atualizacoes-sql.sh`, no build e no CI).

### O preset do menu

O `com_menus` registra sozinho todo `administrator/components/<com_x>/presets/<nome>.xml` de componente ligado, com o título `<COM_X>_MENUS_PRESET_<NOME>`; o template da administração também pode trazer presets em `html/com_menus/presets/`. O do Prometheus tem um item do tipo `heading` por grupo (Base, Cadastros, Processo, Gestão, Portal, Apoio) e as telas de cada componente abaixo, com rótulos em chave de idioma nos três `.sys.ini`.

- Grupo é `heading`, não separador com título: quando o grupo fica vazio, o núcleo apaga o segundo de dois separadores seguidos e deixa o rótulo errado.
- O menu esconde item de componente sem `core.manage` de quem vê (ou `core.create`, no item de criação), item do `com_workflow` sem o fluxo ligado e sem `core.manage.workflow` do dono, e grupo vazio. Os atributos `access` e `permission` do preset não valem no menu lateral.
- Link para `com_config` só aparece ao superusuário: as Opções de cada componente ficam no botão da barra de ferramentas do componente, não no menu.
- Item que exige permissão própria (não só `core.manage`) se esconde por `onPreprocessMenuItems` num plugin de sistema que já existe, se a especificação pedir. O menu só esconde: a tela confere a ACL.

### Desinstalação não é caminho de produção

Desinstalar apaga os ativos da ACL do componente e dos filhos (fluxo, estágios, transições), mas deixa as linhas de `#__workflows`, estágios, transições e associações, além das tabelas. Reinstalar cria fluxo novo e os registros antigos ficam sem associação. Em produção e na homologação, só atualização (`method="upgrade"`); a desinstalação serve à prova e a instalações descartáveis.

## Atualização

- Servidor de atualização (`<updateservers>`) só depois que o plano definir onde o pacote fica publicado; o repositório é privado e o arquivo de atualização não pode expor credencial.
- No XML do servidor de atualização, `<targetplatform name="joomla" version="6\.[2-9]" />` acompanha as minors testadas, e cada versão leva o `<sha512>` do zip.
- A cada versão nova do pacote: arquivo novo em `sql/updates/mysql/`, versão nova em todos os manifestos e nota da versão com os artigos da wiki a rever (PEN-199).

## Montagem

`ferramentas/montar-pacote.sh <versão>` monta os zips e o pacote em `build/`, de forma determinística, e falha se faltar manifesto, se uma pasta de `extensoes/` ficar fora do pacote (fora as da lista `FORA_DO_PACOTE`, hoje a prova de conceito, que fica como molde), se a versão não for a do manifesto ou se faltar o script SQL da versão de um componente. Cada zip contém só o que o manifesto lista (sem `tests/`, `node_modules/`, `.git/`, `_scratch/`, arquivos de ambiente ou `docs/`). Instalação e comparação do núcleo: `docs/operacao/instalacao-do-pacote.md`.
