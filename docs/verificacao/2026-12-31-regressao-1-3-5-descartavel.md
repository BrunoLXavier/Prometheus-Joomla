# Roteiro de regressão no Joomla descartável — pacote 1.3.5, com o pt-BR emulado

Data: 31/12/2026 (hora de Brasília). Tarefa 3.57. Joomla 6.2.2 descartável na nuvem (`joomla:6.2-php8.4-apache`, MariaDB 11.8, Mailpit), contas `.teste` e dados fictícios (`exemplo.invalid`). Pacote `pkg_prometheus-1.3.5.zip`, SHA-256 `8b6a4504f4427638fcbf02b4f6021174fe93dc09faa350384c296c55485c575d` (com a correção do DAT-04; antes dela, `e75613cb…`), instalado por atualização sobre o 1.3.4 (commit `b5b3e12`, SHA-256 `883c7c24…`). Roteiro: `docs/verificacao/regressao.md`, versão 1.3.5. Capturas fora do repositório.

O pt-BR do descartável é a cópia do en-GB com as chaves de data do pt-BR oficial 6.0.3 (seção 15 do `AGENTS.md`): as frases do núcleo saem em inglês, e isso não conta como falha. O texto do pacote oficial se confere na instalação da AL_XAVIER.

**Totais (239 passos):** 218 passaram, 13 passaram com ressalva, 1 passou depois da correção (DAT-04, falhou no pacote como montado e foi corrigido na própria 3.57), 3 simulados e 4 não se aplicam no descartável (DLE-05, DAT-08, SES-04 e REG-13). Nenhum passo ficou falhando. As duas falhas da regressão do 1.3.3 no descartável (SES-02, com a PEN-226, e ACT-01) passaram.

## Conferência da atualização 1.3.4 → 1.3.5

- Descartável novo, com o 1.3.4 instalado e os dados da versão anterior criados pela tela (INS-03), depois a atualização para o 1.3.5.
- Foto do banco antes e depois (`mariadb-dump --skip-extended-insert --order-by-primary --no-create-info`, por tabela, comparada sem ordem). Mudou só o previsto:
  - versões das extensões do pacote (`#__extensions`) e o `#__schemas` dos componentes;
  - os 16 itens do menu de componentes que o núcleo recria (`#__menu`);
  - a coluna nova `unidade` dos parâmetros das Regras (tarefa 3.51), preenchida pela semente.
- A trilha da Auditoria não foi regravada (decisão 6C, tarefa 3.49): `CHECKSUM TABLE … EXTENDED` igual antes e depois (2732171345).
- Núcleo comparado com o pacote oficial 6.2.2: 0 alterados, 0 faltando, 0 sobrando.
- Instalação limpa do 1.3.5 no segundo serviço (`joomla2`, outro banco): todas as extensões do pacote instaladas e ativas.
- O pacote com a correção do DAT-04 (`8b6a4504…`) foi reinstalado por cima no mesmo descartável ("Extension installed successfully.") antes dos passos que vieram depois do DAT-04; a correção só muda o `lib_prometheus/media/js/data.js`.

## 3.1 Instalação e versões

| Passo | Resultado | Observação |
| --- | --- | --- |
| INS-01 | Passou | Super User, Extensões, filtro "prometheus": Pacote 1.3.5, Biblioteca 1.2.7, Prospecções 1.4.5, Regras 1.4.5, Empresas 1.3.4, Configuração 1.3.3, Demandas 1.2.3, Delegação 1.1.4, Auditoria 1.2.6, Contatos 1.3.1, Colaboradores 1.3.2, Termos 1.1.1, ficha 1.3.4, bloqueio 1.1.2, senha 1.1.2, template 1.1.5; as 20 extensões do pacote ativas. A coluna de data do instalador sai "30.11.26" (lista do núcleo fora das três do DAT-09, formato do pt-BR emulado) e "Locked" mostra "Nunca" (JNO do pt-BR emulado): textos do núcleo. |
| INS-02 | Passou | Menu do usuário: "Prometheus 1.3.5 · instalado em 31/12/2026" e "Joomla 6.2.2". |
| INS-03 | Passou | Dados criados no 1.3.4 pela tela (empresa PAI, contrato PRE-2020-01, Contato Pré Atualização, colaboradores Pré Fictício Um e Dois na fila de Sistemas Ciberfísicos Avançados, três prospecções: PAI-001 com a condução delegada e aceita e a temperatura avaliada, PAI-002 Aceita pelo aceite, PAI-003 com a fila esgotada) continuam iguais nas listas e no Histórico; a foto do banco não mostra diferença em nenhuma tabela de negócio (seção da conferência da atualização). |
| INS-04 | Passou | Os sete domínios existem na lista; protegidos (conferidos também no banco): os três da Decisão da Coordenação, "A definir", "Contratação direta" e "EMBRAPII", as três fontes, "Fora de perfil" e "Outro", "E-mail" e "Ata", "Responsável pela execução delegado". |
| INS-05 | Passou | Menu Prometheus da coord.teste: Entrada (Prospecções, Registrar demanda), Delegação (Minhas delegações), Cadastros (Empresas, Contratos anteriores, Contatos, Colaboradores, Filas por área), Configuração (Moedas e cotações), Auditoria (Trilha, Bloqueios ativos), Regras (Dispensas); sem Requisitos da transição. |
| INS-06 | Passou | Sistema › Tarefas agendadas: uma tarefa "Prometheus: renovar as vigências anuais e apagar as tentativas vencidas", próxima execução 01/01/2027 00:05; #__scheduler_tasks igual na foto antes e depois da atualização. |

## 3.2 Tema, padrão de telas e celular

| Passo | Resultado | Observação |
| --- | --- | --- |
| TEL-01 | Passou | Entrada com a fonte Figtree, borda azul (#00ABE5, 4 px) no topo do cartão e "ISI SVP · Firjan SENAI"; a 360 px sem rolagem (345 px). |
| TEL-02 | Passou | Esquema Claro e Escuro gravados e vistos na lista de Prospecções (texto #212529 no claro; fundo escuro com texto claro); devolvido a "os". Monocromático mostra "Não" e "Sim". |
| TEL-03 | Passou | Prospecções, Registrar demanda, ficha, Empresas (lista e ficha), Colaboradores e Parâmetros: um ⓘ por rótulo, circular (50%), fundo azul; abre ao passar o mouse e ao focar, fica aberto com o mouse sobre o resumo, fecha no Esc; nenhum código da documentação no texto das telas nem nos resumos; o ⓘ não tem link. |
| TEL-04 | Passou | Como lider1 (sem colaborador, tem o Líder Responsável obrigatório): a barra diz "0 de 3 obrigatórios preenchidos · Faltam: Porta de entrada, Empresa, Líder Responsável"; escolhida a porta, "1 de 3". Registrar vazio: "Corrija os campos (3)" com os três e "→ Ir", que foca cada campo; bordas de erro nos três. A frase do validate.js do núcleo sai em inglês (pt-BR emulado). |
| TEL-05 | Passou | Prospecções (coord): Etapa, Líder e "Atualizada desde" com uma etiqueta × por filtro ativo (4, com Situação); o × da Etapa tira só ela (1 → 18 linhas). As nove colunas ordenam e mudam a ordem nos dois sentidos, também Status (s.ordering), cujo achado do 1.3.3 (mesma ordem em ASC e DESC) acabou. "Colunas" esconde e mostra Temperatura. A 360 px: filtros recolhidos ("Filtros (4 ativos)"), etiquetas ×, lista em cartões, sem rolagem horizontal. |
| TEL-06 | Passou | Registrar demanda: o bloco Pessoas recolhido continua recolhido ao recarregar e reabre. Ficha nº 21 (lider1): a janela 'Dados da prospecção' minimiza para o canto (340 × 83), restaura (1229 × 862), maximiza (1280 × 900) e fecha; as mensagens ficam numa área só, com × (visto nos passos das seções). |
| TEL-07 | Passou | 33 telas a 360 px, claro e escuro (painel, Usuários, Grupos, Configuração global, Auditoria › Trilha com 5 por página e as 28 do menu Prometheus): nenhuma rola na horizontal (scrollWidth ≤ 360); título com reticência (text-overflow: ellipsis); paginação quebra a linha (flex-wrap: wrap). |
| TEL-08 | Passou | admin: a busca "zz" pela lupa envia e o texto fica no campo em Dispensas, Contatos, Empresas, Contratos anteriores, Colaboradores, Requisitos da transição, Domínios, Moedas e Termos; "Limpar" a desfaz. Em Contatos, Inativar com o motivo vazio: o diálogo continua aberto com "Informe o motivo." e o foco no motivo; cancelado (o envio com motivo foi visto nos passos EMP e CON). |
| TEL-09 | Passou | coord a 1280 px: em Filas por área › IA Cognitiva (5 colunas) e em Minhas delegações › Pendentes de resposta (7 colunas, com a caixa de seleção), cada célula da linha fica sob o seu cabeçalho (bordas esquerda e direita iguais, com folga de 3 px), inclusive a posição e o nome da fila e a prospecção da delegação. Respondidas da coord sem linhas. |

## 3.3 Datas (pacote 1.3.3)

| Passo | Resultado | Observação |
| --- | --- | --- |
| DAT-01 | Passou | Nova vigência de sessao.horas_maximas com o dia 01 escolhido no calendário (mês seguinte): o campo mostra 01/01/2027, grava ("Vigência registrada."), a tabela mostra "12 horas agendada 01/01/2027"; cancelada depois. Nunca "2021-12-26" nem "21.12.26", com o DATE_FORMAT_CALENDAR_DATE="%d.%m.%y" do pt-BR emulado. (Na primeira tentativa o roteiro do agente clicou no "próximo ano" do calendário e gravou 01/12/2027; cancelada com motivo, sem defeito do sistema.) |
| DAT-02 | Passou | Nova cotação USD pelo botão "Today" do calendário (texto do núcleo, em inglês no pt-BR emulado): 31/12/2026 no campo, grava, a lista mostra 31/12/2026; a cotação não tem link de edição. |
| DAT-03 | Passou | 31/02/2027 e 21/12/26 recusadas com "Vale a partir de: a data não existe ou não está no formato dd/mm/aaaa. Escolha o dia no calendário." e "→ Ir"; o digitado volta ao campo; nenhuma vigência gravada. Com o pt-BR emulado; o oficial fica para a AL_XAVIER. |
| DAT-04 | Passou depois da correção | Falhou no 1.3.5 como montado: 1 de 9 envios de 31/02/2025 gravou 2025-03-03 (o calendário regrava o data-alt-value ao fechar a janela do mês, depois da conferência do data.js); reproduzido à força regravando o alt antes do envio. Corrigido no commit 9569a6e (conferência no submit, na captura); depois: recusa com a mensagem e o digitado de volta em 4 de 4, 28/02/2025 grava. Registros fictícios CA-DAT-04 (id 5) e CA-DAT-04s (id 6) ficaram com 2025-03-03 no descartável. |
| DAT-05 | Passou | Coberto pelos passos que usam cada tela (DEM, APR, SOL, ACE, ENC, TRI, contrato, handoff, exceção e os filtros de data): todas gravaram ou filtraram, e ao reabrir a data saiu em dd/mm/aaaa. |
| DAT-06 | Passou | BLQ-02: 'Em edição por Coordenação Fictícia desde 31/12/2026 19:39.'; COL-10: 'sendo reordenada por Coordenação Fictícia desde 31/12/2026 19:52', na hora de Brasília. |
| DAT-07 | Passou | Lista das Prospecções (20 datas dd/mm/aaaa), ficha, Histórico, trilha da Auditoria e Bloqueios ativos (dd/mm/aaaa hh:mm, hora de Brasília), Minhas delegações; menu do usuário 'instalado em 31/12/2026'. Nenhum AAAA-MM-DD nem dd.mm.aa. en-US opcional não rodado. |
| DAT-08 | Não se aplica no descartável | Opcional; o descartável não tem o en-US instalado. |
| DAT-09 | Passou | Pedidos de privacidade 'Requested': 'One hour ago. 31/12/2026 19:47' (relativo do núcleo em inglês no pt-BR emulado, com a data); Usuários: Last Visit '31/12/2026 21:05' e 'Never' para quem nunca entrou, Registered '31/12/2026 19:03'; Tarefas agendadas (Super User): Last Run '31/12/2026 21:05', Next Run '01/01/2027 19:00'. Nenhum dd.mm.aa com as chaves de data do pt-BR oficial emuladas. en-US opcional não rodado. |

## 3.4 Configuração: domínios, moedas e cotações

| Passo | Resultado | Observação |
| --- | --- | --- |
| CFG-01 | Passou | Domínio "Teste de verificação" (teste_verificacao) gravado ("Registro salvo.") e na lista. |
| CFG-02 | Passou | Valores A, B e C com pt-BR e en-US; o es-ES do C vazio na lista. |
| CFG-03 | Passou | Termos › Traduções pendentes, filtro es-ES: "Valor C · Domínio teste_verificacao · Falta es-ES", com o link que abre a ficha do valor. |
| CFG-04 | Passou | Inativar o B pede o motivo ("Inativar “Valor B”? …"); "Registro inativado.", B aparece em Inativos; reativado com motivo ("Registro reativado."). Os dois eventos com o motivo na trilha (AUD-02). |
| CFG-05 | Passou | Inativar e excluir o BRL: "Registro 1: Valor protegido: o sistema depende dele e só o rótulo pode mudar." |
| CFG-06 | Simulado | O Playwright não move o dragula (seção 15 do AGENTS.md): a nova ordem foi enviada pelo POST do saveOrderAjax da própria tela, com o token; depois de recarregar, a ordem C, A, B ficou. |
| CFG-07 | Passou | coord.teste: Domínios, os valores do domínio de teste e Moedas respondem 403; Cotações abre. |
| CFG-08 | Passou | USD: "Registro 2: Não dá para excluir: há registros que dependem deste…" com o link "Cotações desta moeda: 3" (filtra as cotações do USD). Valor A: pediu motivo, "Registro excluído definitivamente."; trilha com o motivo (AUD-02). |
| CFG-09 | Simulado | Servidor PTAX falso no contêiner (servidor-ptax.php do repositório, certificado do confiar-certificado-ptax.sh), cotacao.ptax_url em https://localhost:<porta>/ok: "Cotação da PTAX encontrada: 5,4321 (fechamento de 10/12/2026).", fonte PTAX, data do boletim 10/12/2026 no campo; gravou. O descartável não alcança o Banco Central. |
| CFG-10 | Passou | http://… e https://10.0.0.1/odata recusados ("Endereço https de um site com nome (não um número de IP)…"); https://ptax.exemplo.invalid/odata gravou. A busca respondeu em menos de 0,1 s "O serviço do Banco Central não está acessível agora. Digite a cotação ou tente de novo mais tarde.", sem erro do PHP; a cotação digitada gravou. Parâmetro devolvido ao endereço do Banco Central. |
| CFG-11 | Passou com ressalva | O leitor.teste recebe 403 na Nova cotação, então não há botão a abrir; o pedido da busca forjado por POST (com o token da sessão dele) responde "Você não tem permissão para buscar a cotação na PTAX neste cadastro." (como no 1.3.3). |
| CFG-12 | Passou | Três valores protegidos (Seguir com a prospecção, Fora do perfil, Encaminhar ou coexecutar); Inativar "Fora do perfil": "Valor protegido…". |
| CFG-13 | Passou com ressalva | Gravou e voltou à lista; a mensagem do núcleo saiu "Configuration saved." porque o pt-BR do descartável é emulado. O texto do pacote oficial se confere na AL_XAVIER. |

## 3.5 Bloqueio de edição

| Passo | Resultado | Observação |
| --- | --- | --- |
| BLQ-01 | Passou | Sessão 1 (coord) abriu a ABI (nº 2) para editar normalmente, com o aviso do bloqueio próprio. |
| BLQ-02 | Passou | Sessão 2 (admin): 'Em edição por Coordenação Fictícia desde 31/12/2026 19:39. Você pode consultar; para editar, espere a pessoa salvar ou fechar e clique em “Tentar de novo”.', 6 de 6 campos só leitura, 'Tentar de novo', barra de preenchimento escondida; na lista, o cadeado do núcleo (icon-checkedout) na ABI. Observação: a dica do cadeado é a do núcleo, com a data 'Thursday, 31 December 2026 19:40' do pacote de idioma (emulado aqui); conferir na AL_XAVIER com o pt-BR oficial. |
| BLQ-03 | Passou | Bloqueios ativos: 'Empresa nº 2 · Coordenação Fictícia · 31/12/2026 19:39'; o diálogo pede o motivo; 'Bloqueio encerrado.'; o bloqueio saiu da lista. |
| BLQ-04 | Passou | Sessão 1 gravou ('Registro salvo.'). |
| BLQ-05 | Passou com ressalva | bloqueio.expira_minutos = 1 a partir de agora; sessão 1 saiu da ficha da ABI sem salvar; 130 s depois a sessão 2 abriu, alterou e gravou; a sessão 1 voltou pelo histórico e foi recusada com 'Outra pessoa alterou este registro depois que você o abriu. Sua alteração não foi gravada; o que você digitou continua na tela. Valores atuais do registro: …', com o digitado na tela. Os domínios agora saem pelo rótulo (Empresa privada, PME, RJ: o achado 3 do 1.3.3 acabou), mas o CNPJ e a CNAE ainda saem crus (11222333000181, 2930101). Parâmetro devolvido a 15. |

## 3.6 Regras: parâmetros, vigências e requisitos

| Passo | Resultado | Observação |
| --- | --- | --- |
| REG-01 | Passou | sessao.horas_maximas: nova vigência 12, início 01/01/2027, motivo "teste"; o valor de hoje continua 16 ("16 horas"), a tabela mostra a agendada; cancelada com motivo ("Vigência cancelada.", o "Até" da atual volta a "—"). Criação e cancelamento na trilha (conferido no AUD-02). |
| REG-02 | Passou | Ordem por Regra e por Parâmetro certa nos dois sentidos (conferida com localeCompare pt-BR). Busca 'titular' acha os 2 parâmetros da privacidade; 'BLOQUEIO' e 'sessao' acham; o termo fica no campo. 'Vale hoje' com unidade: 15 minutos, 16 horas, 6 meses, 3 anos, 5 minutos. Sem rolagem a 360 px, claro e escuro. |
| REG-03 | Passou com ressalva | Ordem e busca 'visita'/'VISITA' acham 'Apresentação ou visita registrada' e 'Visita e ambientes'; ordem por Transição segue o número. Consulta view=leitura do requisito 12 com título 'Consulta: Visita e ambientes', sem código. Ressalva já do 1.3.3: o link da lista abre a edição, com o código só leitura. |
| REG-04 | Passou | Só 'Visita e ambientes' e 'Data da apresentação formal' em Sim; nenhum 'Nunca'. |
| REG-05 | Passou | Evidência do aceite: 'Ninguém'; Valor da prospecção e Cláusula: 'Coordenação'. |
| REG-06 | Passou | 100000 recusado ('Número de 0 a 99.999,999…'); 7,5 grava e aparece com vírgula (a ressalva do 1.3.3 acabou); voltou a 7. |
| REG-07 | Passou | 'Renovação: Anual…'; a vigência vai até 31/12/2026. |
| REG-08 | Passou | Uma tarefa, próxima execução 01/01/2027 00:05. |
| REG-09 | Passou | 'Run Task' Completed; continuam 28 vigências, nenhuma criada. |
| REG-10 | Passou | Agendada de 01/01/2027 a 31/12/2027, BRL 420.000,00; cancelada com a mensagem do roteiro; as opções mostram 'BRL 420.000,00' (a ressalva do 1.3.3 acabou). |
| REG-11 | Passou | Agendada 20 a partir de 01/03/2027: a atual vai até 28/02/2027. A 360 e a 1280 px, a sequência do roteiro: sem a vigência, 'Vigência agendada: preencha este campo.' com 'Ir' e o motivo de volta; com a vigência e o motivo apagado, clique em dois tempos (mouse.down, medir, mouse.up): o botão não se moveu (y 2308->2308 a 360, 1689->1689 a 1280), 1 envio saiu e chegou 'Motivo do cancelamento: preencha este campo.' com 'Ir' e a vigência escolhida de volta; com os dois, 'Vigência cancelada.' e o 'Até' da atual voltou a vazio. Sem rolagem a 360 px. |
| REG-13 | Não se aplica no descartável | Opcional, em 02/01 ou depois; a conferência terminou em 31/12/2026 (hora de Brasília). |
| REG-14 | Passou | Fichas de privacidade.tentativas_minutos, sessao.horas_maximas e bloqueio.expira_minutos: 'Vale hoje' e tabela com '15 minutos', '16 horas', '15 minutos' (não '15 min'); ao lado do campo Valor, 'minutos'/'horas'; opções do cancelamento 'A partir de 01/03/2027: 20 minutos' e, com valor 1, '1 minuto' (singular; vigência de teste cancelada). privacidade.tentativas mostra só '5', sem unidade; cliente.anos_cliente_novo, '3 anos'. O campo continua só o número. |

## 3.7 Auditoria e trilha

| Passo | Resultado | Observação |
| --- | --- | --- |
| AUD-01 | Passou | Rótulo pt-BR do valor C para 'C alterado AUD-01': evento 122 com o detalhe Rótulo (pt-BR), antes 'Valor C', depois 'C alterado AUD-01'. |
| AUD-02 | Passou | Filtros período 31/12/2026, pessoa Administrador Fictício e ação Vigência: 19 linhas, nenhuma de outra ação ou pessoa; CSV com as mesmas 19. Filtro Pessoa lista 'Sistema' e os nomes; Componente, os nomes ('Prometheus: …', e 'Users' do núcleo). Sem botão de excluir (barra: Exportar, Options). Nenhum aviso do PHP no log do contêiner. |
| AUD-03 | Passou | O filtro Ação tem Troca do responsável pela execução, Delegação da condução, Exceção da fila esgotada, Mudança da temperatura e Recálculo da temperatura. Mudança da temperatura acha o evento antigo 87 (e os do 1.3.4); Recálculo, o 88; Delegação da condução, o 89; todos com a ação nova na coluna. 'Alteração' não acha mais 87, 88 e 89; acha o 90 (lider_id e observacoes, quase igual), que fica Alteração. |
| AUD-04 | Passou | Histórico da prospecção 1 (coord): 'Mudança da temperatura: de Fria para Quente' (87), 'Delegação da condução' sem nome (89), 'Exceção da fila esgotada' com 'Justificativa antiga fictícia' no Motivo (91, criação da delegação sem par), o 90 como Alteração, o recálculo 88 fora. Na prospecção 3, a exceção gravada pelo 1.3.4 aparece uma vez só. Detalhe (admin) de 87, 88 e 89: ação nova e 'Gravado como “Alteração” antes da versão 1.3.3.', antes e depois como gravados; o 91 é a criação da delegação. CSV: 87, 88 e 89 com o rótulo novo. Trilha: CHECKSUM TABLE 2732171345 antes e depois da atualização, 90 linhas, max id 91. |

## 3.8 Grupos, permissões e senha

| Passo | Resultado | Observação |
| --- | --- | --- |
| ACL-01 | Passou | Coordenação: 'O grupo Coordenação é um perfil de que o Prometheus depende… Nada foi excluído.'; Leitor: '…tem usuários: Leitor Fictício. Tire-os do grupo antes de excluí-lo. Nada foi excluído.' |
| ACL-02 | Passou | Recusa 'A exclusão definitiva só pode ser concedida ao grupo do perfil Administrador… Nada foi gravado.', seguida do texto do núcleo 'Could not save data. Error: %s' (limitação do com_config). No banco, prometheus.excluir_definitivo continua só {"22":1}. |
| ACL-03 | Passou | Leitor → Equipe técnica → Leitor: dois eventos 'Permissão alterada', detalhe 'Grupos (perfis)' antes Leitor, depois Equipe técnica. |
| ACL-04 | Passou | Menu do leitor sem Regras, Configuração, Auditoria e Termos; a URL direta das Regras responde 403. |
| ACL-05 | Simulado | O contêiner não alcança o serviço de senhas vazadas: a primeira tentativa recebeu a recusa por falha fechada ('…o serviço de consulta não respondeu…'). Com o endereço trocado, só no arquivo instalado do descartável, por um servidor local que devolve o sufixo do hash de 'password1234', a recusa foi 'Esta senha aparece em vazamentos de dados conhecidos e não pode ser usada. Escolha outra.'. O arquivo foi restaurado. |
| ACL-06 | Passou | Os dez títulos traduzidos ('Opções das prospecções do Prometheus' etc.), nenhuma chave crua. |
| ACL-07 | Passou | 'Encerrar a prospecção' permitida só para Coordenação (12) e Líder Responsável (11); nos outros, 'Not Allowed (Inherited)'; o Super User, pelo núcleo. |
| ACL-08 | Passou com ressalva | Recusado: 'You do not have access to the Administrator section of this site.' (texto do núcleo em en-GB, porque o pt-BR do descartável é emulado; o do pacote oficial se confere na AL_XAVIER). |
| ACL-09 | Passou | 403 nas versões do questionário para o lider1. |

## 3.9 Saúde dos plugins

| Passo | Resultado | Observação |
| --- | --- | --- |
| SAU-01 | Passou | Aviso: 'O plugin “Sistema - Prometheus: ficha” está desligado. Enquanto estiver, as transições… são recusadas, … deixam de valer a recusa da exclusão definitiva a outro grupo pelas permissões, a auditoria das permissões e do lote de usuários e o limite de horas da sessão…'. Religado, o aviso some. |
| SAU-02 | Passou | Aviso: 'O plugin “Fluxo de trabalho - Prometheus: regras das transições” está desligado…'. Religado, o aviso some. |

## 3.10 Termos

| Passo | Resultado | Observação |
| --- | --- | --- |
| TER-01 | Passou | 'Registro salvo.'; a busca 'regress' acha 'Termo fictício da regressão' na lista (não estava na primeira página sem busca). |
| TER-02 | Passou | Prévia do docs/termos/dicionario.json: 'Prévia: 0 termos novos, 0 termos ganham sinônimos proibidos, nenhum termo removido (1 termo do cadastro fica como está).'; sem nada a importar, sem botão Importar; o termo do TER-01 continua. |
| TER-03 | Passou | Baixou prometheus-termos.zip com docs/termos/dicionario.json, que traz termo_ficticio_regressao. |

## 3.11 Empresas e contratos anteriores

| Passo | Resultado | Observação |
| --- | --- | --- |
| EMP-01 | Passou | 'CNPJ inválido: confira as 14 posições e os dígitos verificadores.' com 'Corrija os campos (1): CNPJ → Ir'; CNPJ, razão social e UF continuam. |
| EMP-02 | Passou com ressalva | 'Registro salvo.'; Sigla ABI só leitura ('Gerada pelo sistema na primeira empresa da raiz; herdada pelas unidades.'); Segmento 'Indústrias de transformação' só leitura; a criação na trilha traz 'Sigla da raiz: ABI'. Ressalva antiga (1.3.3): o Segmento é um campo cinza só leitura, sem ícone de cadeado. |
| EMP-03 | Passou | 'Este CNPJ já está cadastrado: abrir a empresa.'; o link abre 'Consulta: Alfa Beta Indústria Ltda' (view=leitura), só leitura, a ABI sem check-out. |
| EMP-04 | Passou | Com '11.222.333/0002-62' digitado devagar: 'Matriz encontrada: Alfa Beta Indústria Ltda (ABI). Esta empresa entra como unidade dela, com a mesma sigla.', com 'Copiar os dados da matriz'; a digitação não travou. |
| EMP-05 | Passou | 'Nova unidade desta matriz' trouxe raiz, razão social, tipo, porte, fonte e CNAE; gravada com UF SP e sigla ABI, recuada (seta) sob a matriz na lista. |
| EMP-06 | Passou | Alfa Beta Inovação S.A. (44.555.666/0001-81) gravou com a sigla ABI2. |
| EMP-07 | Passou | A unidade 77.888.999/0002-62 gravou com EC; a matriz herdou EC, e a unidade aparece recuada (seta) sob ela. |
| EMP-08 | Passou | Gravou A1.B2C.3D4/0001-93, sigla GDT; a busca 'a1b2c3d4' acha. |
| EMP-09 | Passou | CNAE 6201-5/01 na ABI: segmento 'Informação e comunicação'; esse filtro acha a ABI (matriz); 'Indústrias de transformação' não a acha (só a unidade 0002-62, com a própria CNAE 2930). Voltou à 2930-1/01. |
| EMP-10 | Passou | 'Zeta Ômega Ltda' gravou com ZO; Excluir definitivamente pediu o motivo ('Excluir “Zeta Ômega Ltda” definitivamente? … O motivo fica na auditoria.'), 'Registro excluído definitivamente.', trilha com exclusao_definitiva e o motivo. 'Zeta Ômega S.A.' recebeu ZO2. |
| EMP-11 | Passou | Com coord, admin e leitor: título 'Alfa Beta Inovação S.A.', só leitura (0 campos editáveis), aviso 'Empresa inativa desde 31/12/2026, por Coordenação Fictícia: “Teste da ficha inativa”. Só consulta: reative para editar.', quadro Registro com Situação Inativo e 'Inativada em 31/12/2026 19:36 por Coordenação Fictícia', sem barra de preenchimento. Barra: coord Mais ações (Reativar) e Fechar; admin também Excluir definitivamente; leitor só Fechar. Fora dos Bloqueios ativos. |
| EMP-12 | Passou | Mais ações › Reativar abre o mesmo diálogo da lista ('Reativar “Alfa Beta Inovação S.A.”? O registro volta às listas e seleções.'); 'Registro reativado.'; a tela volta à lista e, aberta de novo, a ficha é de edição (Salvar, Inativar…). |
| EMP-13 | Passou | Teta criada e inativada; como coord a ficha inativa só tem Mais ações (Reativar) e Fechar; como admin, Mais ações › Excluir definitivamente pediu o motivo, 'Registro excluído definitivamente.', trilha com o motivo, a tela voltou à lista. |
| EMP-14 | Passou | Quadro Registro da ABI: 'Empresa nova: Sim: sem contrato anterior nem prospecção Aceita nos últimos 3 anos.' |
| EMP-15 | Passou | Pela barra da ABI, 'Novo contrato anterior' (empresa já escolhida); CA-2020-01, 10/01/2020 pelo calendário, PD&I, ISI SVP: 'Registro salvo.'; a aba mostra Contratos anteriores (1) e a ABI continua 'Sim'. |
| EMP-16 | Passou | CA-2025-07, 15/07/2025, Serviço tecnológico, ISI SVP: 'Empresa nova: Não: contrato anterior de 15/07/2025, dentro dos últimos 3 anos.', também na unidade 0002-62. |
| EMP-17 | Passou | 01/01/2027 (amanhã) escolhido no calendário: 'A data do contrato não pode ser futura.'; número e data digitados voltam. |
| EMP-18 | Passou | ISI SVP, 01/08/2025: 'Já há contrato ativo com este número nesta empresa e origem: abrir o contrato.', link para a consulta (view=leitura&ficha=contrato&id=3, a ressalva do 1.3.3 acabou); com IST EDI, grava. |
| EMP-19 | Passou | Lista com número, empresa e sigla ('Alfa Beta Indústria Ltda (ABI)'), data dd/mm/aaaa, natureza, origem e situação; filtros: origem IST EDI (1 linha), período 01/01/2025 a 31/07/2025 (só o CA-2025-07 de 15/07/2025; os campos continuam em dd/mm/aaaa), empresa PAI (só o PRE-2020-01), situação Inativos (nenhum). |
| EMP-20 | Passou | Inativado com motivo; aberto pela lista (Inativos) e pela aba da ABI: título 'CA-2020-01', só leitura, aviso 'Contrato anterior inativo desde 31/12/2026, por Coordenação Fictícia: “Inativação fictícia do contrato”. Só consulta: reative para editar.', barra Mais ações (Reativar) e Fechar, sem 'Tudo pronto para salvar'. Reativado por Mais ações; volta a editar. |
| EMP-21 | Passou | O caminho do menu é Prometheus › Cadastros › Empresas; Novo, 'Delta Épsilon Ltda' gravou com a sigla DE. |
| EMP-22 | Passou | Gravou com tipo Instituição de pesquisa e UF RJ (porte e fonte quaisquer). |

## 3.12 Contatos

| Passo | Resultado | Observação |
| --- | --- | --- |
| CON-01 | Passou | Barrado: a barra mostra 'Faltam: Finalidade do tratamento' e a lista 'Corrija os campos (1): Finalidade do tratamento' (com a frase do núcleo em en-GB, pelo pt-BR emulado); o aviso fixo 'Não registre CPF, documentos pessoais ou dados de signatário aqui. Eles vão para a pasta 08_Restrito da prospecção.' |
| CON-02 | Passou | 'Informe o e-mail ou o telefone: ao menos um.' |
| CON-03 | Passou | 'Registro salvo.'; a aba Contatos (1) da ABI lista o Contato Fictício Um com o cargo 'Gerente de Inovação' (link que abre a consulta em janela). |
| CON-04 | Passou | O evento da trilha mostra 'E-mail: [dado pessoal] → [dado pessoal]'; nenhum dos dois e-mails está na página. |
| CON-05 | Passou | Contato Fictício Dois gravado (Diretora); a aba da ABI passa a Contatos (2). |
| CON-06 | Passou com ressalva | Recusado: 'Não dá para excluir: há registros que dependem deste. Troque-os ou inative o registro em vez de excluí-lo. Contratos anteriores da empresa: 3 Contatos ligados à empresa: 2', cada item com link para a lista filtrada. Ressalva do 1.3.3: a mensagem começa por 'Registro 2:'. |
| CON-07 | Passou | Contato Fictício Três só na ABI2; inativado: só leitura, aviso 'Contato inativo desde 31/12/2026, por Coordenação Fictícia: “Inativação fictícia do contato”. Só consulta: reative para editar.', Mais ações só com Reativar. Com a ABI2 inativa, o Reativar é recusado: 'Contato nº 4: A empresa está inativa: reative-a antes de reativar este registro.' Depois de reativar a ABI2, o contato reativou e volta a editar. |
| CON-08 | Passou | Com o Contato Fictício Um marcado, a barra tem Inativar (e, nos inativos, Reativar), sem Anonimizar; os dois funcionaram com motivo. |

## 3.13 Privacidade (confirmação sem login: pacote 1.3.3)

| Passo | Resultado | Observação |
| --- | --- | --- |
| PRI-01 | Passou | O item 'Pedidos de privacidade' aparece no menu do admin.teste; o pedido (Exportação, contato.um.novo@exemplo.invalid) ficou Pendente; o e-mail do núcleo chegou ao Mailpit com o link e o código (texto en-GB do núcleo, pelo pt-BR emulado). |
| PRI-02 | Passou | Visitante sem sessão: 'Confirmar o pedido de privacidade', com 'Para confirmar que o pedido é seu, informe o e-mail para o qual ele foi aberto. O código já veio do link do e-mail.', o código preenchido, o campo E-mail, 'O código vale 24 horas a partir do envio do e-mail.' e 'Confirmar o pedido'. Sem login. Sem rolagem a 360 px. |
| PRI-03 | Passou | E-mail errado e código errado: as duas recusas 'Não foi possível confirmar. Confira o e-mail e o código, ou peça um novo link a quem registrou o pedido.' |
| PRI-04 | Passou | Com 'Contato.Um.Novo@Exemplo.invalid': 'Pedido confirmado. A equipe vai atendê-lo e responder por e-mail.' e 'Você já pode fechar esta página.'; o pedido ficou Confirmed; o aviso do núcleo foi ao Super User (único com o aviso ligado); a trilha tem 'Mudança de status · Pedido de privacidade nº 1', por Sistema, com o motivo da confirmação pelo titular. |
| PRI-05 | Passou | O mesmo link com o e-mail certo: a mesma recusa do PRI-03. |
| PRI-06 | Passou | Tentativas apagadas antes (8 linhas, só no descartável). Pedido de Remoção para contato.dois@exemplo.invalid: cinco recusas comuns; da sexta em diante: 'Não foi possível confirmar. … Novas tentativas a partir de 31/12/2026 20:02.' e 'O botão volta em 31/12/2026 20:02.', com dia e hora de Brasília (15 min depois). O e-mail certo dentro do prazo, também numa aba nova, é recusado igual. A passagem do prazo foi simulada recuando 16 minutos as linhas de #__prometheus_contatos_tentativa: confirmou ('Pedido confirmado…'). |
| PRI-07 | Passou | Conectado no site como admin.teste ('Hi Administrador Fictício'), o link abre o formulário do núcleo ('Confirmation Token'), sem a página do Prometheus. |
| PRI-08 | Passou | 'Export Data' baixou export-request-1.xml com o grupo 'Prometheus: contatos': nome, e-mail, telefone, finalidade, empresas e cargo ('ABI · Alfa Beta Indústria Ltda — Gerente de Inovação') e observações do Contato Fictício Um; nada do Dois. O pedido de Exportação não tem o quadro 'O que será removido'. |
| PRI-09 | Passou com ressalva | Quadro 'O que será removido': '1 contato do Prometheus com este e-mail será anonimizado: nome, e-mail, telefone e observações serão apagados; as ligações com empresas ficam.'; 'Delete Data': '1 contato do Prometheus anonimizado.'; o contato virou 'Contato anonimizado nº 3', Anonimizado, sem e-mail, telefone, observações, finalidade e cargo, só consulta; a ABI continua listando-o; trilha 'Anonimização' com 'Pedido de privacidade nº 2'. Ressalva do 1.3.3, ainda presente: a aba da ABI diz 'Contatos (1)' e lista as duas linhas (o anonimizado e o Contato Fictício Um). |
| PRI-10 | Passou | O diálogo pede motivo e avisa 'Não se desfaz. Nome, e-mail, telefone e observações serão apagados. …'; Cancelar não mudou nada (o Contato Fictício Um continua ativo). |

## 3.14 Colaboradores e filas

| Passo | Resultado | Observação |
| --- | --- | --- |
| COL-01 | Passou | Apto a conduzir sem conta: 'Quem é apto precisa de conta de acesso para aceitar a delegação.'; sem a aptidão, 'Registro salvo.'; os rádios mostram 'Não' e 'Sim'. |
| COL-02 | Passou | Com a conta lider1.teste, gravou 'Líder Fictício Um' (o nome vem da conta: o campo fica vazio na tela e o nome sai da conta ao gravar); 'Registro salvo.'; posição 1 de IA Cognitiva · Condução. A mesma conta num segundo colaborador: 'Essa conta de acesso já é de outro colaborador.' |
| COL-03 | Passou | Líder Fictício Dois na posição 1 da condução de Modelagem e Simulação; a de IA Cognitiva não mudou. |
| COL-04 | Passou | Com a área de apoio IA Cognitiva, o Dois entrou no fim (posição 2); a ficha (aba Carga e filas) mostra 'IA Cognitiva · Condução · Posição 2 de 2'; trilha 'Entrada na fila' (ordem 4 → 4,5). |
| COL-05 | Passou | Inativado o Um: saiu da fila e o Dois subiu para 1; trilha 'Saída da fila' (4,5 → 5). Reativado, voltou no fim (2), com 'Entrada na fila'. |
| COL-06 | Passou | Para a coord.teste, o campo Conta de acesso vem desabilitado (choices is-disabled, select sem nome e disabled). |
| COL-07 | Passou | A lista da sessão 2 mostra 'Em reordenação por Coordenação Fictícia desde 31/12/2026 19:51.'; ao abrir a fila: 'Em edição por Coordenação Fictícia desde 31/12/2026 19:51. Você pode consultar; para editar, espere a pessoa salvar ou fechar e clique em “Tentar de novo”.' |
| COL-08 | Passou | A sessão 2 encerrou a reserva em Bloqueios ativos ('Fila de colaboradores nº 3'), reordenou e gravou com motivo ('Nova ordem gravada.'); a sessão 1, ao salvar: 'A fila mudou desde que você a abriu: nada foi gravado. Feche e reordene de novo a partir da ordem atual.' Ficou a ordem da sessão 2. |
| COL-09 | Passou | Reordenar, mudar a ordem, Salvar nova ordem: o diálogo pede o motivo; gravou 'Teste de reordenação'; trilha 'Reordenação da fila' com a ordem antes (5*,4*) e depois (4*,5*) e o motivo. 'Voltar à ordem automática' devolveu a ordem automática na tela (5,4). |
| COL-10 | Passou | Com a sessão 1 em Reordenar, a sessão 2 tirou a área de apoio IA Cognitiva do Líder Fictício Dois: 'A fila IA Cognitiva · Condução está sendo reordenada por Coordenação Fictícia desde 31/12/2026 19:52: nada foi gravado. Tente de novo quando a reordenação acabar.'; a área ficou. |
| COL-11 | Passou | O diálogo 'Esta ordem é igual à automática' diz o nome da fila (IA Cognitiva · Condução) e tem Cancel, Fixar esta ordem e Manter automática; Cancelar não gravou; Fixar (com motivo) gravou 5*,4* e os dois ficaram com 'Ajuste manual' na lista; depois de Voltar à ordem automática › Salvar › Manter automática, com motivo, as marcas saíram (trilha 4*,5* → 5,4). |

## 3.15 Demanda e questionário

| Passo | Resultado | Observação |
| --- | --- | --- |
| DEM-01 | Passou | Porta 1, data de ontem (30/12/2026) pelo calendário, ABI por '11222333': o bloco mostra UF RJ, porte PME, 'Empresa nova: Não. Contrato anterior de 01/08/2025, dentro dos 3 anos.' e as prospecções da raiz; sem campo Líder, o painel diz 'Você (Líder Fictício Um), até a delegação aceita'. Abriu a ficha em Triagem, ABI-001/2026 (nº 4), Líder Fictício Um. |
| DEM-02 | Passou | Porta 4 sem a anterior: 'Corrija os campos (1): Prospecção anterior: One of the options must be selected' (frase do núcleo em en-GB, pelo pt-BR emulado). |
| DEM-03 | Passou | Para o admin.teste aparece 'Líder Responsável', que lista só os ativos aptos a conduzir (Coordenação, Líder Um, Líder Dois, Pré Um, Pré Dois; o colaborador sem aptidão não aparece). Sem ele: 'Líder Responsável: One of the options must be selected', e o digitado continua; com o Líder Dois gravou (ABI-003/2026, nº 6), a ficha mostra Líder Fictício Dois e 'Líder com delegação aceita' continua pendente. |
| DEM-04 | Passou | '2 de 16 respondidas · Faltam: 3, 4, … 16 · → Ir'; o '→ Ir' leva à pergunta 3; 14 perguntas sem resposta tracejadas. A barra do progresso agora tem value 2 (a ressalva do 1.3.3 acabou). |
| DEM-05 | Passou | Revisão: 'Dentro do perfil', área IA Cognitiva, apoio (Sistemas Ciberfísicos Avançados, Modelagem e Simulação), natureza PD&I, maturidade 'TRL 1 e CRL 1'; 'Respostas gravadas: a qualificação foi preenchida.'; o quadro mostra 'Questionário respondido: Versão 2, em 31/12/2026 19:57, por Líder Fictício Um.' e 'Área e natureza: IA Cognitiva…'. A cor verde não foi conferida. |
| DEM-06 | Passou | Nova versão: rascunho com o enunciado da 1 mudado, 'Registro salvo.'; 'Publicar esta versão': 'Versão publicada: ela está em uso e a anterior foi arquivada.'; a Versão 2 abre pela lista só leitura, título 'Versão 2 · Arquivada', barra com Fechar (a 360 px atrás da engrenagem, sem rolagem lateral); a A-1 continua com o texto da versão 2. O texto original voltou publicando a Versão 4. |
| DEM-07 | Passou | A-2 (ABI-004/2026, nº 7, porta 2, pergunta 9 'Exige investimento não previsto'): resultado 'Avaliar na reunião semanal' e a pendência 'Decisão da Coordenação' no quadro (3 de 6 feitos). Na Triagem, o Líder vê a decisão travada (só a Justificativa editável); a Coordenação gravou 'Seguir com a prospecção' ('Registro salvo.'), o quadro passou a 4 de 6 e a A-2 continua em Triagem. |
| DEM-08 | Passou | semprosp.teste: UF, porte e contrato, com 'Nenhuma prospecção desta raiz do CNPJ.'; lider1.teste: a lista das prospecções da raiz (ABI-001 a 004/2026). |

## 3.16 Ficha, quadro, Triagem, exceção e dispensa

| Passo | Resultado | Observação |
| --- | --- | --- |
| TRI-01 | Passou com ressalva | Cabeçalho 'Alfa Beta Indústria Ltda (ABI) · RJ'; cada pendência e cada feito tem a linha de explicação. Ressalva do 1.3.3, ainda presente: na A-1 (questionário 'Dentro do perfil'), o feito 'Decisão da Coordenação' traz a explicação da pendência ('O questionário deu “Avaliar na reunião semanal”: a Coordenação registra a decisão e a justificativa.'). |
| TRI-02 | Passou | A janela da A-1 traz só as pessoas, com o Líder só leitura no alto; a sessão 2 (lider2.teste) vê 'Em edição por Líder Fictício Um desde 31/12/2026 20:01. …' e só tem Cancelar; com o Contato Fictício Um como ponto focal, 'Registro salvo.', a janela fechou e a pendência ficou feita (5 de 6). Fechar pelo × sem salvar (na A-2) deixou a prospecção sem check-out. |
| TRI-03 | Passou | Na A-2 com pendência: 'Mudar para Apresentação' desabilitado; '4 de 6 feitos' e a lista do que falta; a 360 px sem rolagem lateral. |
| TRI-04 | Passou | Na ABI-002 (nº 5): motivo vazio 'Informe o motivo.' e Apresentação continua escolhida; sem o novo status 'Novo status: preencha este campo.' com 'Ir'; Recusada sem a causa 'Causa principal: preencha este campo.' com 'Ir'; Recusada sem a data 'Data da decisão: preencha este campo.' com 'Ir'; em todos o digitado voltou (a validação do navegador foi tirada para ver a recusa do servidor). Com o motivo: 'Status mudado fora do quadro; a exceção está no histórico.'; Histórico com 'Mudança de status fora do quadro' e o motivo. O lider1 não vê a ação na A-1 (dele) e a URL da janela dá 403. |
| TRI-05 | Passou | Na ABI-003 (nº 6): a janela 'Dispensar “Área e natureza” nesta prospecção?' (título do diálogo) diz 'ABI-003/2026 poderá ir para Apresentação sem este item. A dispensa vale até a prospecção sair da etapa Triagem…'; sem motivo 'Informe o motivo.'; com motivo 'Requisito dispensado nesta prospecção.' e a pendência deixa de contar; em Regras › Dispensas, Ativa; depois da mudança para Apresentação (por exceção, porque as outras pendências não estavam feitas), Encerrada ('o registro saiu da etapa'). O Líder (lider1 na A-2) não vê 'Dispensar'. Correção da 3.57 conferida: a janela sem requisito, com requisito inválido ou inexistente responde 404 'Não encontrado…', não erro 500. |
| TRI-06 | Passou | 'Dispensa encerrada.' pela coord.teste e pelo admin.teste, e a pendência volta (4 de 6); diálogo 'Encerrar a dispensa de “Ponto focal da empresa · ABI-004/2026”?', sem código. O pmo.teste não está em grupo de dispensa nesta instalação (lista vazia): posto na Coordenação só para este passo (por SQL, tirado depois), viu as dispensas da coord sem caixa de seleção. As encerradas ficam sem caixa de seleção (não se encerram de novo). |
| TRI-07 | Passou | A busca acha por 'ABI-004' e '004/2026' (3) e pelo motivo ('fictícia 2', 1); 'ABI' sozinho não acha nada; a coluna Requisito, o filtro e o diálogo mostram o nome ('Ponto focal da empresa · Prospecção: Mudar para Apresentação'), sem código; filtros Situação, Requisito e Concedida por combinados (2 linhas) e a ordenação de cada coluna nos dois sentidos funcionam; ao voltar à lista, filtro e ordenação ficam. |
| TRI-08 | Passou | Com a coord.teste só no Leitor (troca do grupo por SQL no descartável, devolvida depois), a lista abre com as dispensas dela e ela encerrou a sua ('Dispensa encerrada.'). Não havia dispensa de outra pessoa para conferir que não a vê (o admin não está no grupo de dispensa dos requisitos). |
| TRI-10 | Passou | Régua 'Etapa 2 de 7 · Apresentação · desde 31/12/2026', um botão por etapa feita, sem rolagem lateral a 360 px; a janela mostra 'Saiu de Triagem em 31/12/2026 às 20:02, por Coordenação Fictícia.' e os campos. |
| TRI-11 | Passou | A tag nova 'Indústria fictícia de verificação' gravou (industria_ficticia_de_verificacao) e foi reaproveitada na segunda prospecção. 'Indústria' criou industria; 'Industria' (mesmo código gerado, outro rótulo) criou industria_2, sem recusa; 'Indústria' de novo na A-2 reaproveitou industria (3 tags no domínio). |
| TRI-12 | Passou | A-4 (ABI-005/2026, nº 8, registrada pelo lider1, porta 2, sem questionário): com 'Fora do perfil', o aviso 'Ao salvar, a prospecção vai para Não aderente, um status final, e não muda mais.' e o botão 'Salvar e encerrar como Não aderente'; gravou 'Prospecção encerrada como Não aderente pela decisão da Coordenação.'; Histórico com Mudança de status por Coordenação Fictícia; ficha só leitura (TRI-16). |
| TRI-13 | Passou | Na T-b (ABI-006/2026, nº 9): justificativa vazia: 'A decisão não foi gravada. O status não mudou: falta cumprir o que esta etapa pede. … Encaminhamento registrado na justificativa da aderência → Ir'; a decisão voltou na janela; ficou em Triagem. Com a justificativa: 'Prospecção encerrada como Não aderente pela decisão da Coordenação.' |
| TRI-14 | Passou | Como lider1, a Triagem da A-1 abre com a Decisão da Coordenação travada (só a Justificativa editável); um POST forjado com a decisão salva o resto e a decisão continua vazia no banco. Como coord, a Triagem da ABI-002 (Apresentação) mostra a decisão só leitura (só a Justificativa editável). |
| TRI-15 | Passou | Na A-2: área principal igual a uma das áreas de apoio: 'A área escolhida também está em Áreas de apoio: tire-a de lá ou escolha outra área. → Ir' (antes, a frase do núcleo 'Save failed with the following error:', em inglês pela emulação do pt-BR); o '→ Ir' foca a busca das Áreas de apoio; nada gravado. |
| TRI-16 | Passou | A-4 (nº 8): ficha com 'Prospecção encerrada em 31/12/2026 como Não aderente', sem botões de mudança, um só Editar (o das Observações), para coord e lider1; o Histórico abre. A URL da seção Triagem: 'Prospecção encerrada: só as Observações se editam.', sem campos editáveis. |
| TRI-17 | Passou | A-4: Observações editadas e salvas ('Registro salvo.'), linha Alteração no Histórico; o lider1 abrindo ao mesmo tempo vê 'Em edição por Coordenação Fictícia desde 31/12/2026 20:10…' com 'Tentar de novo'. |
| TRI-18 | Passou | A aba Permissões da transição Triagem → Não aderente (nº 9) agora tem 'Execute Transition' por grupo (o achado do 1.3.3 acabou): negada à Coordenação pela tela, gravou {"core.execute.transition":{"12":0}}. Como coord, na A-2: o botão 'Marcar como não aderente' some do quadro, a janela pela URL responde 'Você não tem permissão para esta mudança de status.', e a decisão 'Fora do perfil' é recusada com a mesma mensagem, sem gravar a decisão (continua 'Seguir com a prospecção'). Permissão devolvida a Herdado pela tela. |
| TRI-19 | Passou | A lista de transições do fluxo Prospecção traz as da Triagem e da Apresentação (Mudar para Apresentação, Marcar como não aderente, Mudar para Demanda(s) identificada(s)) e as das etapas 3 a 6: Mudar para Definir fomento, Mudar para Proposta em elaboração, Mudar para Em avaliação, Registrar o aceite, Registrar a recusa e Registrar desistência (mais as de exceção). |
| TRI-20 | Passou | pmo abre a ficha pela lista; a janela de etapa que não vale para o status (etapa=aceite ou apresentacao na A-1, em Triagem) dá 404 'Não encontrado: o registro não existe ou esta tela não vale para ele no status atual.', sem chave crua; a seção do aceite pela URL recusa com a mensagem do aceite. |

## 3.17 Delegação da condução

| Passo | Resultado | Observação |
| --- | --- | --- |
| DLC-01 | Passou | A-1 (nº 4): Área já vem com IA Cognitiva e a fila dela; "1 de 20"/"0 de 20" contra o limite, alinhamento ("Área principal", "Área de apoio"), "Sugerido" no Líder Dois (primeiro abaixo do limite) e "Exige justificativa" nos outros; um "Designar" por linha, sem botão na barra (só Cancel) nem rádio. A opção vazia "Escolha a área" existe; escolhida, a tela volta com IA Cognitiva (a área gravada). Na ficha, a entrada é o "Escolher" da linha do quadro. Sem rolagem a 360 px. |
| DLC-02 | Passou | Nº 10 (ABI-007, registrada por lider1 pela porta 1, sem questionário): o campo abre vazio "Escolha a área" com "A fila aparece depois que você escolhe a área.", sem fila, justificativa nem "Registrar a fila esgotada"; escolhida IA Cognitiva, a tela recarrega (area=iac) com a fila de IA Cognitiva. Sem rolagem a 360 px. |
| DLC-03 | Passou | Com conducao.limite_por_lider = 1 desde agora, na nº 10 (área IA Cognitiva pela URL) a linha do Líder Um traz "Cheia" e "Exige justificativa" (os cheios também o Líder Dois). Sem justificativa: "Justificativa: obrigatória para quem está com a carga cheia, para quem não é o sugerido e com a fila esgotada. → Ir" e "Corrija os campos (1): Justificativa → Ir". Com "Conhece a empresa (fictício)" e dois cliques rápidos no Designar: uma delegação só (id 3, pendente) e um e-mail só ("Delegação da condução da prospecção ABI-007/2026 aguarda sua resposta" a lider1). A mensagem de sucesso não foi lida neste passo (navegação dos dois cliques); conferida no DLC-04. Limite devolvido a 20. |
| DLC-04 | Passou | Na A-1, Designar no sugerido (Líder Dois): "Condução delegada. O Líder muda quando o designado aceitar."; Líder Dois foi ao fim da fila. E-mail "Delegação da condução da prospecção ABI-001/2026 aguarda sua resposta" a lider2, em pt-BR (idioma da administração; ele não tem idioma próprio). Minhas delegações com o número 1 no menu; Responder mostra o resumo (empresa, status, qualificação, quem delegou, carga "2 de 20, com esta"); Aceitar: "Delegação aceita: você é o Líder da prospecção.". Como coord: Líder Fictício Dois no cabeçalho, 6 de 6 feitos com "Líder com delegação aceita" entre os feitos (com a explicação, como no TRI-01); Histórico "Delegação da condução: Líder Fictício Dois passou a conduzir", em nome de Líder Fictício Dois. |
| DLC-05 | Passou | Nº 10 (ABI-007): cancelar e recusar pedem motivo (o diálogo do cancelamento não fecha sem ele). Cancelamento: "Delegação cancelada." e e-mail "Delegação da prospecção ABI-007/2026 cancelada" ao designado (lider1). Nova delegação ao Líder Um; ele recusa com motivo: "Delegação recusada. Quem delegou recebe o aviso." e e-mail "Delegação da prospecção ABI-007/2026 recusada" a coord. O Líder não mudou (continua Líder Um, que registrou). Delegada de novo e deixada pendente: aparece em "Pendentes de resposta" da coord (aba delegadas), Pendente. Texto do núcleo em en-GB na lista ("Sort Table By", "items"). |
| TRI-09 | Passou | Rodado depois do DLC-04. Sessão 2 com lider2 (o Líder da A-1 depois do DLC-04): desmarcou o ponto focal e salvou ("Registro salvo."); a sessão 1 (coord), com o botão ainda habilitado, clicou "Mudar para Apresentação": "O status não mudou: falta cumprir o que esta etapa pede… Ponto focal da empresa → Ir", com o ⓘ; ficou em Triagem. Ponto focal marcado de novo (6 de 6). |
| DLC-06 | Passou | A-1 levada à Apresentação ("Status mudado."). Filas por área › IA Cognitiva › Condução e "Delegar a condução" da nº 10 mostram a mesma carga do Líder da A-1 (Líder Dois): 2 de 20 nas duas telas (no descartável ele já conduzia a ABI-003, em Apresentação, por isso 2 e não 1; a Triagem não conta, RN-78, e a pendente conta, RN-34: o Líder Um tem 2 = ABI-002 em Apresentação + a pendente da nº 10). |
| DLC-07 | Passou | A-3 = nº 11 (ABI-008, registrada por lider1, porta 2, pergunta 1 em Simulação…): ao gravar, "A área principal (Modelagem e Simulação) não é a do Líder, Líder Fictício Um. Sugerido o redirecionamento a Líder Fictício Dois: o primeiro que assumir vira Líder."; lider1 vê o aviso sem botão; lider2 vê "Assumir a condução", assume ("Condução assumida: você é o Líder da prospecção.") e vira Líder. O Histórico (como lider2 e como coord) mostra "Delegação da condução: Líder Fictício Dois passou a conduzir". |
| DLC-08 | Passou | Limite 1; Líder Dois, Líder Um e Coordenação (com uma pendente na nº 11) todos "Cheia" e "Exige justificativa" na nº 12 (ABI-009). A janela "Fila de IA Cognitiva esgotada" diz "Todos da fila estão com a carga cheia ou fora do tema. A decisão é da gestão e fica registrada como exceção."; com a justificativa vazia volta "Justificativa: obrigatória…" com "→ Ir" e a decisão escolhida (Buscar parceiro); com decisão e justificativa gravou "Fila esgotada registrada como exceção."; Histórico "Exceção da fila esgotada" com a justificativa na coluna Motivo, sem designado. Limite devolvido a 20. |
| DLC-09 | Passou | Nº 10 (ABI-007) com delegação pendente ao Líder Um: "Marcar como não aderente" (janela) gravou "Encerramento gravado: a prospecção mudou para Não aderente."; em Minhas delegações › Respondidas (visto como lider1, o designado): "Cancelada pelo sistema: a prospecção foi encerrada como Não aderente."; e-mail "Delegação da prospecção ABI-007/2026 cancelada pelo sistema" ao designado. |
| DLC-10 | Passou com ressalva | Feito como coord. Na nº 13 (ABI-010, sugestão de redirecionamento aberta pelo questionário), a troca da área principal para IA Cognitiva na Qualificação ("Registro salvo.") fechou a sugestão com "Fechada pelo sistema: a área principal mudou para IA Cognitiva." (gravado na resposta da delegação); nenhum e-mail (Mailpit 13 → 13). Na nº 11, trocar a área (Modelagem e Simulação → IA Cognitiva) não cancelou a delegação pendente à Coordenação (id 8 continua pendente). Ressalva (a mesma do 1.3.3): a sugestão fechada e o motivo não aparecem em nenhuma tela que o agente achou (nem em Minhas delegações › Respondidas dos dois Líderes, nem no Histórico da ficha); conferido no banco. |

## 3.18 Apresentação e temperatura

| Passo | Resultado | Observação |
| --- | --- | --- |
| APR-01 | Passou | A-1 como lider2 (o Líder depois do DLC-04). "Na empresa" sem visita nem ambientes: o envio é barrado no navegador (nenhum POST), com visita e ambientes obrigatórios. Completo (data de anteontem pelo calendário, visita, ambientes, percepções): "Registro salvo." e, ao reabrir a janela, "Percepções gravadas em 31/12/2026 às 20:23. Com atraso". No "On-line", visita e ambientes somem e deixam de ser obrigatórios. |
| APR-02 | Passou | Pasta https://arquivos.exemplo.invalid/pasta e canal https://canal.exemplo.invalid/canal gravados ("Registro salvo."); o quadro passou de 3 para 4 de 6 feitos, sem a linha "Pasta de trabalho e canal". |
| APR-03 | Passou | As seis respondidas (todas com 2 pontos): cabeçalho Quente; a janela Temperatura mostra questões, respostas e pontos e "12 × fator 1,0 = 12,0 (Quente a partir de 7)", avaliada "31/12/2026, ao gravar as respostas"; nenhum campo para escolher a temperatura. Histórico: "Mudança da temperatura: de não calculada para Quente". |
| APR-04 | Passou | Mudar só a 1ª resposta (12 → 11 pontos, continua Quente) não aparece no Histórico; na trilha da Auditoria (admin) sai "Recálculo da temperatura" (coluna Registro "Prospecção nº 4"). Todas em 0 pontos: Histórico "Mudança da temperatura: de Quente para Fria". |
| APR-05 | Passou | coord e admin: a janela Temperatura é só leitura, com "Quem responde: Líder Fictício Dois, o Líder da prospecção", sem "Responder às questões". A URL da seção: "Só o Líder da prospecção responde às questões da temperatura.". |
| APR-06 | Passou | Sem a data do resumo, o "Mudar para Demanda(s) identificada(s)" vem desabilitado e, forçado, recusa com "Resumo enviado à empresa → Ir" (linha própria no quadro). "Preencher" abre a janela da Apresentação com a data do resumo; com a data de ontem pelo calendário: "Status mudado.", Demanda(s) identificada(s); ao reabrir, 30/12/2026. |

## 3.19 Solução técnica, Valor, ticket e trilha (etapa 3)

| Passo | Resultado | Observação |
| --- | --- | --- |
| SOL-01 | Passou | P-1 (nº 14, ABI-011): ao digitar, Valor R$ 450.000,00 só leitura; grava; cabeçalho "Valor da prospecção R$ 450.000,00"; a janela mostra "Ponto médio da estimativa rápida", e "(R$ 380.000,00 + R$ 520.000,00) ÷ 2". |
| SOL-02 | Passou | O aviso "A faixa máxima passa do ticket médio de referência (R$ 400.000,00). Ao salvar, a Coordenação recebe um aviso por e-mail." aparece acima de R$ 400.000,00 e some abaixo (390 mil: some; 410 mil: aparece). Depois de salvar: "A faixa máxima (R$ 520.000,00) passa do ticket médio de referência (R$ 400.000,00). A Coordenação foi avisada por e-mail em 31/12/2026 às 20:28."; e-mail "ABI-011/2026: estimativa acima do ticket médio" à única conta ativa da Coordenação, com faixa, ticket e link; Histórico "Sistema · Aviso por e-mail". |
| SOL-03 | Passou com ressalva | Regravar sem mudar não mandou e-mail (Mailpit 14 → 14); a faixa máxima R$ 540.000,00 mandou e-mail novo (15) e o Valor foi a R$ 460.000,00. Ressalva (a mesma do 1.3.3): ao reabrir com a faixa já avisada, a janela continua dizendo "Ao salvar, a Coordenação recebe um aviso por e-mail.", embora não vá sair e-mail. |
| SOL-04 | Passou | Na P-1, entre os feitos: "Justificativa estratégica — Não se aplica: o Valor não fica abaixo do mínimo." Na P-2 (nº 15, R$ 125.000,00, prazo 5, sem data formal): "Justificativa estratégica" pendente; nenhum e-mail (Mailpit 15 → 15). |
| SOL-05 | Passou | P-8 (nº 21, sem faixa), quadro "Para chegar a Definir fomento": "Valor da prospecção" pendente; o Líder só tem "Preencher" (nenhum "Dispensar"), a Coordenação tem "Dispensar" nas quatro linhas; o "Preencher" do Valor abre a Solução técnica (secao=solucao_tecnica). |
| SOL-06 | Passou | Com "Enviar e-mail" = Não (Configuração global, pela tela, como Super User): P-8 grava; "…passa do ticket médio… mas o aviso por e-mail não saiu para a única pessoa da Coordenação. Ele será tentado de novo na próxima vez que a Solução técnica for salva; se for urgente, avise a Coordenação por outro meio."; nenhum e-mail (15 → 15); "Valor da prospecção" feito: "R$ 450.000,00, ponto médio da faixa." com "Ver a conta". |
| SOL-07 | Passou | "Enviar e-mail" = Sim; P-8 salva sem mudar: "a Coordenação recebeu o aviso por e-mail" e e-mail "ABI-018/2026: estimativa acima do ticket médio" a coord; Histórico "Sistema · Aviso por e-mail". |
| SOL-08 | Passou | pmo posto também na Coordenação (no descartável, pela tabela de grupos do usuário, que é o que a ficha do usuário grava); P-8 salva sem mudar a faixa: só pmo.teste recebeu (16 → 17). |
| SOL-09 | Passou | Na faixa máxima R$ 600.000,00, coord e pmo receberam (17 → 19); salvar de novo sem mudar não mandou nenhum (19 → 19). pmo tirado da Coordenação. |
| SOL-10 | Passou | P-2 (nº 15). Antes: selo "Completa", com Modelo de contratação e Propriedade intelectual em "Ainda sem dado" (Não atende). Depois de Comercial (Contratação direta, sem fontes) e Proposta (prazo 5, bolsistas 0, PI Não, link): selo "Simplificada"; a janela Trilha mostra os quatro critérios com o valor, o limite e "Atende". |
| SOL-11 | Passou | Na P-2, "Data da apresentação formal — Dispensado pela trilha simplificada." entre os feitos; com a justificativa estratégica escrita, 4 de 4 feitos e "Mudar para Definir fomento" liberado. Não mudou ainda. |
| SOL-12 | Passou | Com prazo 8: selo "Completa", Prazo "8 meses · Até 6 meses · Não atende", a data formal volta a pendente (3 de 4). Com 5: "Simplificada" e "Mudar para Definir fomento" mudou sem a data ("Status mudado."). |
| SOL-13 | Passou | Lista de Prospecções (coord) com as colunas Valor e Trilha; Valor ordena como número nos dois sentidos (R$ 125.000,00 < 250.000,00 < 460.000,00 < 490.000,00; "a calcular" no início do crescente e no fim do decrescente); P-1 (ABI-011) R$ 460.000,00 Completa, P-2 (ABI-012) R$ 125.000,00 Simplificada. Filtro Trilha "Simplificada": só a P-2; filtro Etapa "Definir fomento": P-2 e P-3. Texto do núcleo "Sort Table By" em en-GB. |

## 3.20 Comercial e Proposta (etapas 4 e 5)

| Passo | Resultado | Observação |
| --- | --- | --- |
| COM-01 | Passou | P-1 vai para Definir fomento ("Status mudado."); quadro "Para chegar a Proposta em elaboração" com Contratação definida, Papel de cada empresa e Valor por fonte de receita (0 de 3). Antes, a data da apresentação formal da P-1 foi gravada numa segunda vez pelo calendário (o script do SOL-01 a punha por setDate, que não preenche o campo). |
| COM-02 | Passou | Comercial "A definir", fonte Indústria/mercado R$ 459.999,99: ao digitar, "Soma das fontes: R$ 459.999,99 de R$ 460.000,00. Faltam R$ 0,01."; grava; Contratação e Valor por fonte continuam pendentes (0 de 3) e o botão desabilitado. |
| COM-03 | Passou | Contratação direta, fonte R$ 460.000,00; a mesma fonte duas vezes: "Cada fonte de receita entra uma vez só, escolhida entre as ativas, com o valor em dinheiro."; com uma, "Igual ao Valor" e grava. Papel da ABI (Cliente pagante, seção Empresa): 3 de 3 e "Mudar para Proposta em elaboração" mudou ("Status mudado."). |
| PRO-01 | Passou | P-1, Proposta: prazo 10, bolsistas 0, potencial "Sim", link, sem a cláusula: com "Sim" o campo da cláusula aparece; grava; "Cláusula de propriedade intelectual acordada" pendente com "Preencher"; o potencial feito ("Sim."); "Mudar para Em avaliação" desabilitado. Os rádios mostram "Sim" e "Não". |
| PRO-02 | Passou | Com "Não", o campo da cláusula some; com "Sim" volta. Com a cláusula e o parceiro GDT (ISI de outro DR, R$ 50.000,00): 5 de 5 feitos e a P-1 foi para Em avaliação ("Status mudado."). Dados da prospecção: cláusula com o texto e parceiro "Gama Delta Tecnologia Ltda (GDT) · A1.B2C.3D4/0001-93 · ISI de outro DR · R$ 50.000,00" (o CNPJ também aparece). |
| PRO-03 | Passou | Na P-9 (nº 22), Proposta com potencial "Não", prazo 8, bolsistas 0, link: grava; a cláusula entre os feitos com "Não se aplica" e "O potencial de propriedade intelectual é Não.", contada no "5 de 5 feitos". |
| PRO-04 | Passou | Na P-9, parceiro ABI (R$ 10.000,00): "Parceiros de PD&I: Alfa Beta Indústria Ltda é a empresa principal desta prospecção e não pode ser também parceira de PD&I. → Ir" e "Corrija os campos (1): Parceiro → Ir"; o digitado volta (a linha com a ABI, o tipo e o valor); nada gravou. |
| PRO-05 | Passou | GDT vinculada à P-9 em Empresas ("Registro salvo."). Na Proposta, parceiro GDT: "Parceiros de PD&I: Gama Delta Tecnologia Ltda já é uma empresa vinculada a esta prospecção e não pode ser também parceira de PD&I." com "→ Ir". A janela Empresas mostra a coluna Principal com "Sim" para a ABI e "Não" para a GDT (nunca "Nunca"). |
| PRO-06 | Passou | Parceiro "Parceira Exemplo Instituto": Proposta grava. Empresas, ao vinculá-la: "Empresas vinculadas: Parceira Exemplo Instituto já é parceira de PD&I desta prospecção e não pode ser também vinculada. → Ir". |
| PRO-07 | Passou | Na P-9, a seção Empresa ("Preencher") tem só o papel da empresa (jform[papel_principal]); nenhum campo troca a principal. |
| PRO-08 | Passou | Na P-9, potencial "Sim" sem cláusula: 4 de 5 e "Mudar para Em avaliação" desabilitado. Com "Cláusula fictícia de PI": 5 de 5 e a P-9 foi para Em avaliação ("Status mudado."). |

## 3.21 Aceite e quem encerra (etapa 6)

| Passo | Resultado | Observação |
| --- | --- | --- |
| ACE-01 | Passou | PMO na P-4 (nº 17, Proposta em elaboração): edita as seções ("Preencher"), sem "Registrar desistência". A URL do encerramento por desistência volta à ficha com "Você não tem permissão para esta mudança de status." e nada grava (continua Proposta em elaboração). |
| ACE-02 | Passou | lider1 e coord veem "Registrar desistência" na P-4 e a janela abre; fechada sem confirmar, a P-4 continua Proposta em elaboração. |
| ACE-03 | Passou | P-1: "Mudar ABI-011/2026 para Aceita?" com "Aceita é status final: depois, só o contrato, as receitas, a execução e o handoff mudam.", valor final sugerido R$ 460.000,00 e a data de hoje 31/12/2026. Barra "Faltam: Tipo da evidência, Evidência do aceite" com "→ Ir"; não envia (nenhum POST). Quadro "Para chegar a Aceita" com valor final, evidência, data da decisão e valor por fonte (entre os feitos). |
| ACE-04 | Passou | Valor final R$ 540.000,00, "E-mail", evidência "E-mail fictício de hoje, assunto Aceite da proposta"; 600 caracteres colados viram 500; sem anexo. "Aceite gravado: a prospecção mudou para Aceita."; Histórico "Mudança de status" em nome de Líder Fictício Um. |
| ACE-05 | Passou | Editar do Líder Responsável = Negado nas Opções das Prospecções (admin, pela tela). Na P-10 (nº 23): sem Editar nas seções, com "Aceita", "Registrar a recusa" e "Registrar desistência" (e "Preencher" nos itens do quadro); desistência com "Sem retorno": "Encerramento gravado: a prospecção mudou para Desistência.". Editar devolvido (Permitido, como estava). |
| ACE-06 | Passou | Encerrar a prospecção do Líder = Negado. Na P-11 (nº 24), sem "Aceita", recusa ou desistência; o quadro tem valor final, evidência e data sem "Preencher", e "Valor por fonte de receita" com "Preencher". A URL da seção aceite: "Você não tem permissão para esta mudança de status.". Encerrar devolvido (as regras voltaram a como estavam). |
| ACE-07 | Passou | Na P-11, quadro "Para chegar a Aceita": "Dispensar" em valor final, data e valor por fonte (requisitos 28, 30, 31); a evidência (29) não tem. Pela URL trocada para requisito=29, a janela abre e, ao gravar: "Este requisito não se dispensa: ele está inativo ou não tem grupo de dispensa."; nada dispensado. |
| ACE-08 | Passou | P-9 Aceita ("Aceite gravado: a prospecção mudou para Aceita."). Em Registrar demanda: Parceira Exemplo Instituto → "Empresa nova: Sim. Sem contrato anterior nem prospecção Aceita nos últimos 3 anos."; ABI → "Não. Contrato anterior de 01/08/2025, dentro dos 3 anos." Cancelado. |

## 3.22 Encerramento sem conversão

| Passo | Resultado | Observação |
| --- | --- | --- |
| ENC-01 | Passou | P-6 (nº 19, Apresentação): "Registrar desistência" sem causa: nada muda (a janela não grava). Com "Sem retorno", data de hoje e lições "Teste fictício": "Encerramento gravado: a prospecção mudou para Desistência."; cabeçalho "Causa principal Sem retorno" e "Decidida em 31/12/2026". |
| ENC-02 | Passou | Na P-6, a janela Encerramento é só leitura: Status Desistência, Causa principal Sem retorno, Data da decisão 31/12/2026, Lições "Teste fictício" e "Registrado por Líder Fictício Um, 31/12/2026 20:40"; nenhum campo editável. Na ficha, o único "Editar" é o de Observações. |
| ENC-03 | Passou | P-3 (nº 16, Definir fomento): "Registrar desistência", causa escolhida, Cancelar: nada grava (continua Definir fomento). Com "Mudança de prioridade da empresa" e confirmação: Desistência, causa no cabeçalho. |
| ENC-04 | Passou | P-5 (nº 18, Em avaliação): "Registrar a recusa", "Preço/orçamento", confirmado: "Encerramento gravado: a prospecção mudou para Recusada."; cabeçalho Recusada com "Causa principal Preço/orçamento". |
| ENC-05 | Passou | Na exceção da P-4 (nº 17), com Recusada aparecem causa*, data da decisão* (sugerida 31/12/2026) e lições; somem com outro status. Sem a causa, o envio vai ao servidor (o botão tem formnovalidate desde o 1.3.4) e volta "Causa principal: preencha este campo. → Ir" e "Corrija os campos (1): Causa principal → Ir", com o status e o motivo de volta, nada muda (conferido na P-11, que ficou Em avaliação). Com "Escopo/solução técnica": "Status mudado fora do quadro; a exceção está no histórico.", Recusada, causa gravada. O texto do roteiro ("a janela não envia") foi ajustado. |
| ENC-06 | Passou | P-7 (nº 20, Triagem): "Fora do perfil" traz a causa "Fora de perfil", a data de hoje e as lições, com o botão "Salvar e encerrar como Não aderente"; "Encaminhar ou coexecutar" sugere "Outro". Gravou Não aderente ("Prospecção encerrada como Não aderente pela decisão da Coordenação."), causa no cabeçalho. |
| ENC-07 | Passou | leitor na P-8 (nº 21, Demanda(s) identificada(s)) e na P-2 (nº 15, Definir fomento): nenhum botão de Aceita, recusa, desistência, mudança, Editar ou Preencher. |

## 3.23 Aceita, contrato e handoff

| Passo | Resultado | Observação |
| --- | --- | --- |
| ACT-01 | Passou | P-1 (nº 14) Aceita, "Dados da prospecção": a mensagem no alto, com o cadeado (icon-lock): "Prospecção Aceita: os dados das etapas anteriores ficam travados. Só o contrato, as receitas, a delegação da execução e o handoff ainda mudam."; só Observações tem Editar. A URL da seção comercial volta com a mesma mensagem. O Histórico abre (lider1). Nas encerradas sem conversão (Recusada nº 18, Desistência nº 19, Não aderente nº 20), os Dados não têm essa mensagem. As duas ressalvas do 1.3.3 acabaram. |
| ACT-02 | Passou | Sem o contrato, a barra da P-1 tem "Handoff" e não "Delegar a execução" (lider1 e coord). A URL da delegação da execução (coord): "A passagem à execução ainda não está completa: faltam a data de assinatura, o valor por fonte ou a receita por ano.". |
| ACT-03 | Passou | Contrato da P-1: anos 2026 e 2027 sugeridos pelo prazo de 10 meses; com 500.000,00 + 39.999,99: "Faltam R$ 0,01." e grava (receita pendente); com 40.000,00: "Igual ao valor final.", itens feitos (3 de 10), e a barra da coord ganha "Delegar a execução" (o lider1 continua só com Handoff). A assinatura reabre como 31/12/2026, CT-2026-0001. |
| ACT-04 | Passou | pmo na P-1: data futura recusada ("A data não pode ser futura.") e a observação volta; data apagada: "Feito em: preencha este campo. → Ir" e "Corrija os campos (1): Feito em → Ir", com a observação de volta; os seis itens marcados com a data que a janela traz (hoje), "Feito em" e "Por" (PMO Fictício); sem anexo; observação com maxlength 2000. Fim do passo rodado depois do DLE-04 (com a execução aceita): "Handoff concluído em 31/12/2026", 10 de 10, borda verde. |
| ACT-05 | Passou | Rodado depois do DLE-04. Concluído: a P-1 (ABI-011) não está em "Em andamento" e está em "Encerradas". Desmarcar pede motivo ("Desmarcar o item do handoff? O item volta a pendente e o handoff deixa de estar concluído…"): "Item desmarcado; ele volta a pendente."; volta a "Em andamento" e o quadro a 9 de 10. Remarcado: de novo concluído (Encerradas). |
| ACT-06 | Passou | coord e lider2 abrem o Handoff da P-1 e veem os itens (6 de 6), sem Marcar nem Desmarcar. |
| ACT-07 | Passou | P-9 (nº 22): contrato CT-2026-0002 com assinatura de hoje e receitas 200.000,00 + 50.000,00 ("Igual ao valor final."); como coord, "Delegar a execução" (área IA Cognitiva; a P-9 não tem área gravada e a tela pede a área primeiro) sem aviso de troca nem campo do motivo: primeira delegação da execução. |

## 3.24 Delegação da execução

| Passo | Resultado | Observação |
| --- | --- | --- |
| DLE-01 | Passou | P-1: título "Delegar a execução: ABI-011/2026"; campo Área vazio, "Escolha a área"; "A fila aparece depois que você escolhe a área."; sem fila. |
| DLE-02 | Passou | IA Cognitiva: o Líder primeiro, com "Líder desta prospecção" e "Sugerido", carga "0 de 5"; depois a fila de execução da área (Líder Dois). Designar no Líder Um: "Execução delegada. O responsável pela execução muda quando o designado aceitar."; e-mail "Delegação da execução da prospecção ABI-011/2026 aguarda sua resposta" a lider1. Quadro: "Delegada a Líder Fictício Um em 31/12/2026; aguarda o aceite." com "Ver a delegação"; cabeçalho "Execução Líder Fictício Um · Aguarda o aceite". |
| DLE-03 | Passou | lider1 em Minhas delegações: coluna "O quê" com "Execução"; filtro de tipo com Condução e Execução (Execução mostra a ABI-011, Condução nenhuma). Recusa com motivo: "Delegação recusada. Quem delegou recebe o aviso."; e-mail "Delegação da prospecção ABI-011/2026 recusada" a coord; a barra da coord volta a ter "Delegar a execução". Delegada de novo e aceita: "Delegação aceita: você é o responsável pela execução da prospecção."; cabeçalho "Execução Líder Fictício Um"; a linha do quadro feita: "Líder Fictício Um, aceita em 31/12/2026." |
| DLE-04 | Passou | P-1 (execução aceita por lider1), "Delegar a execução", IA Cognitiva: "A execução está com Líder Fictício Um desde 31/12/2026. Uma nova delegação aceita troca o responsável."; "Motivo da troca do responsável" obrigatório, com ⓘ, acima da Área. A linha do Líder Um: "Líder desta prospecção", "Responsável atual", "1 de 5" e "Já é o responsável: não se escolhe de novo", sem "Sugerido" nem "Exige justificativa". "Sugerido" no Líder Fictício Dois (só os dois na fila de execução). |
| DLE-05 | Não se aplica no descartável | Pulado, como o roteiro manda: a fila de execução só tem o sugerido (Líder Dois) e o responsável atual (Líder Um, que não se escolhe). |
| DLE-06 | Passou | Designar o sugerido sem o motivo: "Motivo da troca do responsável: obrigatório para delegar a execução que já foi aceita por alguém." com "→ Ir", que foca o campo (motivo_da_troca); a escolha volta ("Escolhido" no Líder Dois); nada delegado. A 360 px, depois de clicar no motivo e sair dele vazio, o "Designar" ficou na mesma posição (y 582,5 antes, depois de sair e com o botão apertado; clique em dois tempos) e a recusa chegou. Sem rolagem a 360 px. |
| DLE-07 | Passou | Motivo "Troca fictícia: o responsável saiu de férias longas", sem justificativa, Designar o sugerido (Líder Dois): delegada sem pedir justificativa; e-mail a lider2. Depois do aceite, cabeçalho "Execução Líder Fictício Dois". Histórico da P-1 (coord): uma linha "Troca do responsável pela execução: Líder Fictício Um → Líder Fictício Dois" com o motivo; nenhuma "Alteração" para essa troca (a "Alteração" anterior, de lider1, é o primeiro aceite: nulo → Líder Um). |
| DLE-08 | Passou | Trilha (admin), Ação "Troca do responsável pela execução": a linha da P-1 (Prospecção nº 14) com o motivo; o detalhe mostra o motivo e "Pessoa" antes (Líder Fictício Um) e depois (Líder Fictício Dois), com a Execução. |
| DLE-09 | Passou | Opcional, feito: com o value do único "Designar" (Líder Um) trocado pelo colaborador do responsável atual (Líder Dois, 5): "Esta pessoa já é o responsável pela execução desta prospecção: escolha outra pessoa da fila."; nada delegado. |
| DLE-10 | Passou | execucao.limite_por_responsavel = 1 a partir de hoje; em "Delegar a execução" da P-9 (IA Cognitiva), Líder Dois (responsável pela execução da P-1) aparece com "1 de 1", "Cheia" e "Exige justificativa". Em Filas por área › IA Cognitiva › Execução, ele tem "Carga 1 de 1 · Carga cheia" (a execução conta na carga). Limite devolvido a 5. |
| REG-12 | Passou | Rodado depois do DLE-10. Em execucao.limite_por_responsavel, a vigência que valia antes da do DLE-10 (5, semeada) está encerrada e o "Até" mostra 31/12/2026, o último dia em que valeu (a seguinte começou no mesmo dia, às 20:48, por isso não é a véspera). A do DLE-10 também mostra "Até 31/12/2026", pela volta a 5 no mesmo dia. |

## 3.25 Lista de Prospecções e "Minhas"

| Passo | Resultado | Observação |
| --- | --- | --- |
| LIS-01 | Passou | lider1, "Só as minhas" e Em andamento: as abertas em que ele é Líder ou quem registrou (inclusive ABI-001 e ABI-008, hoje conduzidas pelo Líder Dois, registradas por ele); a P-1 (ABI-011) com o handoff concluído fica fora. Com "Todas", entram as encerradas (ABI-011, 013, 014, 015, 016, 017, 007, 005, 006). A 360 px, etiquetas "Tirar o filtro Situação: Todas" e "Tirar o filtro Minhas: Só as minhas" com ×. |
| LIS-02 | Passou | pmo, "Só as minhas" (Em andamento e Todas): só a P-13 (GDT-001), que ele registrou. |
| LIS-03 | Passou | lider2, "Só as minhas": GDT-001 (P-13, Líder Dois), ABI-001, ABI-008 e ABI-003 (que ele conduz); com "Todas", também a P-1 (ABI-011, responsável pela execução desde o DLE-07, encerrada pelo handoff). |
| LIS-04 | Passou | leitor, "Só as minhas": vazia, com "Nenhuma prospecção em que você seja o Líder, o responsável pela execução ou quem registrou a demanda. Tire o filtro Minhas para ver todas." |
| LIS-05 | Passou | lider1, coord e leitor: lista sem mexer nos filtros (sessão nova) com Situação "Em andamento". |
| LIS-06 | Passou | coord (Situação Todas): a busca por "ABI-007/2026", por "007/2026" e por "abi-007" acha a ABI-007/2026 (só ela). |

## 3.26 Sessão

| Passo | Resultado | Observação |
| --- | --- | --- |
| SES-01 | Passou | Tempo de sessão 7 min (trocado no configuration.php do descartável), sessao.minutos_aviso 5. lider1 numa seção da nº 21, digitando a cada minuto por 5 min: a pílula ficou em 'Sessão 7 min' depois de cada digitação (uma leitura, 1,5 s depois de digitar, ainda mostrava 6), sem aviso. Parado, o aviso 'Sua sessão termina em 5 minutos por falta de uso.' com 'Continuar conectado' veio uns 2 minutos depois da última digitação, com a pílula em 'Sessão 5 min'. Tempo de sessão devolvido a 15. |
| SES-02 | Passou | Duas abas (seção aberta e lista): o aviso veio nas duas; 'Continuar conectado' numa tirou o aviso da outra, sem sair. Deixada vencer, as duas foram à entrada com 'A sessão terminou depois de 7 minutos sem uso. Entre de novo.'; recarregada, a entrada mostra de novo. Ficha velha (seção aberta antes de vencer, tempo de sessão 2 min, numa aba sem JavaScript, com os cookies da mesma conta): o Salvar caiu na entrada com 'A sessão terminou depois de 2 minutos sem uso. Entre de novo.' (a falha do 1.3.3, PEN-226, acabou). Depois de entrar de novo e depois de sair pelo menu, a entrada não mostra a mensagem. |
| SES-03 | Passou com ressalva | lider1: a pílula 'Sessão 2 min' tem o texto 'A sessão termina em 2 minutos sem uso' (o prazo mais perto, com o tempo de sessão em 2 na conferência); o menu do usuário mostra 'Sem uso: a sessão termina em 2 minutos \| Limite: amanhã às 13:19' (entrada às 21:19, limite depois da meia-noite). Não conferido à parte que digitar não renova o limite do dia. |
| SES-04 | Não se aplica no descartável | Opcional; não rodado no descartável. |

## 3.27 Permissões de consulta

| Passo | Resultado | Observação |
| --- | --- | --- |
| PER-01 | Passou | leitor: Empresas, Contratos anteriores e Contatos com a lista sem botões e a ficha só leitura (nome no título, nenhum campo editável, só Fechar; no Contato, o subformulário das empresas sem Acrescentar nem Tirar e sem campo editável). A URL task=empresa.edit&id=2 abre a ficha só leitura, sem check-out (a ABI não fica bloqueada). |
| PER-02 | Passou | leitor: a lista e as fichas da A-1 (nº 4), A-4 (nº 8), P-1 (nº 14, Aceita) e P-6 (nº 19) sem nenhuma ação (Registrar demanda, Preencher, Editar, Mudar, Dispensar, Delegar, Designar, Confirmar, Marcar, Minhas delegações nem saídas); as janelas Valor, Trilha, Encerramento e Handoff abrem (200) sem botão de ação. |
| PER-03 | Passou | semprosp abrindo a ficha da P-1 pela URL: 403 "You don't have permission to access this." (frase do núcleo, em inglês pela emulação do pt-BR; no pt-BR oficial, "Você não tem permissão para acessar isto."). |

## 3.28 Celular

| Passo | Resultado | Observação |
| --- | --- | --- |
| CEL-01 | Passou com ressalva | A 360 px, claro e escuro, 48 telas (96 telas×tema) sem rolagem horizontal (scrollWidth 345) e sem erro: Empresas (lista, ficha da ABI, Nova), Contratos anteriores, Contatos (lista, ficha, anonimizado), Colaboradores, Filas por área, Pedidos de privacidade, Prospecções com "Só as minhas", Registrar demanda, questionário, fichas em Triagem, Apresentação, Em avaliação, Desistência e Aceita, as janelas (Dados, Empresas, Histórico, Temperatura, Valor, Trilha, Encerramento, Handoff, exceção) e as seções (Apresentação, Solução técnica, Comercial, Proposta, aceite, encerramento, Contrato), Delegar a condução e a execução, Minhas delegações, Dispensas, Versões do questionário, Parâmetros, Requisitos, Domínios, Trilha e a ficha do parâmetro do ticket; o calendário de uma Nova vigência cabe (x 31 a 359). A pílula da sessão fica na barra inferior (header-items, top 757). A recusa do motivo a 360 px foi vista no DLE-06. Ressalva: nesta rodada não houve registro inativo (a ficha inativa com Mais ações não foi refeita), nem Reordenar, Responder e a página de confirmação do site a 360 px, já vistos a 360 px nos passos COL, DLC-04 e PRI. |

## Achados

1. **DAT-04 (corrigido na 3.57): uma data que não existe podia ser gravada como a do estouro do mês.** Em 1 de 9 envios, 31/02/2025 digitado no contrato anterior gravou 2025-03-03, sem recusa. O calendário do núcleo regrava o `data-alt-value` ao fechar a janela do mês, sem `input` nem `focusout` depois, e o `data.js` da biblioteca só conferia nesses dois eventos; o `onSubmit` do calendário mandava então o dia do estouro. Reproduzido sempre regravando o `data-alt-value` antes do envio. Correção: o `data.js` confere também no `submit`, na captura (antes do `onSubmit` do calendário, que está no formulário). Depois dela: recusa com a mensagem e o digitado de volta em 4 de 4 envios e na reprodução forçada; 28/02/2025 grava; a data escolhida no calendário grava. Vale para todos os campos `Data` (o mesmo script).
2. **Texto do ENC-05 no roteiro:** desde o 1.3.4, o botão da exceção tem `formnovalidate`, e a recusa sem causa vem do servidor, com "→ Ir" e a lista de erros, não da janela. O roteiro foi ajustado.

Ressalvas que já vinham do 1.3.3 e continuam (sem decisão nova): SOL-03 (a janela diz que vai sair e-mail quando a faixa já foi avisada), DLC-10 (a sugestão fechada pelo sistema não aparece em nenhuma tela), TRI-01, PRI-09, CON-06, EMP-02, BLQ-05 (CNPJ e CNAE crus na recusa por posse vencida) e REG-03.

Observações, sem defeito do Prometheus:

- O aviso do ticket ("A faixa máxima … passa do ticket…") aparece em toda carga da ficha, também nas Aceitas.
- A lista de Extensões do núcleo (`com_installer`) mostra a data do manifesto como "30.11.26", pelo formato do pacote de idioma (o pt-BR oficial); é tela do núcleo, fora do DAT-07.
- O balão de check-out do núcleo nas listas mostra a data por extenso do pacote de idioma ("Thursday, 31 December 2026 21:18" no pt-BR emulado).
- Durante o SES-01, o agente limpou check-outs pelo banco; isso soltou o bloqueio do lider1 na nº 21, e a tela mostrou "Você não tem mais o bloqueio deste registro". Foi interferência da conferência, não defeito.
- O SES-02 da ficha velha se fez numa aba sem JavaScript (senão ela mesma iria à entrada ao vencer), com os cookies da mesma conta copiados antes do Salvar.

## Estado deixado

- Tempo de sessão de volta a 15 minutos; `conducao.limite_por_lider` a 20 e `execucao.limite_por_responsavel` a 5.
- Registros fictícios da conferência ficaram no descartável: os contratos anteriores CA-DAT-04 (nº 5) e CA-DAT-04s (nº 6), gravados com 2025-03-03 antes da correção, e CA-DAT-04ok e CA-DAT-04cal; a prospecção nº 5, criada por um script sem conta.
- Contêineres do projeto `conf135` parados (`docker compose stop`), sem apagar volumes.
