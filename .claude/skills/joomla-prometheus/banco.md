# Banco de dados

MariaDB (10.6 ou superior suportado, 12.0 recomendado) ou MySQL (8.0.13 ou superior), pelo driver do Joomla. Fonte: `general-concepts/database` e `security/secure-db-queries` do manual 6.2 e o pacote `joomla/database` (ramo 4.x).

## Esquema

- Tabelas com o prefixo `#__` (o Joomla troca pelo prefixo da instalação): `#__prometheus_<entidade>`. O nome definitivo sai do plano e do dicionário de termos (nome no código).
- `CREATE TABLE IF NOT EXISTS` em `administrator/sql/install.mysql.utf8.sql`, com `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 DEFAULT COLLATE=utf8mb4_unicode_ci`.
- Toda mudança de esquema vira um arquivo novo em `administrator/sql/updates/mysql/<versão>.sql`, com o nome igual à versão do manifesto que o traz (`0.2.0.sql`). Nunca edite um arquivo de atualização já publicado. O manifesto declara `<update><schemas><schemapath type="mysql">sql/updates/mysql</schemapath></schemas></update>`.
- Comando de atualização que pode rodar duas vezes precisa ser seguro na segunda vez (o núcleo corrigiu inserções duplicadas assim na 6.0): `ADD COLUMN IF NOT EXISTS` (só no MariaDB; o MySQL 8 não tem), `INSERT IGNORE` ou `WHERE NOT EXISTS`.
- Semente (domínios, parâmetros com vigência, dicionário de termos, grupos e permissões) pelo script de instalação do pacote ou do componente, idempotente, lendo o padrão versionado (por exemplo `docs/termos/dicionario.json` empacotado). A forma exata sai do plano.
- Colunas que o Joomla reconhece: `checked_out` (`INT UNSIGNED NULL`), `checked_out_time` (`DATETIME NULL`), `created`, `created_by`, `modified`, `modified_by`. Datas em `DATETIME` gravadas em UTC ([regras-sensiveis.md](regras-sensiveis.md), datas).
- Dinheiro em `DECIMAL`, com coluna de moeda (`CHAR(3)`), cotação (`DECIMAL`) e data da cotação. Nunca `FLOAT` ou `DOUBLE`.
- Desinstalação: sem `DROP TABLE` de tabela de negócio ([pacote.md](pacote.md)).

## Consulta

```php
use Joomla\Database\ParameterType;

$db       = $this->getDatabase();
$situacao = 1;
$termo    = '%' . $db->escape($busca, true) . '%';

$query = $db->createQuery()
    ->select($db->quoteName(['a.id', 'a.titulo', 'a.checked_out']))
    ->select($db->quoteName('u.name', 'editor'))
    ->from($db->quoteName('#__prometheus_registro', 'a'))
    ->join('LEFT', $db->quoteName('#__users', 'u'), $db->quoteName('u.id') . ' = ' . $db->quoteName('a.checked_out'))
    ->where($db->quoteName('a.situacao') . ' = :situacao')
    ->where($db->quoteName('a.titulo') . ' LIKE :termo')
    ->bind(':situacao', $situacao, ParameterType::INTEGER)
    ->bind(':termo', $termo)
    ->order($db->quoteName('a.titulo') . ' ASC');

$itens = $db->setQuery($query, $inicio, $limite)->loadObjectList();
```

- `createQuery()`; nunca `getQuery(true)`.
- Todo identificador em `quoteName()`; todo valor vindo de fora por `bind()`. Nada de valor concatenado na SQL.
- **`bind()` recebe a variável por referência.** Passe sempre uma variável, nunca um literal (`bind(':x', 1)` dá erro fatal no PHP 8), e não reaproveite a mesma variável para dois marcadores mudando o valor entre eles: vale o valor do momento da execução. Os exemplos do manual que vinculam literal estão errados.
- Tipos que existem em `ParameterType`: `STRING` (padrão), `INTEGER`, `BOOLEAN`, `NULL` e `LARGE_OBJECT`. Não existe `FLOAT`: decimal vai como `STRING`.
- `IN` com lista: `$query->whereIn($db->quoteName('a.id'), $ids)` (inteiros por padrão) ou `bindArray()`.
- `LIKE`: escape os curingas do termo com `$db->escape($termo, true)` antes de juntar os `%`.
- Paginação: `setQuery($query, $inicio, $limite)` ou `$query->setLimit($limite, $inicio)`. Não há `limit()` nem `offset()` no MariaDB e no MySQL.
- Liste as colunas; `SELECT *` só em consulta interna que não sai para tela nem para a empresa.
- Não escape para HTML (`htmlspecialchars`) antes de gravar: escape é na saída.
- Exceção do banco sobe; o caso de uso ou o controlador a transforma em mensagem com chave de idioma. Não engula erro.

## Gravação

- Registro de negócio grava pelo `Table` do componente (com check-out, `check()` e eventos do modelo) ou pelo adaptador da porta, que usa o `Table`. `insertObject()` e `updateObject()` direto só em tabela técnica nossa (auditoria, histórico), e a auditoria só insere.
- Nunca grave direto em tabela do núcleo (`#__content`, `#__users`, `#__fields_values`, `#__assets`): use o modelo do componente do núcleo, pelo `bootComponent()`, para que eventos e ativos fiquem coerentes.
- `DELETE` só na exclusão definitiva do Administrador e na retenção de dado técnico ([regras-sensiveis.md](regras-sensiveis.md)).
- Operação com várias gravações em transação: `$db->transactionStart()`, `transactionCommit()`, `transactionRollback()` no `catch`.
