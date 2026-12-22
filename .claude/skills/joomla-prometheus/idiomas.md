# Idiomas

Interface em PT-BR, EN-US e ES-ES (RR-05, RI-30); nenhum texto de interface no código (`AGENTS.md`, seção 7). Fonte: `general-concepts/multilingual` do manual 6.2 e `libraries/src/Language/Language.php` da 6.2.2.

## Arquivos

- Cada extensão leva os seus arquivos na própria pasta, nos três idiomas: `language/pt-BR/`, `language/en-US/` e `language/es-ES/`. Componente tem um conjunto na administração e outro no site, se tiver site.
- Dois arquivos por idioma: `<extensão>.ini` (textos de uso) e `<extensão>.sys.ini` (nome, descrição e textos do instalador e dos menus).
- Codificação UTF-8, sem BOM. As mesmas chaves nos três idiomas; chave que falta em um é defeito.
- O pacote de idioma en-US e o es-ES precisam estar instalados no Joomla para aparecerem; a instalação na AL_XAVIER confere quais pacotes oficiais existem para o Joomla 6.
- Queda quando falta a tradução (RF-I18N-003, cair para PT-BR): o Joomla carrega primeiro o en-GB (padrão fixo da biblioteca `joomla/language`), depois a cadeia de queda e por último o idioma ativo, chave a chave. A cadeia é nova na 6.2: vem do `<fallback>` do `langmetadata.xml` do pacote de idioma ou, com prioridade, das opções do `com_languages` (`fallback_overrides`). Configure en-US → pt-BR e es-ES → pt-BR nas opções, não no pacote de idioma (que a atualização regrava). Sem en-GB e sem queda, a chave aparece crua. A queda é rede de segurança: entregue os três idiomas completos.

## Chaves

- Só letras maiúsculas ASCII, dígitos e sublinhado, começando por letra; sem ponto.
- Prefixo da extensão: `COM_<NOME>_`, `MOD_<NOME>_`, `PLG_<GRUPO>_<ELEMENTO>_`, `TPL_<NOME>_`, `PKG_<NOME>_`. Depois, o elemento e o tipo: `COM_PROMETHEUS_PROSPECCAO_CAMPO_TITULO_LABEL`.
- O termo do domínio na chave e no valor é o do dicionário (`docs/termos/dicionario.json`, nome no código para a chave, forma em cada idioma para o valor), sem sinônimo proibido. A conferência automática dos `.ini` contra o dicionário sai do plano (PEN-198).
- Valor sempre entre aspas duplas; aspas dentro do valor com barra invertida (`\"`). Sem HTML no valor: o HTML fica no layout, o texto na chave.

```ini
COM_PROMETHEUS_PROSPECCAO_INATIVAR_MOTIVO_LABEL="Motivo da inativação"
COM_PROMETHEUS_N_PROSPECCOES_INATIVADAS="%d prospecções inativadas."
COM_PROMETHEUS_N_PROSPECCOES_INATIVADAS_1="Uma prospecção inativada."
```

## Uso

| Onde | Como |
| --- | --- |
| PHP e layout | `Text::_('CHAVE')`, `Text::sprintf('CHAVE', $valor)`, `Text::plural('CHAVE', $n)` |
| Formulário XML, manifesto, `access.xml`, `config.xml` | o atributo recebe a chave (`label="COM_..._LABEL"`); o Joomla traduz |
| JavaScript | registre no PHP com `Text::script('CHAVE')` e leia com `Joomla.Text._('CHAVE')`; chave não registrada volta crua |
| Mensagem do domínio | o domínio devolve um código; a camada MVC o traduz numa chave ([componente.md](componente.md)) |
| Plugin | `protected $autoloadLanguage = true;` carrega o `.ini` do próprio plugin |

- Plural: `Text::plural()` escolhe o sufixo `_0`, `_1`, `_2`, ..., `_MORE` ou `_OTHER` que existir, e cai na chave base.
- `Text::_()` não diferencia maiúsculas na chave, mas escreva sempre em maiúsculas.
- Sobreposição de texto pela interface (Sistema › Idiomas › Sobreposições) é do Administrador e não substitui a chave no arquivo.
- Para achar chave faltando: Configuração Global › Sistema › Depurar idioma = Sim, no ambiente de desenvolvimento.
- Datas e números exibidos pelo formato do idioma (`HTMLHelper::_('date', ...)` com a chave de formato do idioma, por exemplo `DATE_FORMAT_LC4`); nada de formato fixo no código.

## Chaves do núcleo

- Chave do núcleo que o pacote pt-BR oficial traduz mal ou não tem não aparece na tela do Prometheus (ADR 0022): o idioma da AL_XAVIER é o oficial, não a cópia do en-GB das conferências.
  - Sim/Não: nada de `JYES` e `JNO` (o pt-BR oficial traduz `JNO` como "Nunca"); o `verificar-idiomas` os recusa. No formulário, o campo `SimNao` da biblioteca (`type="SimNao"`, `addfieldprefix="Prometheus\Biblioteca\Joomla\Campo"`, opções `LIB_PROMETHEUS_NAO` e `LIB_PROMETHEUS_SIM` no XML, na ordem do layout), que carrega o idioma da biblioteca antes de traduzir; na lista ou na leitura, `Tela\SimNao::texto($bool)`.
  - Recusa 404 da tela que não existe para o registro (registro que não existe, janela que não vale para o status): `throw NaoEncontrado::excecao()` (`Joomla\Mvc`), nunca `JGLOBAL_RESOURCE_NOT_FOUND`.
  - Título das Opções do componente: `<OPÇÃO>_CONFIGURATION`, sem ele o `com_config` mostra `com_prometheus_<x>_configuration` cru. Vai no `.sys.ini` da administração (conferido nos três idiomas); os componentes mais antigos o têm no `.ini`, que o `com_config` também carrega.
- Chave da biblioteca (`LIB_PROMETHEUS_*`) vale em qualquer extensão (o `verificar-idiomas` a procura nos `.ini` da biblioteca), mas o idioma da biblioteca só é carregado por quem a usa (`Idioma::carregar()`): use pelas classes dela, que o carregam.
