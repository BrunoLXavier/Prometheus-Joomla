# Instalação do Joomla na AL_XAVIER

Joomla 6.2 (PHP 8.4, Apache) com MariaDB 11.8 no Docker Desktop da AL_XAVIER, definido em `compose.yaml`. Vale a minor atual do Joomla 6 (ADR 0004).

| Item | Valor |
| --- | --- |
| Pasta | `C:\Projetos\Prometheus-Joomla` |
| Projeto do Compose | `prometheus-joomla` |
| Contêineres | `prometheus-joomla-joomla-1` (imagem oficial `joomla:6.2-php8.4-apache`) e `prometheus-joomla-bd-1` (`mariadb:11.8`) |
| Volumes | `prometheus-joomla_site` (arquivos do Joomla) e `prometheus-joomla_dados-bd` (banco) |
| Site | <http://localhost:8080/> |
| Administração | <http://localhost:8080/administrator/> |

A porta 8080 escuta só em `127.0.0.1`; o banco não tem porta publicada. A homologação da versão congelada (`C:\Projetos\Prometheus-v2`, projeto `prometheus-v2`, portas 3000 e 8025) não se mexe a partir daqui: nenhum comando deste guia age sobre ela.

## Primeira instalação

1. Copie `.env.exemplo` para `.env` na pasta do repositório. O `.env` fica fora do Git (`.gitignore`).
2. O Bruno preenche as senhas no `.env`: `BD_SENHA`, `BD_SENHA_ROOT` e `JOOMLA_ADMIN_SENHA` (mínimo de 12 caracteres), e o e-mail do administrador. Ninguém as lê nem as ecoa.
3. Suba:

   ```powershell
   docker compose up -d
   ```

4. Na primeira subida, a imagem instala o Joomla sozinha com as variáveis `JOOMLA_*` e apaga a pasta `installation`. Confira no log a linha "Joomla has been installed":

   ```powershell
   docker compose logs joomla
   ```

5. Entre na administração com o usuário de `JOOMLA_ADMIN_USUARIO`.

Mudar as variáveis `JOOMLA_ADMIN_*` depois da instalação não muda nada: a senha do administrador passa a ser trocada no próprio Joomla.

## Operação

| Ação | Comando |
| --- | --- |
| Estado | `docker compose ps` |
| Parar (mantém os dados) | `docker compose stop` |
| Subir de novo | `docker compose up -d` |
| Log | `docker compose logs --tail 100 joomla` |

Os contêineres sobem com o Docker Desktop (`restart: unless-stopped`).

## Atualização

- **Correção (6.2.x):** `docker compose pull` e `docker compose up -d` trazem a imagem nova, mas os arquivos do Joomla ficam no volume `site` e não mudam. A atualização do Joomla em si é feita pela administração (Sistema > Atualização do Joomla), com backup antes.
- **Minor nova (6.3 em diante):** é testada antes de instalada (ADR 0004). Depois do teste, troque a etiqueta da imagem no `compose.yaml` num PR e atualize o Joomla pela administração.

## Remover

`docker compose down` remove os contêineres e mantém os volumes. `docker compose down -v` apaga também o banco e os arquivos do Joomla: é irreversível e só com o ok escrito do Bruno.
