# Instalação do Joomla na AL_XAVIER

Joomla 6.2 (PHP 8.4, Apache) com MariaDB 11.8 e Mailpit no Docker Desktop da AL_XAVIER, definido em `compose.yaml`. Vale a minor atual do Joomla 6 (ADR 0004); a 6.1 está sem suporte desde o lançamento do 6.2.0.

| Item | Valor |
| --- | --- |
| Pasta | `C:\Projetos\Prometheus-Joomla` |
| Projeto do Compose | `prometheus-joomla` |
| Serviços | `joomla` (imagem oficial `joomla:6.2-php8.4-apache`), `bd` (`mariadb:11.8`) e `email` (`axllent/mailpit:v1.32.0`) |
| Volumes | `prometheus-joomla_site` (arquivos do Joomla) e `prometheus-joomla_dados-bd` (banco) |
| Site | <http://localhost:8080/> |
| Administração | <http://localhost:8080/administrator/> |
| E-mails capturados (Mailpit) | <http://localhost:8026/> |

As portas escutam só em `127.0.0.1`; o banco e o SMTP do Mailpit (1025) não têm porta publicada. Todo e-mail do Joomla vai para o Mailpit e nada sai da máquina.

A homologação da versão congelada (`C:\Projetos\Prometheus-v2`, projeto `prometheus-v2`, portas 3000 e 8025) divide a máquina e não se mexe a partir daqui: os comandos abaixo rodam na pasta do repositório e só agem sobre o projeto `prometheus-joomla`. Nada de `docker system prune` nem de `docker volume prune`.

## Primeira instalação

1. Copie `.env.exemplo` para `.env` na pasta do repositório. O `.env` fica fora do Git (`.gitignore`).
2. O Bruno preenche no `.env` as senhas `BD_SENHA`, `BD_SENHA_ROOT` e `JOOMLA_ADMIN_SENHA` (mínimo de 12 caracteres) e o e-mail do administrador. Ninguém as lê nem as ecoa.
3. Suba:

   ```powershell
   docker compose up -d
   ```

4. Na primeira subida, com o volume vazio, a imagem instala o Joomla sozinha com as variáveis `JOOMLA_*`, configura o SMTP para o Mailpit e apaga a pasta `installation`. Confira no log a linha "Joomla has been installed":

   ```powershell
   docker compose logs joomla
   ```

5. Entre na administração com o usuário de `JOOMLA_ADMIN_USUARIO`.
6. Em Sistema > Configuração Global > Servidor, escolha `America/Sao_Paulo` (São Paulo) em Fuso horário do site e salve. O Joomla grava as datas em UTC e as exibe pelo fuso do site; o Prometheus as mostra no horário de Brasília e conta o dia das vigências por ele. A imagem instala com UTC, e o instalador do pacote avisa enquanto o fuso for outro, sem mudar a configuração.

Depois da instalação, mudar as variáveis `JOOMLA_ADMIN_*` não tem efeito: a senha do administrador passa a ser trocada no próprio Joomla.

## Operação

| Ação | Comando |
| --- | --- |
| Estado | `docker compose ps` |
| Parar (mantém os dados) | `docker compose stop` |
| Subir de novo | `docker compose up -d` |
| Log | `docker compose logs --tail 100 joomla` |

Os contêineres sobem com o Docker Desktop (`restart: unless-stopped`).

As tarefas agendadas do Prometheus (Sistema › Gerenciar › Tarefas agendadas: encerrar os bloqueios de edição sem sinal de vida e renovar as vigências anuais) só rodam quando o agendador do Joomla roda: pelas visitas ao site ou à administração (o executor por visitas, ligado no padrão), pela CLI (`docker compose exec -T -u www-data joomla php cli/joomla.php scheduler:run`) ou pelo webcron. Sem visita, a tarefa atrasada roda na primeira.

## Atualizar

- **Correção (6.2.x):** faça a cópia (abaixo) e atualize pela administração, em Sistema > Atualização do Joomla. Os arquivos do Joomla ficam no volume `site`; `docker compose pull` só troca a imagem (PHP e Apache), não o Joomla instalado. Depois, compare o núcleo com o pacote oficial da versão nova (`docs/operacao/instalacao-do-pacote.md`). Feito em 29/12/2026: de 6.2.0 para 6.2.2, pelo atualizador do Joomla, com a cópia antes em `C:\Projetos\Prometheus-Joomla-copias\2026-12-29_1455_joomla622` e o núcleo igual ao pacote oficial 6.2.2 (0 alterados, 0 faltando, 0 sobrando); as 20 extensões do Prometheus seguiram ativas (decisão 9A, ADR 0023).
- **Imagem (PHP, Apache, MariaDB, Mailpit):** `docker compose pull` e `docker compose up -d`.
- **Minor nova (6.3 em diante):** é testada antes de instalada (ADR 0004). Depois do teste, troque a etiqueta da imagem no `compose.yaml` num PR e atualize o Joomla pela administração.

## Fazer cópia

A cópia tem dois arquivos: o banco (`bd.sql`) e os arquivos do Joomla (`site.tgz`). Ela contém os dados do sistema, então fica fora do repositório, em `C:\Projetos\Prometheus-Joomla-copias\<data>`. A senha do banco é lida dentro do contêiner e não aparece no comando.

```powershell
$destino = "C:\Projetos\Prometheus-Joomla-copias\$(Get-Date -Format yyyy-MM-dd_HHmm)"
New-Item -ItemType Directory -Force $destino | Out-Null
docker compose exec -T bd sh -c 'MYSQL_PWD=$MARIADB_ROOT_PASSWORD mariadb-dump -uroot --single-transaction --routines --triggers --add-drop-database --databases $MARIADB_DATABASE > /tmp/bd.sql'
docker compose cp bd:/tmp/bd.sql "$destino\bd.sql"
docker compose exec -T bd rm /tmp/bd.sql
docker compose exec -T joomla tar czf /tmp/site.tgz -C /var/www/html .
docker compose cp joomla:/tmp/site.tgz "$destino\site.tgz"
docker compose exec -T joomla rm /tmp/site.tgz
```

## Restaurar

Restaurar substitui o banco e os arquivos atuais pelos da cópia: é irreversível e só com o ok escrito do Bruno. Faça uma cópia do estado atual antes.

```powershell
$origem = "C:\Projetos\Prometheus-Joomla-copias\<data>"
docker compose cp "$origem\bd.sql" bd:/tmp/bd.sql
docker compose exec -T bd sh -c 'MYSQL_PWD=$MARIADB_ROOT_PASSWORD mariadb -uroot < /tmp/bd.sql && rm /tmp/bd.sql'
docker compose cp "$origem\site.tgz" joomla:/tmp/site.tgz
docker compose exec -T joomla sh -c 'find /var/www/html -mindepth 1 -delete && tar xzf /tmp/site.tgz -C /var/www/html && chown -R www-data:www-data /var/www/html && rm /tmp/site.tgz'
docker compose restart joomla
```

O `bd.sql` apaga e recria o banco de `BD_NOME`; o `.env` precisa ter as mesmas senhas da época da cópia, porque o `configuration.php` restaurado guarda a senha do banco.

## Diagnosticar

| Sintoma | O que olhar |
| --- | --- |
| Site não abre | `docker compose ps`: os três serviços em `running` e o `bd` em `healthy`. Depois, `docker compose logs --tail 100 joomla`. |
| `joomla` reinicia em laço | Log do `joomla`: variável faltando no `.env` ou senha do banco diferente da gravada no volume `dados-bd`. |
| `bd` não fica `healthy` | `docker compose logs --tail 100 bd`. |
| Erro do Joomla na página | Administração > Sistema > Informações do sistema; para detalhe, ative "Depurar sistema" na Configuração global e desative depois. |
| E-mail não chega | Abra o Mailpit (<http://localhost:8026/>); o Joomla envia por SMTP para `email:1025`. |
| Porta ocupada ao subir | `Get-NetTCPConnection -State Listen -LocalPort 8080,8026` mostra quem a usa. Não mude as portas do `prometheus-v2`. |
| Erro "Automatic installation requires…" | Falta uma das variáveis `JOOMLA_*` no `.env`. |

## Remover

`docker compose down` remove os contêineres e mantém os volumes. `docker compose down -v` apaga também o banco e os arquivos do Joomla: é irreversível e só com o ok escrito do Bruno.
