# RF-EXT. Sistemas externos sem integração

Capacidade nova da 4.4ah. Origem: [especificação da 4.4ah](../../especificacoes/2026-11-28-sistemas-externos-sem-integracao.md), seção 4. O sistema não fala com o Forms, a planilha ou o csv da casa (RX-12): monta a página de apoio e o arquivo a partir do cadastro, e a pessoa preenche e envia no destino. Componentes da ACL: `sistema_externo` e `pedido_a_empresa_modelo` (só o Administrador gerencia; todos os internos consultam) e `pedido_a_empresa`. Domínios protegidos: `tipo_de_sistema_externo` e `tipo_de_resposta_externa` (RD-19).

### RF-EXT-001

- **Enunciado:** O Administrador deve poder cadastrar, inativar e reativar sistemas externos: nome, tipo (Formulário on-line, Planilha xlsx ou Arquivo csv), link https (exigido no formulário on-line), instruções, onde aparece (um dos pontos de uso que o sistema oferece), o efeito ao marcar enviado (um dos que o ponto de uso oferece, ou nenhum) e a lista ordenada de perguntas.
- **Origem:** especificação 4.4ah, seção 4
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenários abaixo
- **Situação:** Implementado, aguardando a verificação humana
- **Depende de:** —

Cenário: formulário on-line sem link https
  Dado o Administrador na ficha de um sistema externo do tipo Formulário on-line
  Quando grava sem link, ou com um link que não é https
  Então o sistema recusa e diz o campo

Cenário: inativar e reativar
  Dado um sistema externo ativo
  Quando o Administrador o inativa com motivo
  Então ele deixa de aparecer na aba NDA e nos passos, e a reativação o devolve, ambas com auditoria

### RF-EXT-002

- **Enunciado:** Cada pergunta do sistema externo tem rótulo (como no destino), tipo de resposta (texto, texto longo, escolha, data, documento) e uma origem: um campo do catálogo do ponto de uso, um texto fixo, um texto montado com campos do catálogo, os documentos de uma subpasta ou "preencher à mão" (com orientação). Pode ter o identificador da pergunta no destino, para o link pré-preenchido.
- **Origem:** especificação 4.4ah, seção 4
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenários abaixo
- **Situação:** Implementado, aguardando a verificação humana
- **Depende de:** RF-EXT-001

Cenário: origem sem dado
  Dado uma pergunta com origem de campo do catálogo cujo valor está vazio na prospecção
  Quando a página de apoio é aberta
  Então a resposta aparece como "[sem dado: <campo>]", a pergunta fica marcada e o link leva ao campo que a preenche

Cenário: texto montado
  Dado uma pergunta com o texto "Prospecção {prospeccao.codigo} · {empresa.razao_social}"
  Quando a página de apoio é aberta
  Então os campos entram com os valores da prospecção, sem HH, Risco de P&D, custo por natureza ou dado de signatário

### RF-EXT-003

- **Enunciado:** Quem pode atualizar o registro do ponto de uso deve poder abrir a página de apoio do sistema externo, com cada pergunta na ordem do destino, a resposta montada, "Copiar" em cada resposta de texto, "Baixar" em cada documento, e "Abrir <nome> em outra aba". Resposta sem dado aparece como "sem dado no sistema", com o lugar onde se preenche.
- **Origem:** especificação 4.4ah, seção 4
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenários abaixo
- **Situação:** Implementado, aguardando a verificação humana
- **Depende de:** RF-EXT-001, RF-EXT-002

Cenário: copiar e baixar
  Dado uma pessoa com `prospeccao.atualizar` sobre a prospecção
  Quando abre a página de apoio pela aba NDA
  Então vê cada pergunta na ordem do destino com a resposta pronta, "Copiar" nas respostas de texto, "Baixar" nos documentos e "Abrir <nome> em outra aba"

Cenário: sem acesso à 08_Restrito
  Dado uma pessoa sem `arquivo_restrito.consultar`
  Quando abre a página cuja pergunta lista a 08_Restrito
  Então não vê os arquivos nem a contagem, e o download direto devolve 404

### RF-EXT-004

- **Enunciado:** Se o sistema externo é um formulário on-line com o pré-preenchimento marcado e as perguntas têm o identificador, o "Abrir" leva as respostas de texto e escolha no endereço; sem isso, abre o link puro.
- **Origem:** especificação 4.4ah, seção 4
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenários abaixo
- **Situação:** Implementado, aguardando a verificação humana
- **Depende de:** RF-EXT-003

Cenário: pré-preenchimento ligado
  Dado um formulário on-line com o pré-preenchimento marcado e perguntas com identificador
  Quando a pessoa usa "Abrir"
  Então o endereço leva as respostas de texto e escolha (até 2.000 caracteres no total)

Cenário: sem pré-preenchimento
  Dado o pré-preenchimento desligado, como no Forms do NIT
  Quando a pessoa usa "Abrir"
  Então abre o link puro

### RF-EXT-005

- **Enunciado:** Se o sistema externo é uma planilha xlsx ou um arquivo csv, a página de apoio também oferece "Baixar o arquivo": uma linha de cabeçalho com os rótulos, na ordem, e uma linha com as respostas de texto.
- **Origem:** especificação 4.4ah, seção 4
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenários abaixo
- **Situação:** Implementado, aguardando a verificação humana
- **Depende de:** RF-EXT-003

Cenário: baixar o arquivo
  Dado um sistema externo do tipo Planilha xlsx ou Arquivo csv
  Quando a pessoa usa "Baixar o arquivo"
  Então recebe uma linha de cabeçalho com os rótulos na ordem e uma linha com as respostas de texto, sem gravar nada

### RF-EXT-006

- **Enunciado:** "Marcar como enviado" grava quem, quando e qual sistema externo, no histórico do registro, com auditoria. O ponto de uso pode ter um efeito próprio ao marcar (no NDA, seção 6).
- **Origem:** especificação 4.4ah, seção 4
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenários abaixo
- **Situação:** Implementado, aguardando a verificação humana
- **Depende de:** RF-EXT-003

Cenário: abertura do NDA
  Dado uma prospecção ativa, sem NDA ativo, e o sistema externo da abertura (PA2.1)
  Quando a pessoa confirma "Marcar como enviado"
  Então o histórico grava quem, quando e qual sistema, a auditoria registra e o NDA nasce "Solicitado" com a data de hoje, na mesma transação

Cenário: sistema sem efeito
  Dado o sistema do envio da minuta (PA2.3)
  Quando a pessoa marca como enviado
  Então só o envio é registrado, e o NDA não muda

### RF-EXT-007

- **Enunciado:** O Administrador deve poder cadastrar modelos de pedido à empresa: nome, ponto de uso, instruções à empresa e itens ordenados: dado da Empresa (um campo que o cadastro já tem: razão social, nome fantasia, CNPJ), texto livre (por exemplo, tipo de sociedade e endereço completo), documento (com a subpasta sugerida) ou pessoas (nome completo, CPF ou passaporte, cargo e e-mail, com o papel: representante legal ou testemunha).
- **Origem:** especificação 4.4ah, seção 4
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenários abaixo
- **Situação:** Implementado, aguardando a verificação humana
- **Depende de:** RF-EXT-001

Cenário: modelo com os quatro tipos de item
  Dado o Administrador na ficha de um modelo de pedido
  Quando cadastra itens de dado da Empresa, texto livre, documento (com a subpasta sugerida) e pessoas (com o papel)
  Então o modelo guarda os itens na ordem, e a semente "Dados para o NDA" já traz os itens do manual

### RF-EXT-008

- **Enunciado:** Quem atualiza a prospecção deve poder abrir um pedido à empresa a partir de um modelo, na prospecção que tem convite ativo no portal (RF-POR-001), com prazo até a maior data limite entre os convites ativos. O prazo do pedido vivo (aberto, recebido ou em revisão) acompanha a prorrogação do convite: é sempre a maior data limite dos convites ativos da prospecção; sem convite ativo, fica o da abertura. O modelo de e-mail do ponto de uso ganha o link do portal.
- **Origem:** especificação 4.4ah, seção 4
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenários abaixo
- **Situação:** Implementado, aguardando a verificação humana
- **Depende de:** RF-EXT-007, RF-POR-001

Cenário: abrir o pedido
  Dado uma prospecção ativa com convite ativo no portal e o bloqueio de edição de quem atualiza
  Quando a pessoa confirma "Pedir à empresa" com um modelo
  Então o pedido abre com prazo até a maior data limite dos convites ativos, o do mesmo modelo anterior ainda sem envio se encerra e o E-09 sai com o link do portal

Cenário: o convite é prorrogado
  Dado um pedido aberto e o convite ativo da prospecção prorrogado para uma data limite maior
  Quando a equipe ou o convidado abre o pedido
  Então o prazo do pedido é a nova data limite, e o convidado envia até ela

Cenário: o anterior tem envio por revisar
  Dado um pedido do mesmo modelo recebido ou em revisão na prospecção
  Quando a pessoa tenta abrir outro pedido desse modelo
  Então o sistema recusa e pede a conclusão da revisão do anterior antes, e o envio dele não fica sem revisão

Cenário: sem convite ativo
  Dado uma prospecção sem convite ativo
  Quando a pessoa tenta abrir o pedido
  Então o sistema recusa

Cenário: a prospecção fica sem convite ativo
  Dado um pedido ainda sem envio (aberto) numa prospecção que ficou sem convite ativo
  Quando a rotina diária roda
  Então o pedido se encerra; o pedido já enviado (recebido ou em revisão) segue revisável pela equipe

### RF-EXT-009

- **Enunciado:** Todo convidado ativo da prospecção deve ver no portal o pedido em aberto, preencher os dados, anexar os documentos (tipos e tamanho da RF-SHP-003) e enviar até o prazo. Enquanto a equipe não começar a revisão, pode enviar de novo, e o novo envio substitui o anterior. Depois do prazo, ou com a revisão começada, só lê. O portal não guarda rascunho: o que não foi enviado fica só na tela.
- **Origem:** especificação 4.4ah, seção 4
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenários abaixo
- **Situação:** Implementado, aguardando a verificação humana
- **Depende de:** RF-EXT-008

Cenário: envio pelo convidado
  Dado um convidado ativo, dentro do prazo, com o pedido aberto
  Quando preenche os campos, anexa os documentos e usa "Enviar ao ISI SVP"
  Então o envio fica completo, o anterior é descartado e o portal mostra "Recebido em"

Cenário: convite cancelado, de outra prospecção ou prazo vencido
  Dado um convidado nessa situação
  Quando tenta abrir ou enviar o pedido
  Então o sistema recusa como se o pedido não existisse

Cenário: dado inválido
  Dado um CPF inválido, passaporte com letras, e-mail malformado, mais de 20 pessoas, ou 0 num item obrigatório
  Quando o convidado envia
  Então a mensagem diz o campo e a pessoa pela posição, nunca o valor

### RF-EXT-010

- **Enunciado:** O envio da empresa fica no próprio pedido, fora dos arquivos da prospecção, até a revisão; a revisão só se conclui com o csv das pessoas e os documentos destinados à 08_Restrito guardados nela (RF-EXT-011). Os itens "pessoas" nunca viram campo: o sistema gera com eles um documento (csv), guardado no pedido com a regra da 08_Restrito (RN-51).
- **Origem:** especificação 4.4ah, seção 4
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenários abaixo
- **Situação:** Implementado, aguardando a verificação humana
- **Depende de:** RF-EXT-009, RN-51

Cenário: o envio não toca a prospecção
  Dado um envio do convidado
  Quando ele é recebido
  Então os arquivos ficam na área do pedido, fora das subpastas da prospecção, e as pessoas só no csv, nunca em tabela, auditoria ou log (a auditoria guarda a quantidade)

### RF-EXT-011

- **Enunciado:** Na revisão, a equipe vê, para cada dado da Empresa, o valor atual e o enviado, e aplica cada um ao cadastro; e leva cada documento à subpasta (a sugerida ou outra), com o nome da convenção; o csv das pessoas só vai à 08_Restrito. Tudo com o bloqueio de edição de quem revisa e a auditoria de sempre. Nada muda o cadastro nem os arquivos sem essa revisão. A conclusão é recusada enquanto o csv das pessoas, se houver, e os documentos que o modelo manda à 08_Restrito não estiverem guardados nela (então, com item restrito, quem conclui precisa de `arquivo_restrito` para guardá-los): depois da conclusão, nada com dado pessoal fica só no armazém do pedido. Ao concluir, o pedido fica "revisado", e o quadro do pedido na prospecção oferece "Ver o que chegou", a mesma tela só para leitura. O documento guardado compartilha o conteúdo do armazém com o pedido: a exclusão definitiva do arquivo da prospecção é recusada (`ExclusaoComDependencias`) enquanto um pedido o referencia.
- **Origem:** especificação 4.4ah, seção 4
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenários abaixo
- **Situação:** Implementado, aguardando a verificação humana
- **Depende de:** RF-EXT-010

Cenário: aplicar dado e guardar documento
  Dado um pedido recebido e a pessoa que revisa com o bloqueio de edição
  Quando aplica o dado da Empresa e guarda o documento na subpasta
  Então o cadastro e os arquivos mudam pelos casos de uso de cada um, com a auditoria, e o pedido passa a "Em revisão"

Cenário: csv das pessoas
  Dado o csv das pessoas
  Quando a pessoa tenta guardá-lo fora da 08_Restrito ou sem `arquivo_restrito`
  Então o sistema recusa

Cenário: concluir com dado pessoal por guardar
  Dado o csv das pessoas ou um documento destinado à 08_Restrito ainda não guardado
  Quando a pessoa conclui a revisão
  Então o sistema recusa e diz que é preciso guardá-los na 08_Restrito antes

Cenário: concluir
  Dado o csv das pessoas e os documentos destinados à 08_Restrito guardados nela
  Quando a pessoa conclui a revisão
  Então o pedido fica "Revisado", não aceita mais gravações e o quadro do pedido mostra "Ver o que chegou", só para leitura

Cenário: excluir o arquivo guardado
  Dado um arquivo da prospecção guardado a partir do envio de um pedido à empresa
  Quando o Administrador tenta a exclusão definitiva dele
  Então o sistema recusa e mostra "Pedidos à empresa" como dependência

### RF-EXT-012

- **Enunciado:** O Líder é avisado (alerta interno) quando a empresa envia o pedido, como no feedback do portal (RF-POR-005), e volta a ser avisado pela rotina diária quando já se passaram `pedido_a_empresa.lembrete_dias` dias (padrão 7) desde o envio mais recente da prospecção ou desde o último lembrete, enquanto o pedido estiver recebido ou em revisão.
- **Origem:** especificação 4.4ah, seção 4
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenários abaixo
- **Situação:** Implementado, aguardando a verificação humana
- **Depende de:** RF-EXT-009, RF-POR-005

Cenário: aviso ao Líder
  Dado um convidado que envia o pedido
  Quando o envio completa
  Então o Líder recebe o alerta `pedido_a_empresa.recebido` (um por prospecção e dia), e a falha do aviso não desfaz o envio

Cenário: envio sem revisão
  Dado um pedido recebido ou em revisão, com `pedido_a_empresa.lembrete_dias` dias ou mais desde o envio ou desde o último lembrete
  Quando a rotina diária roda (um dia em que ela não rodou não perde o lembrete: ele sai na execução seguinte)
  Então o Líder recebe o alerta `pedido_a_empresa.sem_revisao` (um por prospecção e dia); o revisado e o encerrado não lembram
