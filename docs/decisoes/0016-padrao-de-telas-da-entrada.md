# Registro de decisão de arquitetura (ADR) 0016: padrão de telas ajustado nos mockups da entrega 3

Data: 2026-12-11 · Situação: Aceito; detalha o [ADR 0010](0010-telas-temas-e-identidade.md) · Decidido por: Bruno Xavier

## Contexto

Na revisão dos mockups da rodada 3a (Entrada), entre 05/12 e 11/12/2026, o Bruno pediu mudanças que valem para todas as telas do sistema, não só para as da entrega 3. Antes delas, a ficha da prospecção tinha abas, a régua de etapas rolava na horizontal, havia formulários em duas colunas, e os códigos de requisito (RN, RF, C…, M2) apareciam na tela ou na dica. Os requisitos de interface já previam parte disso (RI-06, RI-08, RI-40, RI-53, RI-57), mas não tudo.

## Decisão

Valem para todas as telas internas, no padrão do Atum e do `tpl_prometheus_admin`:

1. **Ficha da prospecção sem abas.** A ficha mostra a régua das etapas, um cabeçalho curto e o quadro da etapa atual. Dados da prospecção, Empresas, Histórico, a etapa já feita e a edição de cada seção abrem em janela, pelas ações do quadro e do cabeçalho. A edição da seção é a página de edição só com os campos dela (decisão 2B da entrega 3), aberta na janela nativa do Joomla (`joomla-dialog`, `tmpl=component`). A régua não rola: no computador as etapas quebram a linha, e no celular a régua vira "Etapa N de 7", com a barra.
2. **Uma coluna em toda tela.** Nada de campos lado a lado nem quadro lateral. Os filtros das listas são a exceção: ficam em grade no computador.
3. **Listas.** Toda lista tem busca e filtros, que são os nativos do Joomla, pelo `filter_*.xml`. No computador os filtros ficam abertos. No celular ficam fechados atrás de "Filtros (N ativos)", e cada filtro ativo vira uma etiqueta com ×. Toda coluna ordena (crescente e decrescente). "Colunas (N de M)" escolhe as colunas exibidas. A lista dentro de um formulário ou de uma janela não tem caixa de seleção e vira cartões no celular.
4. **Status do preenchimento.** Todo formulário mostra no alto a barra "N de M obrigatórios preenchidos · Faltam … · → Ir". A mensagem de erro lista cada campo com problema, como um link que leva ao campo e põe o foco nele. O campo fica com a borda de erro e o motivo logo abaixo.
5. **Área única de mensagens.** Erro, aviso, sucesso, bloqueio e sessão saem pela fila de mensagens do Joomla, logo abaixo da barra de botões. Nas janelas, saem no alto da janela. Cada mensagem fecha no ×.
6. **Blocos e janelas.** Todo bloco com título expande e retrai (RI-57). Toda janela tem minimizar (vira uma barra no canto), maximizar (só no computador) e fechar. Isso é feito por um script do template filho sobre o `joomla-dialog`, sem alterar o núcleo.
7. **Nenhum código na tela.** Nenhum código de requisito ou da documentação (RN, RF, RD, C…, D-…, M0 a M6, decisão, entrega, rodada) aparece na tela, nem na dica, para nenhum perfil. Os códigos ficam só na documentação e nas notas dos mockups.
8. **Ícone ⓘ da wiki.** Todo campo (de formulário, de leitura e de filtro), toda coluna e todo item que precisa de contexto têm o ícone ⓘ. Ao passar o mouse e no foco, o ícone mostra o resumo, que vem da wiki (RI-36). O clique abre o artigo da wiki numa nova aba. Até a wiki chegar (entrega 8), o resumo vem dos termos do componente, e o ícone não abre link.
9. **Atalhos de navegação dentro da tela** ("ir para o primeiro que falta", "ir para a pergunta n") são um botão curto em pílula, "→ Ir". O destino completo vai no `title` e no `aria-label`.

## Alternativas descartadas

- **Manter as abas da ficha (RI-52 anterior):** o Bruno quer ver só o que a etapa pede, com o resto a um clique.
- **Códigos só na dica (RI-12 e RI-35 anteriores):** o Bruno não quer código nenhum na tela; o contexto vem da wiki.
- **Links de texto para a wiki ("Saiba mais"):** trocados pelo ícone ⓘ, mais curto.
- **Override das listas nativas para ganhar filtros e colunas:** desnecessário. A busca, os filtros, a ordenação e a escolha de colunas já são nativos das listas do Joomla 4.2 em diante.

## Consequências

- Os requisitos RI-06, RI-08, RI-09, RI-12, RI-33, RI-35, RI-40 e RI-52, além de RF-PRO-004, RF-PRO-013, RF-PRO-014, RF-DEM-012 e RF-DEM-014, foram reescritos nesta data.
- O `tpl_prometheus_admin` e a `lib_prometheus` ganham as peças comuns: o layout do campo com o ⓘ, a barra de preenchimento, a área de mensagens com ×, os blocos recolhíveis e os controles da janela. As telas das entregas 1 e 2 passam a usá-las na rodada 3a, sem mudar regra.
- Cada campo e cada coluna precisam de um texto de resumo nos termos (três idiomas) e, na entrega 8, de um artigo ou de uma seção de artigo na wiki.
- O evento `onPrometheusAbasDaFicha` continua com esse nome: na ficha da prospecção, o que os componentes devolvem vira janela ou ação do quadro, e não aba.
