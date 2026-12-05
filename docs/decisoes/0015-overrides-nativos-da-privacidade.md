# Registro de decisão de arquitetura (ADR) 0015: overrides no template filho da administração para os pedidos de privacidade

Data: 2026-12-05 · Situação: Aceito · Decidido por: Bruno Xavier

## Contexto

Na verificação da entrega 2 (Cadastros) ficaram duas lacunas do componente de privacidade nativo (`com_privacy`):

- **PEN-208:** a tela do pedido de remoção (visão `request`) não dispara evento para os plugins `privacy`. Por isso a especificação não conseguia mostrar, antes do clique, quantos contatos do Prometheus seriam anonimizados.
- **PEN-209:** o módulo de menu da administração (`mod_menu`) só mostra o item "Pedidos de privacidade" a quem tem `core.admin` global. O Administrador do Prometheus tem `core.admin` só no `com_privacy`, então não via o item.

O ADR 0012 limita o override de tela nativa aos casos que o Bruno pedir. O ADR 0006 proíbe alterar arquivo do núcleo.

## Decisão

Na entrevista de 05/12/2026, o Bruno escolheu 3D e 4C. Os dois overrides ficam no template filho `tpl_prometheus_admin`, no mecanismo oficial do Joomla:

- **Visão `request` do `com_privacy` (PEN-208):**
  - o override mostra o aviso com a contagem;
  - a contagem vem do `ContatosService`, pelo `bootComponent`;
  - sem o componente de contatos, o aviso não aparece.
- **Módulo de menu da administração (PEN-209):**
  - o override mostra o item "Pedidos de privacidade" a quem tem `core.admin` no ativo `com_privacy`;
  - o critério para os outros itens continua o do núcleo.

## Alternativas descartadas

- **Manter a contagem só depois do clique, e o acesso só pela notificação ou pela URL:** contraria a especificação e deixa o item difícil de achar.
- **Plugin de sistema que injeta o aviso:** fica frágil a cada minor do Joomla e é menos transparente que um override.
- **Item próprio no menu Prometheus:** o Bruno preferiu o item no lugar original, no grupo Sistema.
- **Administrador como Super Usuário:** daria a administração inteira do Joomla.

## Consequências

- Os dois overrides copiam arquivos do núcleo para o template filho. A cada minor do Joomla:
  - comparam-se com a versão nova do original;
  - a conferência de telas da minor os inclui.
- O `plg_user_prometheusgrupos` passa a recusar conceder `core.admin` no `com_privacy` a outro grupo (decisão 5A).
- A comparação do núcleo não muda: os overrides ficam na pasta do template, já ignorada.
