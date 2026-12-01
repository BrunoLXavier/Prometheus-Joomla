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

- O mínimo do Joomla acompanha a minor em uso (ADR 0004); o mínimo do PHP, o requisito técnico do Joomla 6.
- A semente roda em `postflight` e é idempotente: instalar de novo ou atualizar não duplica nem sobrescreve o que o Administrador mudou.
- Mensagem ao usuário em chave de idioma do `.sys.ini`.

## Atualização

- Servidor de atualização (`<updateservers>`) só depois que o plano definir onde o pacote fica publicado; o repositório é privado e o arquivo de atualização não pode expor credencial.
- No XML do servidor de atualização, `<targetplatform name="joomla" version="6\.[2-9]" />` acompanha as minors testadas, e cada versão leva o `<sha512>` do zip.
- A cada versão nova do pacote: arquivo novo em `sql/updates/mysql/`, versão nova em todos os manifestos e nota da versão com os artigos da wiki a rever (PEN-199).

## Montagem

O comando que monta os zips e o pacote sai do plano e entra na seção 8 do `AGENTS.md`. Até lá: cada zip contém só o que o manifesto lista (sem `tests/`, `node_modules/`, `.git/`, `_scratch/`, arquivos de ambiente ou `docs/`).
