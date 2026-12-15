# Acabamento da rodada 3a da entrega 3 (Entrada): especificação

Data: 2026-12-14 · Pedido por: Bruno Xavier · Situação: rascunho

## Objetivo

Fecha o que a verificação da rodada 3a (pacote 1.2.0, roteiro `docs/verificacao/entrega-3a.md`) deixou em aberto, antes dos testes automatizados (tarefa 3.10). Ao fim, digitar mantém a sessão viva e o cabeçalho mostra quanto falta; quem não é colaborador registra a demanda escolhendo o Líder; a decisão "Fora do perfil" ou "Encaminhar ou coexecutar" encerra a prospecção; a apresentação presencial exige a visita e o resumo à empresa; a prospecção encerrada fica só leitura; a delegação se faz por um botão "Designar" em cada linha e o designado fica sabendo do cancelamento automático; a ficha fica igual ao mockup aprovado; e os menores da revisão final (PEN-214) saem do caminho. Tudo num pacote 1.2.1, instalado na AL_XAVIER sobre o 1.2.0.

Base: especificação da rodada 3a (`docs/especificacoes/2026-12-11-entrega-3a-entrada.md`), cujo comportamento vale aqui sem repetição; roteiro da verificação (`docs/verificacao/entrega-3a.md`, seções 5 e 5.1); pendências PEN-210 a PEN-214 (`docs/requisitos/pendencias.md`); ADR 0016, 0017 e 0018.

## Escopo

- Dentro:
  - Sessão (decisão 1A): digitar conta como uso; contagem da sessão no cabeçalho.
  - Demandas (decisão 2B): escolha do Líder por quem não tem colaborador ativo.
  - Prospecções:
    - decisão da Coordenação que encerra (3C);
    - obrigatórios da Apresentação (4C);
    - ficha encerrada só leitura, com a seção nova Observações (6C);
    - "Responder às questões" da temperatura só para o Líder (8C);
    - as cinco diferenças do mockup (11A).
  - Delegação: "Designar" em cada linha (9B); aviso e motivo do cancelamento automático (10A).
  - Padrão de telas: posição de "Consultar" e "Novo" no campo de relação, documentada (7A).
  - Herança do grupo de dispensa, documentada (5A).
  - Todos os menores da PEN-214 (12B), item a item na seção "Menores da revisão final".
  - Pacote 1.2.1, conferência num Joomla descartável, instalação na AL_XAVIER e um roteiro curto de verificação.
- Fora:
  - Da RS-03, por decisão do Bruno (1A), não se fazem: o parâmetro próprio de inatividade (`sessao.minutos_inatividade`), o rascunho dos formulários no navegador e o "Sair" que fecha as outras abas. A inatividade continua sendo o tempo de sessão da Configuração Global.
  - Os testes automatizados: tarefa 3.10, depois deste acabamento e da verificação dele, cobrindo a 3a e o acabamento (decisão 13A).
  - A rodada 3b (etapas 3 a 7), que corre em paralelo noutro thread, com mockups próprios. O que ela precisa saber deste acabamento está na PEN-215.
  - Achado que o Bruno tenha registrado na verificação pelo sistema de achados e ainda não esteja aqui: entra nesta especificação antes da aprovação.

## Decisões desta rodada

Questionário de 14/12/2026, respondido pelo Bruno no mesmo dia: **1A 2B 3C 4C 5A 6C 7A 8C 9B 10A 11A 12B 13A**.

| # | Pergunta | Decisão |
| --- | --- | --- |
| 1 | O resto da RS-03 (PEN-210) | A: digitar conta como uso e o cabeçalho mostra a contagem, já no acabamento; o parâmetro próprio, o rascunho e o "Sair" de todas as abas não se fazem |
| 2 | Registrar demanda sem ser colaborador (PEN-211) | B: quem não tem colaborador ativo escolhe o Líder entre os colaboradores ativos aptos a conduzir, como no manual |
| 3 | Decisão da Coordenação (PEN-212) | C: valores como estão; "Fora do perfil" e "Encaminhar ou coexecutar" levam direto ao status final |
| 4 | Obrigatórios ao fim da Apresentação (PEN-213) | C: formato diferente de on-line exige a data da visita e os ambientes; o resumo à empresa é exigido para sair da etapa |
| 5 | Herança do grupo de dispensa | A: confirmada (o grupo filho também dispensa, pela ACL do Joomla) |
| 6 | Prospecção encerrada | C: só leitura, menos Histórico e Observações |
| 7 | "Consultar" e "Novo" do campo de relação | A: continuam acima do campo |
| 8 | "Responder às questões" na janela Temperatura | C: só para o Líder |
| 9 | Escolha da pessoa ao delegar | B: botão "Designar" em cada linha da fila |
| 10 | Cancelamento automático da delegação | A: e-mail ao designado e motivo automático gravado |
| 11 | Diferenças do mockup (roteiro, 5.1) | A: as cinco corrigidas |
| 12 | Menores da revisão (PEN-214) | B: todos agora, antes dos testes |
| 13 | Ordem | A: acabamento, depois a tarefa 3.10; a rodada 3b em paralelo |

### Escolhas do agente, que o Bruno pode corrigir na verificação

1. **O status final da decisão é Não aderente** (3C), para "Fora do perfil" e para "Encaminhar ou coexecutar". Por quê: é o único status final que a Triagem tem pelo quadro, e a RN-39 já manda registrar o encaminhamento ao encerrar como Não aderente.
2. **Encaminhamento na justificativa** (3C, RN-39): a transição Triagem → Não aderente ganha o requisito "Encaminhamento registrado na justificativa da aderência", que só pesa quando a decisão é "Encaminhar ou coexecutar". Por quê: a RN-39 o exige, e a versão congelada o cobrava (requisito `C37.encaminhamento`). Sem ele, a gravação da decisão "Encaminhar" com a justificativa vazia é recusada com a lista do que falta.
3. **Aviso antes de encerrar** (3C): na janela da Triagem, escolher "Fora do perfil" ou "Encaminhar ou coexecutar" mostra o aviso de que salvar encerra a prospecção, e o botão passa a "Salvar e encerrar como Não aderente". Por quê: o encerramento não tem volta (RN-72), e a revisão da 3.6 já apontou a falta de confirmação antes de status final. Não abre um segundo diálogo.
4. **Decisão só na Triagem** (3C): fora da Triagem, o campo da decisão fica só leitura. Por quê: só a Triagem tem a transição para Não aderente; depois dela, a decisão é história.
5. **A seção Observações é nova** (6C): a prospecção da versão em Joomla não tem seção "Observações", nem a congelada tinha. Para cumprir o "permite completar o registro" da opção C, a ficha ganha a seção Observações (um texto livre de até 4.000 caracteres, sem dado pessoal sensível), editável em qualquer status, inclusive o final, por quem edita a prospecção. O "Histórico" é a janela do histórico de status e da auditoria, que nunca se edita (RN-73): continua aberta para consulta. Confirmada pelo Bruno na verificação de 15/12/2026.
6. **Resumo à empresa como item próprio** (4C): a data do resumo à empresa vira um requisito separado da transição Apresentação → Demanda(s) Identificada(s), com linha própria no quadro ("Resumo enviado à empresa"). A data da visita e os ambientes entram no item "Apresentação ou visita registrada". Por quê: o quadro diz exatamente o que falta. Qualquer formato diferente de "on-line", inclusive um valor que o Administrador acrescente ao domínio, conta como presencial.
7. **Só o Líder responde à temperatura** (8C), nem a Coordenação nem o Administrador. O botão "Avaliar" da pendência "Temperatura calculada" segue a mesma regra. O recálculo automático na mudança de etapa continua para qualquer pessoa que mude o status.
8. **Designar** (9B):
   - a justificativa passa para cima da fila, para ser escrita antes do clique;
   - a linha que exige justificativa (carga cheia ou fora da ordem) mostra a etiqueta "Exige justificativa";
   - o botão "Delegar" da barra sai.
   Por quê: com um clique só, a justificativa abaixo da fila obrigaria a rolar para baixo e voltar. Sem a justificativa exigida, a recusa lista o campo com "→ Ir", guarda o texto e marca a linha escolhida.
9. **Cancelamento automático** (10A):
   - o e-mail sai só quando há designado: a delegação pendente cancelada porque a prospecção se encerrou;
   - a sugestão do redirecionamento fechada pela troca da área principal, ou pelo encerramento, grava o motivo automático, sem e-mail (não há designado a avisar);
   - a troca da área não cancela uma delegação pendente: nenhuma regra manda (a RF-DEL-009 só fecha a sugestão).
   O motivo se grava no idioma padrão da administração, com queda para pt-BR, como os outros textos que o sistema grava sozinho (AGENTS.md, seção 15).
10. **Contagem da sessão** (1A):
    - a pílula do cabeçalho mostra o prazo mais perto, entre a inatividade e o limite do dia;
    - o texto dela diz qual é o prazo; o menu do usuário mostra os dois.
    - Digitar avisa o servidor no máximo uma vez por minuto: é um intervalo técnico, não regra de negócio, por isso fica no código.
11. **Líder escolhido no registro** (2B):
    - o campo só aparece para a conta sem colaborador ativo;
    - o escolhido vale como Líder desde o registro (manual, seção 7.4, item 8) e segue as mesmas regras de quem registra;
    - a passagem para a Apresentação continua exigindo a delegação aceita (C14).
12. **Pacote 1.2.1:** cada extensão que muda sobe a versão de correção (por exemplo, Prospecções 1.3.0 → 1.3.1), com o `sql/updates/mysql/<versão>.sql`, vazio quando o banco não muda.
13. **Atualização testada na 3.10 a partir do 1.2.0:** o `ferramentas/montar-pacote-anterior.sh` passa a montar o 1.2.0 (commit `0a54990`, o instalado na AL_XAVIER), não o 1.1.0. Por quê: a próxima atualização de verdade é 1.2.0 → 1.2.1, e a de 1.1.0 → 1.2.0 já foi conferida à mão e não se repete em nenhuma instalação.
14. **Roteiro próprio:** a verificação do acabamento vai num roteiro curto, `docs/verificacao/entrega-3a-acabamento.md`, e não reabre o da 3a.

## Comportamento

O padrão de lista e edição das entregas 1 e 2 e o padrão de telas da 3a (ADR 0016 e 0018) valem em tudo o que segue.

### Sessão (1A, RS-03, PEN-210)

- **Digitar conta como uso:**
  - em todo formulário da administração, digitar, escolher ou marcar um campo avisa o servidor, no máximo uma vez por minuto, pelo `com_ajax` do `plg_user_prometheussenha`, com o token;
  - o aviso conta como uso: reinicia a contagem de inatividade no plugin (`TempoDaSessao`) e a sessão nativa;
  - o aviso nunca renova o limite do dia;
  - o keepalive nativo, o sinal de vida do bloqueio e a consulta dos prazos continuam sem contar como uso.
- **Contagem no cabeçalho:**
  - uma pílula no cabeçalho do `tpl_prometheus_admin`, ao lado do menu do usuário (override do `mod_user`), mostra "N min", o tempo até o prazo mais perto;
  - o `title` e o `aria-label` dizem qual é o prazo: "A sessão termina em N minutos sem uso" ou "Limite de hoje às HH:MM";
  - o menu do usuário mostra os dois prazos;
  - no celular, a pílula fica só com "N min";
  - com o aviso da RS-03 na área de mensagens, a pílula ganha a cor de aviso;
  - a contagem lê os mesmos prazos do servidor que o aviso já usa, e várias abas continuam se acertando pela resposta do servidor.
- **O que não se faz** (decisão 1A): `sessao.minutos_inatividade`, o rascunho no navegador (RI-55) e o "Sair" que encerra as outras abas. A RS-03 ganha a nota da versão em Joomla.

### Demandas: Líder escolhido (2B, RN-02, RF-PRO-001, PEN-211)

- Quem registra a demanda e **tem** colaborador ativo continua sendo o Líder, só leitura, como hoje.
- Quem **não tem** colaborador ativo (o Administrador sem cadastro de colaborador, por exemplo):
  - vê no bloco Líder o campo "Líder Responsável", obrigatório: campo de relação com os colaboradores ativos aptos a conduzir;
  - a dica do campo explica por que ele aparece;
  - o painel "Ao registrar" mostra o escolhido.
- O `RegistrarDemanda` confere no servidor que:
  - o escolhido é colaborador ativo e apto a conduzir;
  - só a conta sem colaborador ativo escolhe. A conta que tem colaborador e manda um Líder num POST forjado é recusada.
- O escolhido vale como Líder desde o registro, com auditoria. A delegação da condução e o requisito C14 seguem iguais.

### Prospecções: decisão da Coordenação que encerra (3C, RN-60, RN-39, PEN-212)

- O domínio `decisao_coordenacao` fica com os três valores: Seguir com a prospecção, Fora do perfil, Encaminhar ou coexecutar. Os três passam a protegidos (RD-19), porque o código depende de cada um. Na atualização, a semente os marca protegidos pelo serviço da Configuração, porque a marca de semeado impede regravar o valor.
- Só "Seguir com a prospecção" cumpre o requisito "Decisão da Coordenação" da passagem Triagem → Apresentação. Os outros dois não o cumprem, e nem precisam: encerram a prospecção.
- Gravar a seção Triagem com "Fora do perfil" ou "Encaminhar ou coexecutar" (só quem tem `prometheus.decidir_aderencia`, só na Triagem):
  - na mesma transação da gravação, executa a transição Triagem → Não aderente do `com_workflow`, pelo mesmo caso de uso da mudança de status (`MudarDeStatus`);
  - valem os requisitos da transição, a conferência do `plg_workflow_prometheus`, o histórico de status em nome de quem gravou, o encerramento das dispensas da etapa e o cancelamento da delegação pendente (com o aviso da decisão 10A);
  - faltando requisito, a gravação inteira é desfeita e a janela volta com a decisão e a justificativa digitadas. A mensagem diz "A decisão não foi gravada: para encerrar como Não aderente, falta:" e lista cada pendência pelo rótulo, com "→ Ir" e o ⓘ;
  - deu certo: a janela fecha e a ficha abre encerrada, com a mensagem "Prospecção encerrada como Não aderente pela decisão da Coordenação".
- Requisito novo da transição Triagem → Não aderente: "Encaminhamento registrado na justificativa da aderência" (RN-39). Cumprido quando a decisão não é "Encaminhar ou coexecutar" ou quando a justificativa está preenchida. Vale também para o botão "Não aderente" do quadro.
- Na janela da Triagem, escolher um dos dois valores que encerram mostra, abaixo do campo, o aviso "Ao salvar, a prospecção vai para Não aderente, um status final, e não muda mais". O botão Salvar passa a "Salvar e encerrar como Não aderente". Voltar a "Seguir com a prospecção" tira o aviso.
- Fora da Triagem, o campo da decisão aparece só leitura.

### Prospecções: obrigatórios da Apresentação (4C, RN-53, C16, PEN-213)

- "Apresentação ou visita registrada" passa a exigir:
  - formato, data da apresentação e percepções e oportunidades, como hoje;
  - com o formato diferente de "on-line", também a data da visita e os ambientes visitados.
  Na janela "Registrar a apresentação", os dois campos ganham a marca de obrigatório quando o formato não é on-line, e a barra de preenchimento os conta.
- Requisito novo da transição Apresentação → Demanda(s) Identificada(s): "Resumo enviado à empresa", cumprido com a data do resumo à empresa preenchida. Linha própria no quadro, com "Preencher", que abre a janela da apresentação no campo. O alerta do prazo de 1 dia útil continua na entrega 6.
- Os textos do quadro e as dicas dizem quando a visita é exigida, nos três idiomas.

### Prospecções: ficha encerrada (6C, RN-72)

- Em status final (na 3a, Não aderente e Desistência; a Aceita e a Recusada chegam na 3b, com as exceções da RN-72), a ficha:
  - mostra, no lugar do quadro da etapa, o bloco "Prospecção encerrada em dd/mm/aaaa como <status>", que explica que os dados ficam só para leitura;
  - perde, na barra e no quadro, "Mudar para…", "Mudar como exceção", "Delegar a condução", "Preencher", "Responder", "Escolher", "Dispensar", o "Responder às questões" da temperatura e o "Editar" de toda seção, menos o de Observações;
  - mantém "Dados da prospecção", "Empresas" e "Histórico", para consulta, e a régua, onde a etapa final aparece com o nome do status.
- O servidor recusa a gravação de qualquer seção menos Observações numa prospecção em status final, com a mensagem "Prospecção encerrada: só as Observações se editam", mesmo pela URL direta. Recusa também a dispensa, a delegação, o questionário e a avaliação da temperatura.
- **Seção nova Observações:**
  - um campo de texto (até 4.000 caracteres), na janela "Dados da prospecção", depois da Triagem;
  - o "Editar" abre a página da seção, como as outras, com o bloqueio de edição e a auditoria;
  - se edita em qualquer status, por quem edita a prospecção (`core.edit`, com a regra do Líder e da equipe de sempre);
  - a dica pede para não pôr ali documento societário, CPF nem dado de signatário (RN-51).
- O "Histórico" não muda: só consulta (RN-73).

### Prospecções: temperatura só pelo Líder (8C, RN-70)

- "Responder às questões", na janela Temperatura, e "Avaliar", na pendência "Temperatura calculada" do quadro, só aparecem para o Líder da prospecção: o colaborador ligado à conta de quem vê, igual ao Líder gravado.
- Os outros veem a janela só leitura.
- O servidor recusa a gravação da seção Temperatura por quem não é o Líder, mesmo pela URL direta: "Só o Líder da prospecção responde às questões da temperatura".

### Prospecções: as cinco diferenças do mockup (11A)

1. **Cabeçalho da ficha:**
   - a empresa aparece como "Razão social (SIGLA) · UF", com a UF da unidade atendida, como no mockup;
   - a razão social é link para a leitura da empresa em janela (ADR 0018).
2. **Linha de explicação no quadro:**
   - cada pendência e cada item feito ganham, abaixo do nome, uma linha que explica: o texto do requisito, nos três idiomas, vindo de quem registra o requisito (um componente de fora o devolve pelo evento dos requisitos da transição);
   - nos feitos, a linha mostra o que cumpriu, como no mockup: a versão, a data e quem respondeu o questionário, com "Ver as respostas"; a área e a natureza; quem aceitou a condução e quando; a temperatura e quando foi avaliada, com "Ver a avaliação"; "Lidos do cadastro da empresa".
3. **Janela Dispensar:**
   - o título passa a "Dispensar "<requisito>" nesta prospecção?";
   - o texto diz até quando a dispensa vale ("até a prospecção sair de <etapa atual>") e que ela fica no histórico e na auditoria.
4. **Janela Preencher (Pessoas):** o Líder aparece no alto, só leitura, com a dica "Muda só pela delegação aceita".
5. **Motivo preservado:** quando a dispensa ou a mudança como exceção é recusada, a janela volta com o motivo digitado. O texto fica no estado do usuário até a próxima abertura da mesma janela, como a justificativa da delegação já faz.

### Delegação: "Designar" em cada linha (9B, RF-DEL-002, RF-DEL-004)

A tela "Delegar a condução" fica assim:

1. A área, no alto, como hoje: trocá-la recarrega a fila.
2. O campo **Justificativa**, logo abaixo da área. A dica diz quando é obrigatória: quem não é o sugerido, quem está com a carga cheia e a fila esgotada (RN-34, RN-37, RN-38).
3. A fila (posição, colaborador, carga, alinhamento), com a etiqueta "Sugerido" no primeiro com carga abaixo do limite e "Exige justificativa" nas linhas que a pedem.
4. Em cada linha, o botão **"Designar"**: botão de envio do formulário, com o id do colaborador. O do sugerido é o primário; os outros, secundários. O texto lido é "Designar <nome>". No celular, ocupa a largura do cartão.
5. O clique delega na hora, pelo caso de uso de sempre (`Delegar`), com a justificativa que estiver no campo.
6. Faltou a justificativa exigida:
   - a recusa lista "Justificativa" com "→ Ir";
   - o texto digitado e a linha escolhida voltam marcados ("Escolhido");
   - a pessoa escreve e clica de novo em "Designar" na mesma linha.
7. A barra fica só com "Cancelar" (volta à ficha). O link "Registrar a fila esgotada" continua no pé, como hoje.

O rádio por linha sai, e com ele o nome do colaborador sem escape do `radiobasic` (revisão da 3.8, N-5): no botão, o nome vai escapado.

### Delegação: cancelamento automático (10A, RF-DEL-008)

- Quando a prospecção se encerra com uma delegação pendente:
  - a delegação é cancelada, como hoje, e a resposta grava o motivo automático "Cancelada pelo sistema: a prospecção foi encerrada como <status>";
  - o designado recebe o e-mail do modelo novo `com_prometheus_delegacao.cancelada_automatica` (`com_mails`, nos três idiomas, no idioma de quem recebe), com a prospecção, a empresa, a área e o motivo.
- Quando a sugestão do redirecionamento se fecha, pela troca da área principal ou pelo encerramento, a resposta grava o motivo automático: "Fechada pelo sistema: a área principal mudou para <área>" ou "… a prospecção foi encerrada". Não há e-mail, porque não há designado.
- A falha do e-mail não desfaz o cancelamento: vai para o log, como os outros avisos.
- A delegação é escrita sob a posse da prospecção (o bloqueio de edição de quem muda o status), porque a delegação não tem check-out próprio.
- Se a delegação aberta mudar ao mesmo tempo, em outra gravação (uma delegação nova no lugar da sugestão, por exemplo), o banco desfaz a mudança de status inteira: nada se grava, quem editava continua com a prospecção aberta para edição e lê que outra gravação ligada à prospecção foi feita ao mesmo tempo. A resposta à delegação que chega no meio (aceite, recusa ou cancelamento) não atrapalha: já não há delegação aberta a cancelar.
- O Histórico da ficha e "Minhas delegações › Respondidas" mostram o motivo.

### Padrão de telas e dispensa (7A, 5A)

- **Campo de relação** (RI-49): "Consultar" e "Novo" ficam acima do campo, à direita do rótulo, em todo o sistema. O padrão (RI-49, mockup e `.claude/skills/joomla-prometheus/template-e-override.md`) passa a dizer isso.
- **Herança do grupo de dispensa** (RN-71): quem está num grupo filho do grupo de dispensa do requisito também dispensa, pela herança da lista de controle de acesso (ACL) do Joomla. Só se documenta.

## Menores da revisão final (12B, PEN-214)

Nenhum corrompe dado. Cada um tem a correção decidida; os ambíguos trazem a decisão do agente.

### Telas e listas

| # | Item | Onde | O que muda |
| --- | --- | --- | --- |
| M1 | Colunas de domínio das entregas 1 e 2 ordenam pelo código | listas de Empresas, Contatos, Colaboradores e Configuração com coluna de domínio (UF, porte, natureza, origem, finalidade, situação, área) | Decisão: ordenam pelo rótulo no idioma de quem vê. O modelo pede ao serviço da Configuração a ordem dos códigos pelo rótulo e ordena por ela (sem ler a tabela de outro componente) |
| M2 | Parâmetros › Valor ordena como texto ("10" antes de "9") | `com_prometheus_regras`, lista de Parâmetros | Decisão: os valores numéricos vêm primeiro, em ordem de número; depois os outros, como texto |
| M3 | Contatos › Empresas ordena pela quantidade | `com_prometheus_contatos`, lista | Decisão: ordena pela razão social da primeira empresa ligada, em ordem alfabética |
| M4 | `id` da dica repetido em subformulário clonado | `lib_prometheus` (`Dica.php`) e `tpl_prometheus_admin` (`dica.js`) | Linha clonada ganha id próprio do resumo, e o `aria-describedby` aponta para ele |
| M5 | Comentário solto | `com_prometheus_auditoria`, `View/Bloqueios/HtmlView.php` | Os dois blocos de comentário viram um |
| M6 | Colunas sem uso na tabela de dispensas | `com_prometheus_regras`, `#__prometheus_regras_dispensa` | Decisão: saem `motivo_inativacao`, `checked_out` e `checked_out_time`, que nunca se usam (a dispensa não se inativa nem tem check-out). `created` e `created_by` ficam, porque a tabela do Joomla os preenche; o comentário da tabela diz que `concedida_*` é o dado de negócio. A atualização confere antes que as três estão vazias |
| M7 | "Tentar de novo" sublinhado | `plg_system_prometheusbloqueio`, `FaixaDaFicha.php` | Sem sublinhado (`text-decoration-none`) |
| M8 | Leitura como página sem título | `com_prometheus_prospeccoes`, `view=leitura` sem `tmpl=component` | Título com a identificação da prospecção e Voltar, como as leituras das entregas 1 e 2 (`VisaoDeLeitura::barraDaPagina`) |
| M9 | Código interno no texto do quadro sem resposta | `QuadroDaEtapa.php`, `QUADRO_SEM_RESPOSTA` | Mostra o rótulo do requisito; sem rótulo, "um item desta etapa". Nunca o código |
| M10 | `view=leitura` com outra ficha dá erro do núcleo | `com_prometheus_prospeccoes`, `DisplayController.php` | Ficha desconhecida responde 404 limpo, com a mensagem do padrão |

### Sessão e PTAX

| # | Item | Onde | O que muda |
| --- | --- | --- | --- |
| M11 | Cookie do motivo sem `Secure` atrás de proxy | `plg_user_prometheussenha`, `TempoDaSessao.php` | `Secure` também quando a requisição chega por https (`Uri::getInstance()->isSsl()`), além do `force_ssl` |
| M12 | `pedir()` devolve null depois de confirmar | `tpl_prometheus_admin`, `sessao.js` | Devolve os prazos da segunda consulta, e a contagem continua sem esperar a próxima resposta |
| M13 | URL da PTAX sem validação ao gravar | `com_prometheus_regras` (tipo do parâmetro) e `lib_prometheus` (leitor) | Decisão: `cotacao.ptax_url` ganha um tipo próprio, conferido ao gravar a vigência pelo mesmo leitor que o adaptador usa: só `https`, host com nome (sem IP literal, sem `\`), sem `?` nem `#`. Como a semente não muda o tipo de parâmetro com vigência, a atualização o acerta pelo serviço das Regras |
| M14 | `DinheiroField::ptax` sem memória por requisição | `lib_prometheus`, `DinheiroField.php` | O "disponível" da PTAX se calcula uma vez por requisição |
| M15 | `PtaxField` deixa grupo vazio | `lib_prometheus`, `PtaxField.php` | Em registro existente, o campo não desenha nada (nem o grupo de controle) |
| M16 | Falha HTTP e tempo esgotado com a mesma mensagem | `lib_prometheus`, `PtaxDoBancoCentral.php` e idiomas | Duas mensagens: "O Banco Central não respondeu em 5 segundos" e "O Banco Central respondeu com erro; tente mais tarde". O boletim ilegível vira "resposta inválida", não "sem boletim" (revisão da 3.3, menor 2) |

### Acesso

| # | Item | Onde | O que muda |
| --- | --- | --- | --- |
| M17 | A busca da PTAX confere a ACL pelo componente, não pelo registro | `lib_prometheus`, `BuscaDaPtax::pode` | Decisão: fica no componente, porque os registros do Prometheus não têm ativo de ACL próprio e a consulta só devolve dado público do Banco Central. Corrige-se só o caso de Cotações: lá, a busca passa a exigir `prometheus.cotacao_criar` (o campo só aparece na cotação nova), e `core.edit` sozinho não libera |
| M18 | A lista da mesma raiz sem filtro de ACL | `com_prometheus_demandas` (bloco da empresa) e `com_prometheus_prospeccoes` (`daRaiz`) | A lista só aparece para quem consulta prospecções (`core.manage` nas Prospecções); para os outros, o bloco não a mostra. Hoje todo interno consulta todas: nada muda na tela, mas a regra fica no código |
| M19 | A ACL por transição do `com_workflow` é ignorada | `com_prometheus_prospeccoes`, `TarefasDoQuadro.php` | `core.execute.transition` passa a ser conferido no ativo da transição (`com_prometheus_prospeccoes.transition.<id>`), que herda do componente. Vale também para a transição automática da decisão (3C) |
| M20 | Quem concedeu uma dispensa e saiu dos grupos fica sem tela | `com_prometheus_regras`, `AcessoAsDispensas.php` | Decisão: a lista Dispensas abre também para quem tem dispensa ativa concedida por ele, que só vê e encerra as dele. Por quê: o caso de uso já aceita que ele encerre, e a tela é o único caminho |

### Código

| # | Item | Onde | O que muda |
| --- | --- | --- | --- |
| M21 | Duplicações | `com_prometheus_regras` (`services/provider.php`) e `tpl_prometheus_admin` (override do `mod_menu`) | `PessoasDaDispensaJoomla` registrado uma vez (`share`); `MenusHelper::loadPreset('prometheus')` carregado uma vez, fora do laço |
| M22 | N+1 em `daRaiz` | `com_prometheus_prospeccoes`, `ConsultaDasProspeccoes.php` | Uma consulta com o status junto; as empresas da raiz pedidas de uma vez ao serviço das Empresas. Junto, o docblock órfão da `identificacao()` volta ao lugar |
| M23 | Código da tag nova pode colidir com valor inativo | `com_prometheus_prospeccoes`, `TagsNovas.php` | Se o código achado tem outro rótulo, ganha sufixo (`_2`, `_3`…) até ficar livre (o `CodigoEstavel` só aceita `[a-z0-9_]`, por isso sublinhado e não hífen); se tem o mesmo rótulo e está inativo, a tag nova é recusada com a mensagem de valor inativo (não se reativa sozinho) |
| M24 | `temperatura.minimo_quente` sem limites no cadastro | `com_prometheus_regras` (tipo) e `com_prometheus_prospeccoes` (leitor) | A vigência só grava número de 0 a 99.999,999, o que a coluna da pontuação guarda. Cada fator das faixas de `temperatura.fator_tempo` fica entre 0 e 9,999, para a soma máxima caber na coluna (revisão da 3.7, menor 5). Tipo acertado na atualização, como no M13 |
| M25 | Régua repetida em dois lugares | `AvaliarTemperatura.php` e `AvaliacaoNaTela.php` | Um método só, na Aplicação, que lê os três parâmetros pela porta e monta a régua |
| M26 | Lógica de tela na `Extension` | `AvaliacaoNaTela.php` | Decisão: a conta sai para um caso de uso de consulta na Aplicação, que devolve um array pronto para a tela. A `Extension` só liga a visão a ele, sem instanciar adaptador nem rodar regra |
| M27 | Controlador lendo o repositório | `ProspeccaoController::antesDaSecao` | O `RegistrarApresentacao` oferece a foto de antes; o controlador não toca o repositório |
| M28 | Momento da avaliação regravado a cada Salvar | `RegistrarApresentacao` e `AvaliarTemperatura` | Recalcula ao completar o registro só quando ele passa de incompleto a completo; Salvar de campo opcional não regrava o momento |
| M29 | Dica da Q1 genérica | idiomas das Prospecções, `CAMPO_Q1_DICA` | Texto próprio sobre orçamento ou fonte de recurso, nos três idiomas |
| M30 | Resposta sem pontos por item | `com_prometheus_demandas`, `#__prometheus_demandas_resposta_item` | Cada item da resposta grava os pontos da opção escolhida em cada dimensão (aderência, área, natureza), copiados da versão. As respostas antigas ficam sem pontos e a tela diz "pontos não gravados" |
| M31 | O quadro escreve a URL das Demandas | `com_prometheus_prospeccoes`, `default_quadro.php` | O "Responder" do questionário vem das Demandas pelo evento `onPrometheusAbasDaFicha`, com a ACL delas. As Prospecções não escrevem mais a URL nem conferem a ACL das Demandas |

### Delegação e eventos

| # | Item | Onde | O que muda |
| --- | --- | --- | --- |
| M32 | Disputa com a resposta da delegação desfaz a gravação com "componente não respondeu" | `com_prometheus_delegacao`, `Redirecionar::depoisDaMudanca` | Relê a delegação aberta; se ela já não está aberta (alguém respondeu no meio), segue sem erro. Junto, o aviso de recusa do plugin deixa de duplicar a mensagem (revisão da 3.8, N-4) |
| M33 | Modo de falha de cada evento sem registro | `plg_system_prometheusficha`, `Ficha.php` | O docblock de cada evento repassado diz se a falha de quem ouve recusa a ação (fechado) ou segue sem o dado (aberto), e por quê |

O último ponto da PEN-214, o teste da atualização no integração contínua (CI), fica na tarefa 3.10, a partir do 1.2.0 (escolha 13).

## Regras de negócio

Regras alteradas por decisão do Bruno de 14/12/2026, já aplicadas no catálogo:

- **RN-02:** quem não tem colaborador ativo escolhe o Líder no registro (2B).
- **RN-60:** valores protegidos da decisão da Coordenação; só "Seguir com a prospecção" libera a Apresentação; os outros dois encerram como Não aderente (3C).
- **RN-39:** o requisito do encaminhamento na transição Triagem → Não aderente (3C).
- **RN-53:** visita e ambientes fora do on-line; resumo à empresa para sair da Apresentação (4C).
- **RN-71:** herança do grupo de dispensa (5A); a lista Dispensas para quem concedeu (M20).
- **RN-72:** na versão em Joomla, a ficha encerrada fica só leitura, menos Observações (6C).
- **RS-03:** a nota da versão em Joomla (1A).
- **RI-49:** posição de "Consultar" e "Novo" (7A).
- **RF-PRO-001:** a escolha do Líder (2B).
- **RF-APR-001:** visita, ambientes e resumo (4C).
- **RF-DEL-002:** "Designar" por linha (9B).
- **RF-DEL-008:** o cancelamento automático avisa o designado e grava o motivo (10A).
- **RF-PRO-010:** temperatura respondida só pelo Líder (8C).

Escolhas do agente acima (1 a 11): o Bruno confirmou na verificação de 15/12/2026 o status final Não aderente, a seção Observações editável na ficha encerrada, a decisão que encerra independente do questionário, o colaborador inativo tratado como sem colaborador e o sufixo `_2` da tag; as demais seguem como escritas. Nova pendência para a rodada 3b: PEN-215.

## Mockups

Versão 9 do mockup da rodada 3a, no mesmo arquivo: `docs/especificacoes/mockups/2026-12-11-entrada-3a.html`. Telas novas ou mudadas:

- cabeçalho com a contagem da sessão (todas as telas) e o menu do usuário com os dois prazos;
- Registrar demanda sem colaborador;
- ficha com o cabeçalho "Razão social (SIGLA) · UF" e o quadro com a linha de explicação (já estavam no mockup aprovado);
- ficha na Apresentação com "Resumo enviado à empresa";
- janela Registrar a apresentação com a visita obrigatória;
- janela da Triagem com "Encaminhar ou coexecutar", o aviso e a recusa;
- janela Dispensar e a dispensa recusada com o motivo preservado;
- janela Pessoas com o Líder só leitura;
- janela Temperatura para o Líder e para os outros;
- ficha encerrada, só leitura, com Observações editável, e a janela Observações;
- Delegar a condução com "Designar", e a recusa sem justificativa;
- e-mail do cancelamento automático.

Aguardam a aprovação do Bruno, junto com esta especificação.

## Critérios de aceite

- [ ] `RS-03`: quando alguém digita num formulário sem clicar por mais tempo que o da sessão, então a sessão não vence, e o cabeçalho mostra "N min" reiniciando a cada digitação; o limite do dia não se renova por isso.
- [ ] `RS-03`: quando o limite do dia está mais perto que a inatividade, então a pílula mostra o tempo até ele, e o texto dela diz "Limite de hoje às HH:MM".
- [ ] `RF-PRO-001`: quando uma conta sem colaborador ativo registra uma demanda, então ela escolhe o Líder entre os aptos a conduzir, e o escolhido aparece como Líder na ficha; a conta com colaborador não vê o campo, e um Líder forjado no POST é recusado.
- [ ] `RN-60`: quando a Coordenação grava "Fora do perfil" na Triagem, então a prospecção vai para Não aderente, com a linha no Histórico em nome dela, e a ficha fica só leitura; com "Seguir com a prospecção", a pendência da decisão some e a prospecção continua na Triagem.
- [ ] `RN-39`: quando a Coordenação grava "Encaminhar ou coexecutar" com a justificativa vazia, então a gravação é recusada com "Encaminhamento registrado na justificativa da aderência → Ir", e a decisão digitada volta na janela; com a justificativa, a prospecção vai para Não aderente.
- [ ] `RD-19`: quando o Administrador abre o domínio "decisão da Coordenação", então os três valores estão protegidos.
- [ ] `RN-53`: quando a apresentação é "Na empresa" sem a data da visita ou sem os ambientes, então "Apresentação ou visita registrada" continua pendente; "on-line" não os exige.
- [ ] `RN-53`: quando falta a data do resumo à empresa, então "Mudar para Demanda(s) Identificada(s)" é recusado, com "Resumo enviado à empresa → Ir".
- [ ] `RN-72`: quando a prospecção está em Não aderente ou Desistência, então a ficha mostra "Prospecção encerrada…", nenhuma seção tem "Editar" menos Observações, e a gravação de outra seção pela URL direta é recusada; Observações grava, com auditoria.
- [ ] `RF-PRO-010`: quando quem não é o Líder abre a janela Temperatura, então ela é só leitura e o POST da seção é recusado; o Líder vê "Responder às questões" e grava.
- [ ] `RF-DEL-002`: quando a Coordenação clica em "Designar" na linha do sugerido, então a delegação é feita sem justificativa; numa linha "Exige justificativa", sem a justificativa, a recusa leva ao campo com "→ Ir" e mantém o que foi digitado.
- [ ] `RF-DEL-008`: quando a prospecção com delegação pendente é encerrada, então a delegação aparece cancelada com "Cancelada pelo sistema: a prospecção foi encerrada como <status>", e o designado recebe o e-mail no idioma dele (Mailpit).
- [ ] `RF-DEL-009`: quando a área principal muda com uma sugestão de redirecionamento aberta, então a sugestão se fecha com o motivo automático, sem e-mail.
- [ ] `RF-PRO-014` (11A): quando a ficha abre, então o cabeçalho mostra "Razão social (SIGLA) · UF", e cada pendência e cada feito do quadro tem a linha de explicação.
- [ ] `RN-71` (11A): quando alguém abre "Dispensar", então o título traz o nome do requisito e o texto diz até quando vale; quando a dispensa é recusada, o motivo digitado volta na janela; o mesmo na mudança como exceção.
- [ ] `RF-PRO-013` (11A): quando "Preencher" abre Pessoas, então o Líder aparece só leitura no alto.
- [ ] `RN-71` (M20): quando quem concedeu uma dispensa sai de todos os grupos de dispensa, então ainda abre a lista Dispensas, vê só as dele e as encerra.
- [ ] `RI-06` (M1 a M3): quando se ordena Empresas por UF, Parâmetros por Valor e Contatos por Empresas, então a ordem segue o texto exibido (rótulo, número, razão social).
- [ ] `RD-16` (M13, M16, M17): quando o Administrador grava `cotacao.ptax_url` com `http://` ou um IP, então a vigência é recusada; a PTAX fora do ar e a resposta com erro dão mensagens diferentes; em Cotações, sem `prometheus.cotacao_criar`, a busca é recusada.
- [ ] `RF-PRO-012` (M19): quando o Administrador nega a uma pessoa uma transição no `com_workflow`, então ela não a executa, nem pela decisão da Coordenação.
- [ ] `RR-03`: quando o pacote 1.2.1 é instalado na AL_XAVIER sobre o 1.2.0, então a comparação do núcleo não acha diferença, os dados da verificação da 3a ficam, e os valores da decisão da Coordenação e os tipos de `cotacao.ptax_url` e `temperatura.minimo_quente` aparecem acertados.
