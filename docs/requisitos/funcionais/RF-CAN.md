# RF-CAN. Canvas de Levantamento (D-04)

Capacidade nova da 4.4u. Origem: [especificação da 4.4u](../../especificacoes/2026-11-14-ficha-guiada-e-canvas.md), seção 2, aprovada pelo Bruno em 14/11; [D-04](../../processo/09-modelos-de-documento/D-04.md#d-04-canvas-de-levantamento-da-demanda); RN-54 e RN-80. O componente é `canvas` e segue a ACL da prospecção: quem consulta a prospecção lê o Canvas, e quem a atualiza grava, no mesmo escopo.

### RF-CAN-001 Canvas da prospecção

- **Enunciado (EARS):** O sistema deve manter, por prospecção, um Canvas com os 7 blocos e os itens do D-04, e cada item com o texto, a marca "premissa" e a fonte, código do domínio `canvas_fonte` (RD-19).
- **Origem:** especificação 4.4u, 2.1.1, 2.1.2 e 2.1.7; D-04, regra 1
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenários abaixo
- **Situação:** Implementado (tarefa 4.4u-1: catálogo, tabelas e casos de uso; tarefa 4.4u-2: a aba Canvas com o quadro; tarefa 4.4u-3: a edição em "Preencher em reunião"), aguardando a verificação humana
- **Depende de:** RF-PRO-001
- **Notas:** a estrutura (blocos e itens, com códigos estáveis como `contexto.publico_alvo`) fica no domínio; os rótulos e as dicas ficam nos termos `canvas.*`, editáveis em Termos e idiomas. Cada item dos blocos 1, 2, 3, 4, 5 e 7 tem de 1 a 3 perguntas de apoio à empresa (4.4aa §2.2.2, tarefa 4.4aa-3): o catálogo do domínio diz quantas, e o texto é o termo `canvas.item.<bloco>.<item>.pergunta.<n>`, nos três idiomas, editável em Termos e idiomas. Elas aparecem acima do campo, numa faixa com a borda da cor primária (`PerguntaDeApoio`), e o campo as recebe no `aria-describedby`; o roteiro por bloco ("Perguntas para a empresa neste bloco") saiu, e as perguntas dele passaram para os itens. O bloco 6 vem da seção Pessoas e não tem perguntas. Na prospecção inativa ou em status final, o Canvas é só leitura (RD-10, RN-72). A fonte se escolhe no domínio `canvas_fonte` (4.4aa §2.2.3, tarefa 4.4aa-2): Dito pela empresa em reunião, Documento da empresa, E-mail da empresa, Sugestão da empresa no portal (`sugestao_no_portal`, protegido), Estimativa da equipe do instituto e Fonte pública (pesquisa, norma, edital); a gravação aceita só o código ativo do domínio ou o que o item já guarda (RD-10). A fonte em texto livre de antes foi apagada pela migração 0124, no item e na cópia das versões (dados fictícios). A versão guarda o código; o quadro, a versão e o D-04 mostram o rótulo.

Cenário: item gravado com a marca e a fonte
  Dado uma prospecção ativa em Triagem, com o bloqueio de edição do Líder
  Quando o Líder grava o público-alvo com a marca "premissa" e a fonte "Documento da empresa"
  Então o item fica gravado com o texto, a marca e a fonte
  E a auditoria registra o antes e o depois

Cenário: prospecção em status final
  Dado uma prospecção em status final
  Quando alguém tenta gravar um item do Canvas
  Então o sistema recusa, porque o Canvas é só leitura

### RF-CAN-002 Abertura dos blocos e quadro

- **Enunciado (EARS):** Enquanto o NDA da prospecção não estiver assinado, o sistema deve mostrar os blocos 3, 5 e 7 só para leitura e recusar a gravação neles; os blocos 1, 2, 4 e 6 abrem desde a Triagem.
- **Origem:** especificação 4.4u, 2.1.4 a 2.1.6; RN-80; D-04, regra 3
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenário abaixo
- **Situação:** Implementado (tarefa 4.4u-1: a regra de abertura na gravação; tarefa 4.4u-2: o quadro na aba Canvas, com os blocos 3, 5 e 7 tracejados sem o NDA), aguardando a verificação humana
- **Depende de:** RF-CAN-001, RF-NDA-002
- **Notas:** a justificativa de bloco em branco (RN-54) se grava em qualquer bloco aberto.

Cenário: bloco sob NDA
  Dado uma prospecção sem NDA assinado
  Quando o Líder tenta gravar um item do bloco 5
  Então o sistema recusa e diz que o bloco abre com o NDA assinado

### RF-CAN-003 Preencher em reunião

- **Enunciado (EARS):** Quando o usuário preencher o Canvas em reunião, o sistema deve gravar cada item ao sair do campo, com o bloqueio de edição da prospecção e a auditoria do antes e do depois.
- **Origem:** especificação 4.4u, 2.2; RF-BAS-003 a 007
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenário abaixo
- **Situação:** Implementado (tarefas 4.4u-1 e 4.4u-3), aguardando a verificação humana
- **Depende de:** RF-CAN-001
- **Notas:** "Preencher em reunião" abre a janela flutuante do padrão (`PassosEmJanela`), maximizada abaixo do cabeçalho da página, com mover, minimizar, restaurar e fechar, um bloco por vez; o título é "Canvas · <bloco> · <prospecção>" e, no cabeçalho, "Ver o Canvas inteiro" fecha a janela (no celular, o título é só o bloco, sem "Mover" e sem o link); a janela pega o bloqueio ao abrir, o renova enquanto está aberta e o solta ao fechar, depois da última gravação. A gravação recusada (rede, reserva perdida) fica pendente: o pé mostra "Não gravado" com "Tentar de novo", tomar a reserva de volta e fechar a reenviam; se ainda falhar, a janela fica aberta com o aviso, e só fechar de novo descarta o texto.

Cenário: gravação sem o bloqueio
  Dado que outra pessoa edita a prospecção
  Quando o usuário tenta gravar um item do Canvas
  Então o sistema recusa e diz quem edita e desde quando

### RF-CAN-004 Bloco 6 e Pessoas

- **Enunciado (EARS):** O sistema deve mostrar no bloco 6 as pessoas da seção Pessoas da prospecção, com o ponto focal, o papel na empresa e a disponibilidade, e aceitar um complemento em texto, sem cadastro duplo.
- **Origem:** especificação 4.4u, 2.3
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenário abaixo
- **Situação:** Implementado (tarefa 4.4u-1: o complemento do bloco 6; tarefa 4.4u-4: o papel e a disponibilidade em Pessoas e o bloco 6 com as pessoas e o link "Alterar em Pessoas", que abre a janela da seção Pessoas da ficha desde a tarefa 4.4u-7), aguardando a verificação humana
- **Depende de:** RF-CAN-001
- **Notas:** o papel é o domínio novo `papel_na_empresa` (TI, Segurança, Marketing, Jurídico e Signatário).

Cenário: complemento fora do bloco 6
  Dado uma prospecção ativa, com o bloqueio do Líder
  Quando o Líder tenta gravar um complemento no bloco 2
  Então o sistema recusa, porque só o bloco 6 tem complemento

### RF-CAN-005 Versões do Canvas

- **Enunciado (EARS):** Quando o usuário fechar uma versão, o sistema deve gravar a versão seguinte com a data, a reunião, os participantes, quem fechou e a cópia de todos os itens, das marcas, das fontes e dos blocos, que não muda depois.
- **Origem:** especificação 4.4u, 2.4; D-04, regra 2
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenário abaixo
- **Situação:** Implementado (tarefa 4.4u-1: a tabela `canvas_versao`; tarefa 4.4u-5: "Fechar versão", "Versões" e o D-04), aguardando a verificação humana
- **Depende de:** RF-CAN-001, RF-DOC
- **Notas:** a opção "Gerar o documento do Canvas desta versão e guardar em Documentos" (o D-04, sem o código à vista, PEN-146; só para quem gera documentos na prospecção); a versão do documento fica em Documentos da prospecção e ligada à versão do Canvas. A versão e o D-04 gravam na mesma transação: se um falha, nenhum vale. A versão guarda também as pessoas do bloco 6 (a referência ao colaborador ou ao contato, sem o nome, que se resolve na leitura com a ACL de quem lê) e se cada bloco estava aberto ou sob NDA.

Cenário: segunda versão
  Dado uma prospecção com a versão v1 fechada
  Quando o Líder fecha a versão da reunião seguinte
  Então o sistema grava a v2, e a v1 continua como estava

### RF-CAN-006 Canvas completo calculado

- **Enunciado (EARS):** O sistema deve calcular o "Canvas completo" (C18) como "sim" quando cada bloco tem todos os itens preenchidos ou a justificativa de bloco em branco, e usar esse cálculo no requisito da etapa 3.
- **Origem:** especificação 4.4u, 2.5; RN-54, RN-71, RD-11
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenário abaixo
- **Situação:** Implementado (tarefas 4.4u-1 e 4.4u-6), aguardando a verificação humana
- **Depende de:** RF-CAN-001, RF-PRO-003
- **Notas:** no bloco 6, que não tem itens, conta como preenchido ter pessoas na seção Pessoas ou o complemento. O C18 não tem coluna nem campo no formulário: a ficha (Solução técnica) mostra o cálculo, e o link externo do Canvas (C15) saiu (resposta 8B). No relatório de qualidade (RD-11), "Canvas sem conteúdo" é nenhum item preenchido. Em Avaliar temperatura, a questão do escopo (Q6 da D-28) mostra o resumo do Canvas e "Ver o Canvas", em janela; sem conteúdo, o aviso e o link para a aba Canvas (achado 24).

Cenário: bloco em branco com justificativa
  Dado um Canvas com os blocos 1 a 6 preenchidos e o bloco 7 vazio com a justificativa
  Quando a ficha calcula o Canvas completo
  Então o resultado é "sim"

### RF-CAN-007 Revisão pela empresa no portal

- **Enunciado (EARS):** Quando o usuário enviar o Canvas à empresa para revisão, o sistema deve registrar o convite ativo, os blocos liberados entre os abertos e o prazo, e mostrar ao convidado no portal só esses blocos, para sugestões, até o prazo.
- **Origem:** especificação 4.4u, 2.6; RF-POR-001; RN-18
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenário abaixo
- **Situação:** Implementado (tarefas 4.4u-1 e 4.4u-8), aguardando a verificação humana
- **Depende de:** RF-CAN-002, RF-POR-001
- **Notas:** o que vai ao portal passa pelo filtro único da RN-18; cada visualização e cada envio vão para a auditoria. O convite é o do portal (RF-POR-001) e o prazo vai de hoje até a data limite dele; vale o pedido mais recente do convite (o novo substitui o anterior) e ele termina no prazo. O convidado vê o texto em vigor e "a confirmar" no lugar de "premissa", sem a fonte, e, no prazo, as perguntas de apoio do item (RF-CAN-001) acima do campo da sugestão (4.4aa §2.2.2); no bloco 6, o complemento, sem as pessoas, e a justificativa de bloco em branco não aparece (PEN-145). Depois do prazo do pedido, só leitura; com o convite encerrado, o portal fecha (RS-06a). O e-mail do convite, opcional, é o link de acesso do portal (RF-POR-008).

Cenário: depois do prazo
  Dado um pedido de revisão com o prazo vencido
  Quando o convidado abre o Canvas no portal
  Então ele só lê, sem campo de sugestão

### RF-CAN-008 Sugestões da empresa

- **Enunciado (EARS):** Quando a empresa enviar sugestões, o sistema deve mostrá-las sob cada item da aba Canvas e permitir aceitar, corrigir e aceitar ou recusar cada uma, com o bloqueio de edição da prospecção, guardando quem decidiu e quando.
- **Origem:** especificação 4.4u, 2.6 e 2.7
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenário abaixo
- **Situação:** Implementado (tarefas 4.4u-1, 4.4u-8 e 4.4u-9), aguardando a verificação humana
- **Depende de:** RF-CAN-007
- **Notas:** a sugestão nasce rascunho, fica pendente ao ser enviada e é decidida; nunca se apaga. O rascunho é um por pedido, contato e item, e grava ao sair do campo; "Enviar as sugestões" torna pendentes os que têm texto; o item com a sugestão enviada fica só leitura no portal ("Sua sugestão", "enviada") e não recebe outra no mesmo pedido até a decisão. No bloco 6, o item da sugestão é o complemento (`stakeholders.complemento`), com o limite do complemento (2.000 caracteres; nos itens, 4.000). No portal, trocar de vista espera o rascunho no ar e reenvia o recusado; o recusado mostra "Não gravado" com "Tentar de novo". Na aba Canvas, o aviso diz, por contato, quem mandou, quantas estão pendentes e quando; cada pendente aparece sob o item (o item ainda vazio aparece com "Ainda sem texto."), e duas no mesmo item aparecem as duas: decidir uma não decide a outra. "Aceitar" e "Recusar" tomam a reserva da prospecção só durante a decisão (outra pessoa editando: recusado, com quem edita); "Aceitar" grava o texto da empresa como uma gravação normal do item (a premissa fica, e a fonte passa a `sugestao_no_portal`, "Sugestão da empresa no portal"), e no bloco 6 grava o complemento. "Corrigir e aceitar" abre o item na janela da reunião, que reserva a prospecção, já com o texto da empresa e a fonte fixa, só leitura, em "Sugestão da empresa no portal", que toda gravação da correção grava: a primeira gravação do texto ajustado (ao sair do campo) decide a sugestão como corrigida, e as seguintes na mesma janela são gravações normais; fechar sem gravar não decide nada. A decisão trava a sugestão e só a pendente se decide: a segunda decisão é recusada ("já foi decidida"). Cada decisão grava quem e quando e vai para a auditoria (`sugestao_aceita`, `sugestao_corrigida` ou `sugestao_recusada`), além da auditoria da gravação do item. Na prospecção inativa ou em status final, as sugestões aparecem sem as ações.

Cenário: aceitar a sugestão
  Dado uma sugestão pendente no item "Prazo"
  Quando o Líder, com o bloqueio, a aceita
  Então o texto da empresa passa a valer no item
  E a sugestão guarda quem decidiu e quando

Cenário: decidir duas vezes
  Dado uma sugestão aberta em duas abas
  Quando ela é recusada na primeira e aceita na segunda
  Então a segunda decisão é recusada e o item não muda
