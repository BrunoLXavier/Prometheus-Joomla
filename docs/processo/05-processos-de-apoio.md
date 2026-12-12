# 5 Processos de apoio (N3)

Os processos de apoio formam o nível 3 (N3) da modelagem, sustentam os subprocessos e são acionados por eles ou pelo calendário:

1)  [processo de apoio 1](#51-delegar-responsável--prospecção-e-execução) – Delegar responsável (seção [5.1](#51-delegar-responsável--prospecção-e-execução));

2)  [processo de apoio 2](#52-formalizar-nda) – Formalizar NDA (seção [5.2](#52-formalizar-nda));

3)  [processo de apoio 3](#53-rotinas-transversais) – Rotinas transversais (seção [5.3](#53-rotinas-transversais)).

## 5.1 Delegar responsável – prospecção e execução

Quadro 38 – Ficha – Delegar responsável

| **Objetivo**          | Atribuir cada prospecção e cada projeto contratado a um colaborador com perfil ou histórico alinhado e com carga disponível (RN-34 a RN-38).                                                                                                                                                                                                                            |
|-----------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| **Quando é acionado** | Atividade [1.6](04-subprocessos.md#act_1_6) (condução da prospecção) e atividade [7.8](04-subprocessos.md#act_7_8) (execução do projeto contratado).                                                                                                                                                                                                                                                                            |
| **Entradas**          | Área de enquadramento e [Ficha de Qualificação](09-modelos-de-documento/D-01.md#d-01-ficha-de-qualificação-da-demanda) ([D-01](09-modelos-de-documento/D-01.md#d-01-ficha-de-qualificação-da-demanda)) ou proposta aceita ([D-10](09-modelos-de-documento/D-10.md#d-10-proposta-comercial-técnica-modelo-anexo)); cadastro de perfil, área e carga da equipe ([D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe)).                                                                  |
| **Saídas**            | Responsável registrado no [sistema de prospecções](07-artefatos-e-ferramentas.md#721-sistema-de-prospecções) ou no cadastro de projetos; carga e fila atualizadas ([D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe)); designação comunicada ([E-24](08-modelos-de-email/E-24.md#e-24--comunicação-de-designação-ao-colaborador)); exceção registrada ([D-24](09-modelos-de-documento/D-24.md#d-24-pauta-e-registro-da-reunião-semanal-de-prospecções)), quando a fila se esgota. |
| **Atores**            | Coordenação; colaborador designado; gestão (fila esgotada).                                                                                                                                                                                                                                                                                                                                 |
| **Ferramentas**       | Cadastro de equipe; sistema de prospecções; cadastro de projetos; [reunião semanal de prospecções](07-artefatos-e-ferramentas.md#724-canal-e-reunião-semanal-de-prospecções); e-mail.                                                                                                                                                                                                                                        |

Fonte: elaborado pelo autor (2026).

Figura 14 – Processo de apoio 1 – Delegar responsável (prospecção ou execução)

```mermaid
flowchart LR
  subgraph coo["Coordenação ISI SVP"]
    s(("Pedido de delegação (demanda aderente ou contrato assinado)"))
    p1["PA1.1 Confirmar área de enquadramento (SCF, IAC ou MS)"]
    p2["PA1.2 Indicar candidato inicial (execução: Líder da prospecção tem preferência)"]
    gm{"Junção"}
    g1{"PA1.3 Perfil ou histórico alinhado?"}
    g2{"PA1.4 Carga abaixo do limite? (20 prosp. / 5 exec.)"}
    p7["PA1.7 Designar e registrar o responsável"]
    p5["PA1.5 Passar ao próximo colaborador da fila da área"]
    g3{"Há próximo colaborador na fila?"}
    p6["PA1.6 Escalar à gestão: priorizar, redistribuir, buscar parceiro ou postergar"]
    e2((("Decisão da gestão registrada")))
  end
  subgraph col["Colaborador designado"]
    p8["PA1.8 Confirmar e assumir a prospecção ou execução"]
    e1((("Responsável delegado")))
  end
  s --> p1 --> p2 --> gm --> g1
  g1 -- Sim --> g2
  g1 -- Não --> p5
  g2 -- Sim --> p7 --> p8 --> e1
  g2 -- Não --> p5
  p5 --> g3
  g3 -- Sim --> gm
  g3 -- Não --> p6 --> e2
```

Fonte: elaborado pelo autor (2026).

Quadro 39 – Atividades – Delegar responsável

| **ID**                                               | **Atividade**                     | **Executor**          | **Descrição**                                                                                                                                                     | **Ações**                                                                                                                                                                    | **Entradas**                                                                                                              | **Saídas**                                                                                                                                              | **Ferramenta**                                                   | **Modelo**                                                                                                                |
|------------------------------------------------------|-----------------------------------|-----------------------|-------------------------------------------------------------------------------------------------------------------------------------------------------------------|------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|---------------------------------------------------------------------------------------------------------------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------|------------------------------------------------------------------|---------------------------------------------------------------------------------------------------------------------------|
| <span id="act_PA1_1"></span>**PA1.1** | Confirmar a área de enquadramento | Coordenação           | A área é a da triagem (prospecção) ou a da prospecção que originou o contrato (execução); mudança de área do escopo exige reenquadramento.                        | • Identificar a área de enquadramento<br>• Reenquadrar, se o escopo mudou de área<br>• Registrar a área ou o reenquadramento                                                 | [D-01](09-modelos-de-documento/D-01.md#d-01-ficha-de-qualificação-da-demanda) ou proposta aceita ([D-10](09-modelos-de-documento/D-10.md#d-10-proposta-comercial-técnica-modelo-anexo)) | área de enquadramento (sistema de prospecções)                                                                                                          | sistema de prospecções                                           | [D-01](09-modelos-de-documento/D-01.md#d-01-ficha-de-qualificação-da-demanda); [D-10](09-modelos-de-documento/D-10.md#d-10-proposta-comercial-técnica-modelo-anexo)                     |
| **PA1.2**                                            | Indicar o candidato inicial       | Coordenação           | Na prospecção, o candidato inicial é quem recebeu ou originou a demanda, se for da área, ou o próximo da fila; na execução, é o Líder que conduziu a prospecção.  | • Consultar o [cadastro de equipe](07-artefatos-e-ferramentas.md#7216-cadastro-de-equipe-e-cadastro-de-projetos) da área<br>• Aplicar a regra de candidato inicial<br>• Registrar o candidato                  | Área de enquadramento; [D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe)                                            | candidato indicado ([D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe))                                                                            | cadastro de equipe                                               | [D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe)                                                                   |
| <span id="act_PA1_3"></span>**PA1.3** | Verificar alinhamento             | Coordenação           | O candidato precisa ter perfil ou histórico alinhado ao tema, conforme os critérios do [D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe) (RN-36). | • Avaliar o perfil do candidato<br>• Avaliar o histórico do candidato<br>• Registrar a justificativa                                                                         | Candidato; [D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe)                                                        | alinhamento sim/não com justificativa ([D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe))                                                         | cadastro de equipe                                               | [D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe)                                                                   |
| <span id="act_PA1_4"></span>**PA1.4** | Verificar carga                   | Coordenação           | Os limites de prospecções conduzidas e de projetos executados são independentes (RN-34; RN-35).                                               | • Verificar a carga de prospecções conduzidas<br>• Verificar a carga de projetos executados<br>• Registrar o resultado                                                       | [D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe); sistema de prospecções; cadastro de projetos                     | carga dentro do limite sim/não ([D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe))                                                                | cadastro de equipe; sistema de prospecções; cadastro de projetos | [D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe)                                                                   |
| <span id="act_PA1_5"></span>**PA1.5** | Passar ao próximo da fila         | Coordenação           | A fila da área avança a cada designação, em rodízio (RN-37).                                                                                            | • Selecionar o próximo colaborador da fila da área<br>• Repetir as atividades [PA1.3](#act_PA1_3) e [PA1.4](#act_PA1_4)                                                      | [D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe)                                                                   | novo candidato ([D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe))                                                                                | cadastro de equipe                                               | [D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe)                                                                   |
| **PA1.6**                                            | Escalar à gestão                  | Coordenação           | Sem colaborador da área que atenda às regras de alinhamento e carga, a gestão decide e a decisão é registrada como exceção (RN-38).                     | • Apresentar o caso na reunião semanal<br>• Decidir entre priorizar, redistribuir para área afim, buscar parceiro ou postergar o início<br>• Registrar a decisão e a exceção | Fila esgotada ([D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe))                                                   | decisão registrada ([D-24](09-modelos-de-documento/D-24.md#d-24-pauta-e-registro-da-reunião-semanal-de-prospecções))                                                                   | reunião semanal de prospecções                                   | [D-24](09-modelos-de-documento/D-24.md#d-24-pauta-e-registro-da-reunião-semanal-de-prospecções); [D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe) |
| <span id="act_PA1_7"></span>**PA1.7** | Designar e registrar              | Coordenação           | A delegação fica pendente até o aceite de quem recebe (RF-DEL-008), na condução e na execução: a carga já conta a pendente, e o responsável e a data de delegação valem no aceite; o designado vai ao fim da fila já na delegação, e a recusa não lhe devolve a posição. Escolher quem não é o sugerido ou quem está com a carga cheia exige justificativa; o designado recebe o e-mail no idioma dele.                                                                                                                | • Registrar o responsável e a data de delegação<br>• Atualizar a carga e a fila<br>• Comunicar o designado                                                                   | Candidato aprovado ou decisão da gestão                                                                                   | designação comunicada ([E-24](08-modelos-de-email/E-24.md#e-24--comunicação-de-designação-ao-colaborador)); responsável registrado (sistema de prospecções ou cadastro de projetos) | sistema de prospecções; cadastro de projetos; cadastro de equipe | [E-24](08-modelos-de-email/E-24.md#e-24--comunicação-de-designação-ao-colaborador); [D-18](09-modelos-de-documento/D-18.md#d-18-cadastro-de-perfil-área-e-carga-da-equipe)           |
| **PA1.8**                                            | Confirmar e assumir               | Colaborador designado | Em Minhas delegações (o menu mostra quantas aguardam resposta), o designado aceita (passa a ser o Líder ou o responsável pela execução) ou recusa com motivo, que volta a quem delegou por e-mail e na aba Delegadas; a Coordenação e o Administrador cancelam a pendente, com aviso por e-mail ao designado, e a prospecção que vai a um status final a cancela na mesma gravação, em nome de quem mudou o status. Quando a área da qualificação difere da área do Líder, a ficha sugere o redirecionamento, e o primeiro colaborador da área que assume vira o Líder.                           | • Aceitar a delegação em Minhas delegações<br>• Assumir a condução da prospecção ou a execução do projeto<br>• Recusar com o motivo, se houver impedimento                                               | [E-24](08-modelos-de-email/E-24.md#e-24--comunicação-de-designação-ao-colaborador)                                                                    | aceite ou recusa registrado (sistema de prospecções)                                                                  | sistema de prospecções                                           | [E-24](08-modelos-de-email/E-24.md#e-24--comunicação-de-designação-ao-colaborador)                                                                    |

Fonte: elaborado pelo autor (2026).

Quadro 40 – Definições para aplicar as regras de delegação

| **Termo**                    | **Definição**                                                                                                                                                                                                             |
|------------------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| Prospecção conduzida         | Prospecção em que o colaborador é o Líder Responsável, com status Apresentação, Demanda(s) Identificada(s), Definir fomento, Proposta em elaboração ou Em Avaliação; prospecções em Triagem não contam (RN-78). |
| Projeto executado            | Projeto contratado, não encerrado, em que o colaborador é o responsável pela execução (líder técnico); a participação como membro da equipe não conta no limite de 5 projetos.                                            |
| Perfil ou histórico alinhado | Perfil: competências e formação registradas no cadastro de equipe para a área. Histórico: ter conduzido ou executado prospecção ou projeto do mesmo tema, setor ou empresa.                                               |
| Fila da área                 | Lista ordenada de colaboradores aptos a conduzir prospecções ou executar projetos em cada área, mantida pela Coordenação; um colaborador pode estar em mais de uma fila.                                                  |
| Colaborador                  | Empregado CLT do instituto. Bolsistas e terceiros não entram nas filas de condução ou execução.                                                                                                                           |
| Conduzir                     | Acompanhar se as ações da prospecção estão sendo feitas e responder pelo seu andamento – papel do Líder Responsável.                                                                                                      |
| Executar                     | Fazer as ações – na prospecção, as atividades atribuídas; no projeto, a execução sob responsabilidade do colaborador.                                                                                                     |

Fonte: elaborado pelo autor (2026).

## 5.2 Formalizar NDA

O processo de apoio 2 formaliza o [Termo de Confidencialidade](09-modelos-de-documento/D-11.md#d-11-termo-de-confidencialidade--modelo-padrão-anexo) ([D-11](09-modelos-de-documento/D-11.md#d-11-termo-de-confidencialidade--modelo-padrão-anexo)) próprio de cada prospecção, da solicitação ao NIT ao registro da vigência, e é executado na atividade [2.13](04-subprocessos.md#act_2_13), a última da etapa Realizar apresentação. Aplicam-se a este processo as regras RN-06, RN-47 a RN-51, RN-68 e RN-80.

Quadro 41 – Ficha – Formalizar NDA

| **Objetivo**          | Assinar o NDA da prospecção antes da entrada em Demanda(s) Identificada(s) e do levantamento técnico, com objeto específico ao projeto e signatários qualificados.                                                                                                                                                                                                                           |
|-----------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| **Quando é acionado** | Atividade [2.13](04-subprocessos.md#act_2_13), em toda prospecção com interesse confirmado, antes da entrada em Demanda(s) Identificada(s).                                                                                                                                                                                                                                                                           |
| **Entradas**          | Interesse confirmado ([E-08](08-modelos-de-email/E-08.md#e-08--resumo-da-reunião-e-próximos-passos)); modelo padrão do Termo de Confidencialidade ([D-11](09-modelos-de-documento/D-11.md#d-11-termo-de-confidencialidade--modelo-padrão-anexo)); dados, atos constitutivos e signatários informados pela empresa.                                                                                            |
| **Saídas**            | Solicitação no [formulário do NIT](07-artefatos-e-ferramentas.md#727-formulário-de-solicitação-de-demandas-ao-nit) ([D-05](09-modelos-de-documento/D-05.md#d-05-solicitação-de-nda-ao-nit-formulário-do-nit)); minuta e orientações enviadas ([E-09](08-modelos-de-email/E-09.md#e-09--envio-da-minuta-de-nda-e-orientações-ao-cliente)); NDA assinado e registrado ([D-11](09-modelos-de-documento/D-11.md#d-11-termo-de-confidencialidade--modelo-padrão-anexo)); marco M3. |
| **Atores**            | Líder Responsável; NIT e Jurídico; analista de projetos especiais; Empresa.                                                                                                                                                                                                                                                                       |
| **Ferramentas**       | Formulário do NIT; plataforma de [assinatura eletrônica](07-artefatos-e-ferramentas.md#728-plataforma-de-assinatura-eletrônica); [repositório de prospecções](07-artefatos-e-ferramentas.md#722-repositório-de-prospecções); [sistema de prospecções](07-artefatos-e-ferramentas.md#721-sistema-de-prospecções); e-mail.                                                                                                                             |
| **Prazo referencial** | Referência para medição: conforme o tempo do NIT e da empresa.                                                                                                                                                                                                                                                                                    |

Fonte: elaborado pelo autor (2026).

Figura 15 – Processo de apoio 2 – Formalizar NDA

```mermaid
flowchart LR
  subgraph cli["Empresa / Parceiro"]
    c1["Minuta e orientações"]
    c2["Dados e minuta preenchida"]
    c3["Assinatura eletrônica"]
  end
  subgraph lid["Líder Responsável (prospector)"]
    s(("Interesse da empresa confirmado (atividade 2.13)"))
    p1["PA2.1 Abrir a solicitação de NDA no formulário do NIT (D-05)"]
    p2["PA2.2 Enviar a minuta e as orientações à empresa (E-09)"]
    p3["PA2.3 Receber os dados e a minuta preenchida; ajustar o objeto"]
    p6["PA2.6 Arquivar o termo e registrar assinatura, vigência e sigilo"]
    sys[("Sistema e repositório de prospecções")]
    e1((("NDA assinado e registrado")))
  end
  subgraph nit["NIT e Jurídico"]
    p4["PA2.4 Avaliar a minuta, conferir poderes e completar o termo"]
    g1{"Ajustes com a empresa?"}
    p5["PA2.5 Enviar o termo para assinatura eletrônica (nome, CPF, cargo e e-mail dos signatários)"]
  end
  s --> p1 --> p2 --> p3 --> p4 --> g1
  g1 -- Sim --> p3
  g1 -- Não --> p5 --> p6 --> e1
  p2 -.-> c1
  c2 -.-> p3
  p5 -.-> c3
  p6 -.-> sys
```

Fonte: elaborado pelo autor (2026).

Quadro 42 – Atividades – Formalizar NDA

| **ID**                                               | **Atividade**                                             | **Executor**                            | **Descrição**                                                                                                                                                                                    | **Ações**                                                                                                                                                                                                                                            | **Entradas**                                                                                                                                | **Saídas**                                                                                                                                                     | **Ferramenta**                                     | **Modelo**                                                                                                                  |
|------------------------------------------------------|-----------------------------------------------------------|-----------------------------------------|--------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|---------------------------------------------------------------------------------------------------------------------------------------------|----------------------------------------------------------------------------------------------------------------------------------------------------------------|----------------------------------------------------|-----------------------------------------------------------------------------------------------------------------------------|
| <span id="act_PA2_1"></span>**PA2.1** | Abrir a solicitação de NDA                                | Líder                                   | Nenhuma minuta é enviada à empresa sem a solicitação aberta, e cada prospecção tem NDA próprio e novo, mesmo com a mesma empresa.                                                               | • Reunir os dados da solicitação<br>• Abrir a página de apoio do Forms do NIT (aba NDA ou quadro da etapa), copiar as respostas e preencher o formulário em outra aba<br>• Marcar como enviado: o NDA fica "Solicitado" com a data de hoje<br>• Registrar a identificação do termo                                                                                                     | Interesse confirmado ([E-08](08-modelos-de-email/E-08.md#e-08--resumo-da-reunião-e-próximos-passos))                                                                    | solicitação registrada ([D-05](09-modelos-de-documento/D-05.md#d-05-solicitação-de-nda-ao-nit-formulário-do-nit))                                                                             | formulário do NIT; sistema de prospecções          | [D-05](09-modelos-de-documento/D-05.md#d-05-solicitação-de-nda-ao-nit-formulário-do-nit)                                                                   |
| <span id="act_PA2_2"></span>**PA2.2** | Enviar a minuta e as orientações à empresa                | Líder ou analista de projetos especiais | A empresa recebe o modelo padrão do NIT e a lista dos dados e documentos necessários.                                                                                                            | • Enviar a minuta do Termo de Confidencialidade para preenchimento<br>• Pedir a qualificação da empresa, os atos constitutivos e o nome completo, o CPF, o cargo e o e-mail dos signatários e das testemunhas<br>• Quando a prospecção tem convite ativo, usar "Pedir à empresa" na aba do NDA ou no passo da etapa: o portal mostra "Dados e documentos pedidos" e o e-mail leva o link<br>• Copiar a Captação e a Coordenação | Solicitação ([D-05](09-modelos-de-documento/D-05.md#d-05-solicitação-de-nda-ao-nit-formulário-do-nit)); [D-11](09-modelos-de-documento/D-11.md#d-11-termo-de-confidencialidade--modelo-padrão-anexo)       | minuta e orientações enviadas ([E-09](08-modelos-de-email/E-09.md#e-09--envio-da-minuta-de-nda-e-orientações-ao-cliente))                                                                  | e-mail                                             | [D-11](09-modelos-de-documento/D-11.md#d-11-termo-de-confidencialidade--modelo-padrão-anexo); [E-09](08-modelos-de-email/E-09.md#e-09--envio-da-minuta-de-nda-e-orientações-ao-cliente) |
| **PA2.3**                                            | Receber os dados e a minuta preenchida e ajustar o objeto | Líder                                   | O objeto do NDA reflete a temática específica do projeto antes da avaliação do NIT.                                                                                                              | • Receber os dados, os documentos e a minuta preenchida<br>• Quando a empresa respondeu ao pedido do portal, o Líder é avisado; abrir "Revisar o que chegou" na aba NDA, aplicar ao cadastro cada dado conferido e guardar cada documento na subpasta certa (7.2.7)<br>• Ajustar o objeto à temática do projeto<br>• Anexar a minuta e os documentos à solicitação do NIT, pela página de apoio "Forms do NIT: enviar a minuta preenchida" (Marcar como enviado registra o envio)                                                                                        | Resposta ao [E-09](08-modelos-de-email/E-09.md#e-09--envio-da-minuta-de-nda-e-orientações-ao-cliente)                                                                   | minuta preenchida encaminhada ao NIT ([D-11](09-modelos-de-documento/D-11.md#d-11-termo-de-confidencialidade--modelo-padrão-anexo); [D-05](09-modelos-de-documento/D-05.md#d-05-solicitação-de-nda-ao-nit-formulário-do-nit)) | e-mail; formulário do NIT                          | [D-11](09-modelos-de-documento/D-11.md#d-11-termo-de-confidencialidade--modelo-padrão-anexo); [D-05](09-modelos-de-documento/D-05.md#d-05-solicitação-de-nda-ao-nit-formulário-do-nit)     |
| **PA2.4**                                            | Avaliar a minuta e completar o termo                      | NIT                                     | Todo NDA preenchido é avaliado pelo NIT, inclusive no modelo padrão; outro instituto que participe da prospecção entra nesta avaliação.                                                          | • Conferir a qualificação da empresa e os poderes de representação pelos atos constitutivos<br>• Tratar com a empresa as alterações de cláusulas ou a minuta própria da empresa<br>• Completar o preâmbulo e o objeto do termo                       | Minuta preenchida ([D-11](09-modelos-de-documento/D-11.md#d-11-termo-de-confidencialidade--modelo-padrão-anexo); [D-05](09-modelos-de-documento/D-05.md#d-05-solicitação-de-nda-ao-nit-formulário-do-nit)) | termo final aprovado ([D-11](09-modelos-de-documento/D-11.md#d-11-termo-de-confidencialidade--modelo-padrão-anexo))                                                                            | formulário do NIT; e-mail                          | [D-11](09-modelos-de-documento/D-11.md#d-11-termo-de-confidencialidade--modelo-padrão-anexo)                                                                |
| <span id="act_PA2_5"></span>**PA2.5** | Enviar o termo para assinatura                            | NIT                                     | Em geral o NIT envia o termo; os signatários (representantes legais e testemunhas) são cadastrados com nome completo, CPF, cargo e e-mail, e o ISI indica a testemunha se a empresa não indicar. | • Cadastrar os signatários e as testemunhas<br>• Enviar o termo para assinatura eletrônica<br>• Acompanhar até a última assinatura                                                                                                                   | Termo final aprovado ([D-11](09-modelos-de-documento/D-11.md#d-11-termo-de-confidencialidade--modelo-padrão-anexo))                                                         | termo assinado e certificado de assinaturas ([D-11](09-modelos-de-documento/D-11.md#d-11-termo-de-confidencialidade--modelo-padrão-anexo))                                                     | plataforma de assinatura eletrônica                | [D-11](09-modelos-de-documento/D-11.md#d-11-termo-de-confidencialidade--modelo-padrão-anexo)                                                                |
| <span id="act_PA2_6"></span>**PA2.6** | Arquivar o termo e registrar a vigência                   | Líder                                   | O termo vale a partir da última assinatura; documentos recebidos sob NDA só são anexados à prospecção depois dela. O sistema avisa o Líder quando a vigência do NDA de uma prospecção ativa termina em até 30 dias (RN-50).                                                                               | • Arquivar o termo e o certificado de assinaturas<br>• Registrar o nº do termo, a data de assinatura (marco M3), a vigência e o fim do sigilo<br>• Registrar o NDA como "Assinado"                                                                   | Termo assinado ([D-11](09-modelos-de-documento/D-11.md#d-11-termo-de-confidencialidade--modelo-padrão-anexo))                                                               | NDA assinado ([D-11](09-modelos-de-documento/D-11.md#d-11-termo-de-confidencialidade--modelo-padrão-anexo)) e registrado no sistema de prospecções                                             | repositório de prospecções; sistema de prospecções | [D-11](09-modelos-de-documento/D-11.md#d-11-termo-de-confidencialidade--modelo-padrão-anexo)                                                                |

Fonte: elaborado pelo autor (2026).

## 5.3 Rotinas transversais

As rotinas transversais não pertencem a um único subprocesso e são disparadas por calendário ou por mudança de etapa. As rotinas de gestão – fechamento do funil e apuração dos indicadores – estão no capítulo 6.

Figura 16 – Processo de apoio 3 – Rotinas transversais

```mermaid
flowchart LR
  subgraph coo["Coordenação ISI SVP"]
    t1(("Semanal (dia da reunião)"))
    r1["Preparar a pauta da reunião (D-24)"]
    r2["Conduzir a reunião semanal de prospecções"]
    t2(("Mensal (última reunião do mês)"))
  end
  subgraph apo["Apoio Adm. e PMO"]
    q1["Verificar a qualidade dos dados (D-25)"]
    qe((("Correções distribuídas aos Líderes")))
  end
  subgraph lid["Líder Responsável (prospector)"]
    t3(("Semanal, enquanto houver pendência da empresa"))
    c1["Contatar a empresa (E-17, com cópia a Negócios e PMO) e registrar o contato"]
    ce((("Contato registrado")))
    x1["Executar ações e atualizar o sistema de prospecções"]
    xe((("Ações registradas")))
    t4(["Mudança de etapa da prospecção"])
    u1["Atualizar os campos obrigatórios da etapa (seção 7.4)"]
    ue((("Registro atualizado")))
  end
  t1 --> r1 --> r2 --> x1 --> xe
  t2 --> q1 --> qe
  t3 --> c1 --> ce
  t4 --> u1 --> ue
```

Fonte: elaborado pelo autor (2026).

Quadro 43 – Rotinas, gatilhos e responsáveis

| **Rotina**                            | **Frequência e gatilho**                      | **Responsável**                                 | **Como executar**                                                                                                                                                                                                                                                                                                          | **Modelo**                                                       |
|---------------------------------------|-----------------------------------------------|-------------------------------------------------|----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|------------------------------------------------------------------|
| Reunião de prospecções do ISI SVP     | Semanal                                       | Coordenação; participam os Líderes Responsáveis | Agendar a reunião no [sistema de prospecções](07-artefatos-e-ferramentas.md#721-sistema-de-prospecções), que calcula a pauta na hora: as prospecções abertas com pendência, por Líder (RN-64); iniciar a reunião no sistema, que fixa a ordem da pauta, e conduzi-la em até 60 minutos, uma prospecção por vez, com as pendências e o que resolve cada uma, marcando cada prospecção discutida e registrando ali as ações com responsável e prazo (RN-64), ou concluindo e dando novo prazo às de reuniões anteriores; o botão que resolve a pendência abre a prospecção em outra aba, e a reunião continua aberta na sua; quem chega à prospecção por outro caminho volta pelo aviso "Voltar à reunião"; se for gravar o áudio, avisar os participantes antes, confirmar o aviso no sistema e parar a gravação ou encerrar a reunião para o áudio ficar guardado no sistema, com a reunião; encerrá-la no sistema, que grava as pendências como ficaram e mostra o resultado (discutidas, pendências resolvidas e ações criadas); registrar as decisões; os Líderes executam as ações e atualizam o sistema.                   | [D-24](09-modelos-de-documento/D-24.md#d-24-pauta-e-registro-da-reunião-semanal-de-prospecções) |
| Contato com a empresa                 | Semanal, enquanto houver pendência da empresa | Líder Responsável                               | Contatar por e-mail, telefone ou [aplicativo de mensagens](07-artefatos-e-ferramentas.md#7218-aplicativo-de-mensagens), conforme preferência da empresa, e atualizar a data do último contato (RN-75); envolver a área de negócios e o PMO e, quando necessário, o NIT e a Captação de Recursos. Sem retorno por 1 mês, aplicar a RN-23. | [E-17](08-modelos-de-email/E-17.md#e-17--acompanhamento-semanal-com-o-cliente)               |
| Atualização do sistema de prospecções | A cada mudança de etapa e no mínimo semanal   | Líder Responsável                               | Preencher os campos obrigatórios da etapa que termina antes de iniciar a seguinte.                                                                                                                                                                                                                                         | seção [7.4](07-artefatos-e-ferramentas.md#74-registro-no-sistema-de-prospecções)                 |
| Verificação de qualidade dos dados    | Mensal, na última reunião do mês              | Apoio Administrativo e PMO                      | Aplicar o checklist mensal (RN-64): classificação da empresa, propostas sem data, contratos sem valor por fonte, prospecções paradas, NDA a vencer; distribuir as correções aos Líderes.                                                                                                                         | [D-25](09-modelos-de-documento/D-25.md#d-25-checklist-mensal-de-qualidade-dos-dados)            |
| Canal de prospecções                  | Contínua                                      | Todos os envolvidos                             | Tratar pendências e dúvidas sobre ações e processos da prospecção; copiar o [canal de prospecções](07-artefatos-e-ferramentas.md#724-canal-e-reunião-semanal-de-prospecções) nos e-mails de proposta, conversão e encerramento (RN-69).                                                                                                           | –                                                                |

Fonte: elaborado pelo autor (2026).
