# Registro de decisão de arquitetura (ADR) 0017: decisões da entrega 3 (Entrada)

Data: 2026-12-11 · Situação: Aceito · Decidido por: Bruno Xavier (entrevista de 05/12/2026, resposta "1A 2B 3B 4A 5B 6B 7B 8A")

## Contexto

A entrega 3 põe de pé a primeira prospecção de ponta a ponta: o registro da demanda, o questionário de qualificação, a ficha, o status pelo `com_workflow` e a delegação. Antes da especificação, ficaram em aberto oito pontos. Uns eram de tamanho e ordem. Outros tinham pendência aberta: a dispensa de requisito (PEN-204), o aviso de sessão (PEN-203) e a cotação pela PTAX (RD-16, fora da entrega 1).

## Decisão

1. **A entrega vai em duas rodadas (1A).** A rodada 3a cobre a Triagem e a Apresentação: demandas, questionário, ficha, workflow e delegação da condução, mais a dispensa, a PTAX e o aviso de sessão. A rodada 3b cobre as etapas 3 a 7: solução técnica, comercial, trilha simplificada, encerramento, handoff e delegação da execução. Cada rodada tem mockups, especificação, plano, pacote, instalação e verificação próprios. Pacote da 3a: 1.2.0.
2. **Edição da ficha por seção (2B).** A ficha é só leitura. O "Editar" (ou o "Preencher" do quadro) abre a página de edição só com os campos daquela seção, no ciclo nativo `AdminModel → Table`, com o bloqueio de edição e a validação da prospecção inteira, dentro da janela nativa do Joomla (ADR 0016).
3. **Aviso de delegação por e-mail (3B).** O aviso aparece na lista "Minhas delegações" e sai por e-mail, por modelos do `com_mails` nativo nos três idiomas, editáveis pelo Administrador sem código, no idioma de quem recebe. Há modelos para a delegação, a recusa e o cancelamento.
4. **Semente do questionário (4A).** O pacote publica a versão 2 do questionário com as 16 perguntas da versão congelada (`src/componentes/questionario/semente.ts`), e não com as edições feitas no banco da homologação.
5. **Dispensa de requisito (5B, fecha a PEN-204).** A dispensa vale para uma prospecção e um requisito. Quem concede é alguém do grupo de dispensa do requisito (`grupo_dispensa`), com motivo e auditoria. Vale até a prospecção sair da etapa e depois fica Encerrada. Quem concedeu, ou o Administrador, pode encerrá-la antes, com motivo. Escolha do agente: se o grupo do requisito mudar depois, a dispensa já concedida continua valendo até encerrar. A lista "Dispensas" fica no `com_prometheus_regras`.
6. **PTAX já na entrega 3 (6B).** "Buscar na PTAX" fica no campo de dinheiro, quando a moeda não é a base, e na tela de Cotações. A busca consulta a cotação de venda do Banco Central (serviço público e gratuito) para a moeda e a data, e grava com a fonte PTAX. Só funciona com a moeda base BRL e o parâmetro `cotacao.ptax_ligada`. Se o serviço estiver fora do ar, se não houver boletim ou se a moeda não tiver PTAX, a tela avisa e a cotação continua digitável. A cotação gravada no registro não muda depois (RD-16).
7. **Aviso de sessão desenvolvido (7B, fecha a PEN-203).** A RS-03 fica como está. O `plg_user_prometheussenha` e um script do `tpl_prometheus_admin` mostram a faixa com o tempo restante. Pela inatividade, a faixa oferece "Continuar conectado", que renova a sessão. Pelo limite do dia, a faixa vem sem o botão, só com o aviso para salvar. O sinal de vida das telas de edição (keepalive nativo) não conta como uso.
8. **Requisitos de componentes futuros (8A).** A transição passa sem os requisitos dos componentes ainda não instalados (NDA, Canvas, propostas e outros). Cada componente traz os seus requisitos quando chega, pelo evento `onPrometheusRequisitosDaTransicao`. O roteiro de verificação avisa o que ainda não está sendo cobrado.

## Alternativas descartadas

1. **Fatiar a entrega:**
   - instalação só ao fim (B): a verificação ficaria tardia, e um erro na ficha se espalharia pelas etapas;
   - encolher a entrega 3 para a Triagem e a Apresentação (C): nenhuma prospecção iria de ponta a ponta até a entrega 5;
   - três rodadas (D): três instalações e três roteiros.
2. **Edição da seção:**
   - formulário próprio em janela, como na versão congelada (A): seria código próprio de bloqueio e validação;
   - formulário único com abas (C): é o formulário longo que o RF-PRO-013 proíbe;
   - abas que gravam só os seus campos (D): confuso, e o bloqueio pegaria o registro inteiro do mesmo jeito.
3. **Aviso de delegação:**
   - só a lista (A): quem não abre o sistema não fica sabendo;
   - mensagem privada do Joomla (C): caixa pouco usada;
   - adiar para Meus alertas (D): a delegação ficaria sem aviso até a entrega 6.
4. **Semente do questionário:**
   - só o D-23 do manual, Q1 a Q11 (B): perde o refinamento da natureza e das áreas de apoio;
   - semente como rascunho (C): a demanda não funcionaria até a publicação;
   - sem semente (D): perguntas e opções digitadas à mão.
5. **Dispensa:**
   - sem dispensa, só a transição fora do quadro (A): uma pendência pequena exigiria a exceção da Coordenação;
   - com prazo em dias (C): mais um parâmetro e mais uma conferência;
   - só a Coordenação concede (D): ignora o grupo configurado no requisito.
6. **PTAX:**
   - continuar digitada (A): a RD-16 ficaria parcial;
   - rotina diária (C): dependeria da rotina rodar, e as moedas virariam configuração;
   - adiar para a entrega 5 (D): era a recomendação do agente, mas o Bruno preferiu ter a RD-16 inteira já.
7. **Sessão:**
   - reescrever a RS-03 para o nativo (A): era a recomendação do agente, mas sem aviso a pessoa perde a sessão no meio de uma edição;
   - só o aviso do limite do dia (C): meia solução;
   - adiar para a entrega 6 (D): a pendência seguiria aberta.
8. **Requisitos futuros:**
   - linha "vem na entrega N" no quadro (B): código provisório;
   - bloquear a saída da etapa 3 (C): a entrega 3 não chegaria ao fim;
   - campos provisórios (D): dado a migrar depois.

## Consequências

- PEN-203 e PEN-204 fecham.
- A RD-16 passa a valer também no Joomla, com a integração do Banco Central como dependência externa opcional. A integração fica atrás de uma porta e o sistema funciona com ela desligada.
- O roteiro de cada rodada lista os requisitos de componentes ainda não instalados.
- A rodada 3b recomeça pelos mockups das etapas 3 a 7.
