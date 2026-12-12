# Instalação do pacote na AL_XAVIER

Como montar o pacote `pkg_prometheus`, instalá-lo no Joomla da AL_XAVIER, comparar o núcleo do Joomla com o pacote oficial e, ao fim da prova de conceito, desinstalá-lo. É a homologação de cada entrega (`AGENTS.md`, seção 10; ADR 0006 e ADR 0008), feita pelo agente por Remote Control ou pelo Bruno.

Os comandos são do PowerShell 5.1, rodados na pasta do repositório (`C:\Projetos\Prometheus-Joomla`), onde o `compose.yaml` nomeia o projeto `prometheus-joomla`. A instalação do Joomla está em [instalacao-al-xavier.md](instalacao-al-xavier.md).

Regras:

- Só o projeto `prometheus-joomla`. Nada no `prometheus-v2` (a homologação congelada), nada de `docker system prune`, `docker volume prune` nem `docker compose down -v`.
- A restauração da cópia substitui banco e arquivos: só com o ok escrito do Bruno na conversa.
- Nenhuma senha nos comandos: a do banco é lida dentro do contêiner.
- Ferramentas no Windows: só o Docker Desktop e o Git. Montagem e comparação rodam num contêiner descartável da mesma imagem do Joomla (`--rm`), que já tem bash, PHP com zip, curl e tar.
- Esses `docker run --rm` não pertencem a nenhum projeto do Compose: não tocam no `prometheus-v2`, montam só a pasta do repositório e, na comparação, o volume `prometheus-joomla_site` só para leitura (`:ro`).
- Comando do Joomla sempre como `-u www-data`, o usuário do Apache, para nenhum arquivo ou cache ficar com dono `root`.
- Depois de cada comando crítico, a linha `Conferir` para tudo se ele falhou. Defina-a uma vez na sessão do PowerShell:

  ```powershell
  function Conferir($passo) { if ($LASTEXITCODE -ne 0) { throw "Falhou: $passo (saída $LASTEXITCODE). Pare aqui e não siga para o próximo passo." } }
  ```

## 1. Preparar

```powershell
git pull
docker compose ps
git ls-files --eol ferramentas docs/termos/dicionario.json
```

- Os três serviços em `running` e o `bd` em `healthy`.
- Todas as linhas do `git ls-files --eol` com `w/lf`. O `.gitattributes` pede fim de linha LF, mas a cópia de trabalho feita antes dele pode ter ficado com CRLF, e o bash recusa script com CRLF (`$'\r': command not found`). Se aparecer `w/crlf`, sem mudança local por salvar (`git status` limpo), refaça os arquivos a partir do Git:

  ```powershell
  Remove-Item ferramentas\*.sh, ferramentas\*.awk
  git checkout -- ferramentas
  ```

- O `docs/termos/dicionario.json` entra no pacote (semente do `com_prometheus_termos`): com CRLF, o pacote sai diferente do montado no CI. Se aparecer `w/crlf`, `Remove-Item docs\termos\dicionario.json` e `git checkout -- docs/termos/dicionario.json`.

## 2. Montar o pacote

```powershell
$versao = "0.0.1"
docker run --rm --entrypoint bash -v "${PWD}:/repo" -w /repo joomla:6.2-php8.4-apache ferramentas/montar-pacote.sh $versao
Conferir "montagem do pacote"
Get-FileHash "build\pkg_prometheus-$versao.zip"
```

- Sai `build\pkg_prometheus-<versao>.zip`, com um zip por extensão dentro de `packages/`. A versão tem de ser a do `<version>` do `extensoes/pkg_prometheus/pkg_prometheus.xml`.
- O script sai com 1 se a versão não for a do manifesto, se faltar manifesto, se o pacote listar extensão que não existe ou se uma pasta de `extensoes/` ficar fora do pacote. Corrija antes de seguir.
- O zip é determinístico: o mesmo código dá a mesma soma de verificação (hash) SHA-256 (Secure Hash Algorithm de 256 bits) na AL_XAVIER, no CI (integração contínua) e na nuvem. Anote a soma no relatório da entrega.
- Em Linux, no WSL ou no Git Bash com PHP instalado, `ferramentas/montar-pacote.sh 0.0.1` faz o mesmo sem contêiner.

## 3. Fazer cópia antes

Mesmos comandos de [instalacao-al-xavier.md](instalacao-al-xavier.md#fazer-cópia). A cópia contém os dados do sistema e fica fora do repositório:

```powershell
$destino = "C:\Projetos\Prometheus-Joomla-copias\$(Get-Date -Format yyyy-MM-dd_HHmm)"
New-Item -ItemType Directory -Force $destino | Out-Null
docker compose exec -T bd sh -c 'MYSQL_PWD=$MARIADB_ROOT_PASSWORD mariadb-dump -uroot --single-transaction --routines --triggers --add-drop-database --databases $MARIADB_DATABASE > /tmp/bd.sql && tail -n 1 /tmp/bd.sql | grep -q Dump.completed'
Conferir "cópia do banco (o dump não terminou com -- Dump completed)"
docker compose cp bd:/tmp/bd.sql "$destino\bd.sql"
Conferir "cópia do bd.sql para o Windows"
docker compose exec -T bd rm /tmp/bd.sql
docker compose exec -T joomla sh -c 'tar czf /tmp/site.tgz -C /var/www/html . && tar -tzf /tmp/site.tgz > /dev/null'
Conferir "cópia dos arquivos (o site.tgz não se lê de volta)"
docker compose cp joomla:/tmp/site.tgz "$destino\site.tgz"
Conferir "cópia do site.tgz para o Windows"
docker compose exec -T joomla rm /tmp/site.tgz
Get-ChildItem $destino
```

- O dump só vale se a última linha for `-- Dump completed`, e o `site.tgz` só vale se o `tar` o lê de volta sem erro; os dois são conferidos dentro do contêiner, antes da cópia para o Windows.
- Confira que `bd.sql` e `site.tgz` existem e não estão vazios. Sem cópia completa, não instale.

## 4. Instalar

Pela interface de linha de comando (CLI) do Joomla, dentro do contêiner, como o usuário do Apache (`www-data`), para os arquivos ficarem com o dono certo. O `umask 022` impede arquivos graváveis por todos: no contêiner de teste da nuvem o `docker exec` rodou com `umask 0000`.

```powershell
docker compose cp "build\pkg_prometheus-$versao.zip" joomla:/tmp/pkg_prometheus.zip
Conferir "cópia do pacote para o contêiner"
docker compose exec -T -u www-data joomla sh -c 'umask 022 && php cli/joomla.php extension:install --path=/tmp/pkg_prometheus.zip'
Conferir "instalação do pacote"
docker compose exec -T joomla rm /tmp/pkg_prometheus.zip
docker compose exec -T -u www-data joomla php cli/joomla.php extension:list --type=package
```

- Esperado: `[OK] Extension installed successfully.` e a linha `PKG_PROMETHEUS` (ou `Prometheus`, com o idioma instalado) na lista. Anote o `Extension ID` dela.
- O script do pacote recusa PHP abaixo de 8.3 e Joomla abaixo de 6.2. Na primeira instalação, liga os plugins do pacote (o núcleo os cria desligados) e grava nos componentes os padrões das Opções (o núcleo os cria com `params` vazios, o que deixa o fluxo de trabalho desligado). Numa atualização, o que já existia fica como o Administrador deixou.
- Se o fuso do site não for `America/Sao_Paulo`, o script mostra um aviso amarelo e não muda nada: ajuste em Sistema > Configuração Global > Servidor > Fuso horário do site (`docs/operacao/instalacao-al-xavier.md`, passo 6 da primeira instalação).
- O script nunca aborta depois de instalar (`postflight`): se um passo da semente falha, ele desfaz o passo, mostra o aviso em amarelo ou vermelho e deixa o resto instalado; a instalação seguinte do mesmo pacote (atualização) tenta de novo. Abortar ali deixaria a extensão registrada e impossível de desinstalar (ADR 0012).
- Se a instalação der erro, ou a administração passar a dar erro 500, vá para a seção 7. Erro num plugin de sistema derruba também a CLI do Joomla: aí só a restauração da cópia resolve.

### Conferir a prova de conceito

Na administração (<http://localhost:8080/administrator/>):

1. Sistema › Gerenciar › Extensões, buscar `prometheus`: o pacote, os dois componentes e os dois plugins, todos ligados.
2. Componentes › Prova de conceito › Novo: gravar um item com título fictício. Ele nasce em Rascunho.
3. Abrir o item: abas Dados e Satélite; a aba Satélite diz que o requisito está pendente.
4. Escolher a transição Enviar para análise e salvar: recusada, com a mensagem do requisito que falta; a situação continua Rascunho.
5. Opções do satélite (botão na aba) › Requisito cumprido = Sim, salvar. Repetir o passo 4: a transição passa para Em análise.

## 5. Comparar o núcleo

O script baixa o pacote completo oficial da versão instalada (`Joomla_<versao>-Stable-Full_Package.tar.gz`, dos lançamentos do `joomla/joomla-cms` no GitHub), confere a soma SHA-256 e compara arquivo a arquivo com o volume `prometheus-joomla_site`, montado só para leitura:

```powershell
$joomla = ((docker compose exec -T -u www-data joomla php cli/joomla.php --version) -split ' ')[1]
docker run --rm --entrypoint bash -v prometheus-joomla_site:/instalado:ro -v "${PWD}:/repo:ro" joomla:6.2-php8.4-apache /repo/ferramentas/comparar-nucleo.sh $joomla /instalado
$LASTEXITCODE
```

- `0`: núcleo intocado. `1`: há diferenças, listadas como Alterados, Faltando e Sobrando em pastas do núcleo. `2`: não deu para comparar (sem rede, soma que não confere, arquivo que não se lê, pasta errada ou com menos de 5.000 arquivos).
- A soma esperada vem do campo `digest` do arquivo na interface de programação (API) de lançamentos do GitHub. Sem acesso à API (limite de 60 consultas por hora sem token, ou rede bloqueada), passe a soma por outra fonte oficial, por exemplo a página de downloads do Joomla: acrescente `-e SHA256_OFICIAL=<soma>` ao `docker run`.
- Ficam fora da comparação: `configuration.php`, `robots.txt` (a instalação o cria do `robots.txt.dist`), `.htaccess` (a imagem Docker o cria do `htaccess.txt`), `images/`, `tmp/`, `cache/`, `administrator/cache/`, `administrator/logs/` e `installation/` (apagada depois da instalação).
- As pastas das extensões que não são do núcleo (componentes, módulos, plugins, templates, bibliotecas, mídia e pacotes de idioma que o pacote oficial não tem) são ignoradas e listadas pelo nome, para conferência. Arquivo a mais dentro de uma pasta do núcleo conta como diferença.
- Saída 1 depois da instalação: o pacote ou outra coisa mexeu no núcleo. Pare, guarde a saída e fale com o Bruno; restaurar é a seção 7.

### Limites da comparação

- O que é extensão sai da convenção de pastas do Joomla, não do banco. Uma pasta nova em `libraries/`, `media/`, `plugins/<grupo>/`, `components/`, `modules/` ou `templates/` (também sob `administrator/` e `api/`) conta como extensão: não vira diferença e só aparece na lista de pastas ignoradas. Quem homologa confere que ali só há pastas do Prometheus e pacotes de idioma.
- Um `.ini` a mais em `language/<tag>/` (também sob `administrator/` e `api/`) conta como idioma de extensão e é ignorado; só o total aparece.
- Arquivos e pastas ignorados (lista acima) não são comparados, nem `configuration.php` nem `.htaccess`.

## 6. Desinstalar a prova ao fim

A prova de conceito sai da AL_XAVIER ao fim da entrega 0. A partir do pacote 1.0.0 (tarefa 1.4 da entrega 1), a atualização desinstala os dois componentes da prova de quem ainda os tem, sem esta seção; a tabela de itens da prova fica. Com o `Extension ID` do `PKG_PROMETHEUS` anotado na seção 4:

```powershell
docker compose exec -T -u www-data joomla php cli/joomla.php extension:remove -n <id-do-pacote>
Conferir "desinstalação do pacote"
docker compose exec -T -u www-data joomla php cli/joomla.php extension:list --type=package
```

- O pacote leva junto os dois componentes e os dois plugins. Um deles sozinho não se desinstala (`blockChildUninstall`).
- Fica no banco, de propósito, a tabela de itens da prova: desinstalar não apaga dado de negócio (`AGENTS.md`, seção 12). O fluxo de trabalho semeado (fluxo, estágios, transições e associações) é configuração da prova e sai com o `uninstall()` do `script.php` do `com_prometheus_poc`.
- Rode de novo a seção 5: saída 0 e nenhuma pasta de extensão do Prometheus na lista.
- Desinstalar não é caminho de produção nem da homologação das entregas (ADR 0012): apaga os ativos da ACL do componente e do fluxo e deixa tabelas e, nos componentes que não as removem no próprio script, as linhas de fluxo, estágios, transições e associações; reinstalar cria fluxo novo, e os registros antigos ficam sem associação. A partir da entrega 1, a homologação só instala por cima (atualização); esta seção vale para a prova e para instalações descartáveis.

## 7. Restaurar se falhar

Restaurar substitui o banco e os arquivos atuais pelos da cópia da seção 3: é irreversível e só com o ok escrito do Bruno na conversa. Mesmos comandos de [instalacao-al-xavier.md](instalacao-al-xavier.md#restaurar):

```powershell
$origem = "C:\Projetos\Prometheus-Joomla-copias\<data>"
docker compose cp "$origem\bd.sql" bd:/tmp/bd.sql
docker compose exec -T bd sh -c 'MYSQL_PWD=$MARIADB_ROOT_PASSWORD mariadb -uroot < /tmp/bd.sql && rm /tmp/bd.sql'
docker compose cp "$origem\site.tgz" joomla:/tmp/site.tgz
docker compose exec -T joomla sh -c 'find /var/www/html -mindepth 1 -delete && tar xzf /tmp/site.tgz -C /var/www/html && chown -R www-data:www-data /var/www/html && rm /tmp/site.tgz'
docker compose restart joomla
```

Depois, a seção 5 deve dar 0 e o site deve abrir como antes.
