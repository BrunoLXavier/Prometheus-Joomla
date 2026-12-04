# Roteiro de verificação da entrega 1 (Base)

## 1. Objetivo

Conferir na AL_XAVIER se a Base do Prometheus em Joomla faz o que a especificação aprovada pede (`docs/especificacoes/2026-12-03-entrega-1-base.md`, Critérios de aceite). Cada linha é um passo: faça a ação, compare com o esperado e marque **Passou** ou **Falhou**. O que falhar vira achado e correção. Só o que passar ganha teste automatizado, no PR de testes da tarefa 1.13 (AGENTS.md, seção 9).

A seção 4 traz os critérios que o agente já conferiu sozinho, com a evidência; não precisam de você.

## 2. Antes de começar

### 2.1 Endereços

| O quê | Endereço |
| --- | --- |
| Administração | <http://localhost:8080/administrator/> |
| Caixa de e-mails de teste (Mailpit) | <http://localhost:8026/> |

Use o Chrome ou o Edge. Para ter duas pessoas ao mesmo tempo, abra um segundo navegador ou uma janela anônima. Para o celular, use as ferramentas do desenvolvedor (F12, modo dispositivo, largura 360).

### 2.2 Contas de teste

Crie em Usuários › Gerenciar › Novo, com nomes e e-mails fictícios (`@exemplo.invalid`) e senhas que você mesmo digita, de 12 caracteres ou mais. A AL_XAVIER precisa de internet: a gravação consulta o serviço de senhas vazadas e, sem resposta, recusa.

| Conta | Grupo |
| --- | --- |
| `admin.teste@exemplo.invalid` | Administrador do sistema |
| `coord.teste@exemplo.invalid` | Coordenação |
| `leitor.teste@exemplo.invalid` | Leitor |

O seu usuário atual (Super Users) continua valendo para tudo; as contas acima servem para ver cada perfil.

### 2.3 Menu

As telas da Base ficam no menu lateral **Prometheus**: Configuração (Domínios, Moedas e cotações), Regras (Parâmetros, Requisitos da transição), Auditoria (Trilha de auditoria, Bloqueios ativos) e Termos (Dicionário, Traduções pendentes).

## 3. Passos

### 3.1 Tema e entrada

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| T-01 | Saia e abra a administração. | Tela de entrada do Prometheus, com fonte Figtree, faixa azul no topo do cartão e "ISI SVP · Firjan SENAI". | |
| T-02 | Entre e abra o menu do usuário (canto superior direito). | Versão do pacote (1.0.0), data da instalação e versão do Joomla. | |
| T-03 | Sistema › Estilos de templates da administração › "Prometheus: administração - Padrão" › Esquema de cores: escolha Claro, grave e veja; depois Escuro (o padrão segue o sistema operacional). | Cores da Firjan SENAI nos dois; texto legível; azul `#00ABE5` só como fundo. | |
| T-04 (`RI-10`) | Em 360 px, abra cada tela do menu Prometheus, o painel, Usuários, Grupos e Opções globais. | Nenhuma rola na horizontal; tabelas largas rolam por dentro; títulos longos terminam em reticências. | |

### 3.2 Domínios e valores

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| D-01 | Domínios › Novo: crie "Teste de verificação", código `teste_verificacao`, e grave. | O domínio aparece na lista. | |
| D-02 | Abra o domínio e crie três valores: A, B e C, com rótulo em pt-BR e en-US; deixe o es-ES vazio no valor C. | Os três aparecem; o es-ES do C mostra um traço. | |
| D-03 (`RF-I18N-004`) | Termos › Traduções pendentes, filtro es-ES. | O valor C aparece com o link do registro; o link abre a ficha dele. | |
| D-04 (`RF-BAS-001`) | Na lista de valores, inative o valor B com o motivo "teste". | Pede motivo; B some da lista; com o filtro Situação = Inativos, ele aparece. | |
| D-05 | Abra a Trilha de auditoria. | Há a inativação de B, com o motivo. | |
| D-06 | Reative B com motivo. | B volta; a reativação entra na trilha. | |
| D-07 (`RD-19`) | Em Moedas, tente inativar ou excluir o BRL (moeda base, protegida). | Recusado, com o motivo. | |
| D-08 | Reordene os valores arrastando a alça. | A nova ordem fica gravada depois de recarregar. | |

### 3.3 Exclusão definitiva

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| E-01 | Como `coord.teste`, abra os valores do domínio de teste. | Não aparece Excluir definitivamente. | |
| E-02 | Em Moedas e cotações › Cotações, registre uma cotação de USD com data de hoje. | Gravada, com quem registrou. | |
| E-03 (`RF-BAS-002`) | Como Administrador, peça a exclusão definitiva do USD. | Recusada, com a lista do que depende (a cotação) e o link. | |
| E-04 (`RF-BAS-002`) | Peça a exclusão definitiva do valor A do domínio de teste. | Pede motivo; apaga; a exclusão entra na trilha com o motivo. | |

### 3.4 Bloqueio de edição

Use duas sessões: você (Super Users) num navegador e `admin.teste` no outro.

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| B-01 | Sessão 1: abra o valor C para editar e deixe aberto. | Abre normalmente. | |
| B-02 (`RF-BAS-004`) | Sessão 2: abra o mesmo valor. | Faixa "Em edição por <nome> desde <hora>", dados só para leitura e o botão "Tentar de novo". A lista mostra o cadeado. | |
| B-03 (`RF-BAS-006`) | Sessão 2 (Administrador): Auditoria › Bloqueios ativos › Encerrar, com motivo. | O bloqueio sai da lista; o encerramento entra na trilha. | |
| B-04 | Sessão 1: tente gravar. | Recusado, com aviso de que o bloqueio foi encerrado; o digitado continua na tela. | |
| B-05 (`RF-BAS-005`) | Regras › Parâmetros: crie vigência de `bloqueio.expira_minutos` = 1 a partir de agora. Sessão 1 abre um valor, fecha a aba do navegador sem gravar; espere 2 minutos; sessão 2 abre e altera o valor e grava. Sessão 1 volta pelo histórico do navegador e tenta gravar. | Recusado; a tela mostra os valores atuais e mantém o que foi digitado. Volte o parâmetro para 15 ao fim. | |

### 3.5 Parâmetros e auditoria

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| P-01 (`RD-07`) | Regras › Parâmetros › `sessao.horas_maximas`: nova vigência com valor 12, início amanhã, motivo "teste". | O valor de hoje continua 16; a lista mostra a próxima vigência; a mudança entra na trilha. | |
| P-02 | Cancele a vigência futura. | Ela sai; o cancelamento entra na trilha. | |
| P-03 (`RD-12`) | Altere o rótulo pt-BR do valor C e grave. Na trilha, abra o evento. | Detalhe com o campo, o antes e o depois. | |
| P-04 | Na trilha, filtre por período, pessoa e ação; depois Exportar. | Os filtros funcionam; o CSV sai com as mesmas linhas. Não há botão de excluir. | |

### 3.6 Grupos, permissões e senha

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| G-01 (`RF-ADM-009`) | Usuários › Grupos: tente excluir Coordenação. | Recusado, com o motivo. | |
| G-02 | Tente excluir o grupo Leitor (tem `leitor.teste`). | Recusado, listando o usuário. | |
| G-03 (`RF-ACL-001`) | Prometheus: configuração › Opções › Permissões: conceda "Excluir definitivamente" à Coordenação e salve. | Recusado; nada é gravado. | |
| G-04 | Troque o grupo de `leitor.teste` para Equipe técnica e grave. | A trilha mostra a mudança de permissão, com os grupos antes e depois. | |
| G-05 (`RF-ACL-006`) | Entre como `leitor.teste`. | Os itens que o perfil não administra não aparecem no menu; a URL direta (`index.php?option=com_prometheus_regras`) é recusada. | |
| G-06 | Em Editar conta, tente a senha `password1234`. | Recusada como senha vazada. | |

### 3.7 Saúde dos plugins

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| S-01 (`RF-TEM-003`) | Sistema › Plugins: desligue "Sistema - Prometheus: ficha" e abra o painel. | Aviso de saúde, dizendo também que as regras dos plugins de usuário deixam de valer. Ligue de volta. | |
| S-02 | Desligue "Fluxo de trabalho - Prometheus: regras das transições" e abra o painel. | Aviso de saúde. Ligue de volta. | |

### 3.8 Dicionário

| # | Ação | Esperado | Resultado |
| --- | --- | --- | --- |
| I-01 | Termos › Dicionário › Novo: crie um termo fictício e grave. | O termo aparece na lista. | |
| I-02 (`RF-I18N-005`) | Importar e exportar › Importar o dicionário versionado. | A prévia mostra o que entra; depois de importar, o termo de I-01 continua lá. | |
| I-03 | Exportar. | Baixa o `dicionario.json` com o termo de I-01. | |

## 4. Conferido pelo agente

| Critério | Como foi conferido |
| --- | --- |
| `RQ-MAN-04` | Os PRs #19 a #30 rodaram todos os checks no CI do GitHub, cada um em menos de 10 minutos. |
| `RQ-MAN-07` | O Deptrac roda com `--fail-on-uncovered` em todo PR; a camada de modelo e tabela não pode depender de `Dominio/` nem de `Aplicacao/`. |
| `RI-22` | Script de contraste com os 38 pares de cor do tema, todos ≥ 4,5:1 (texto) e ≥ 3:1 (componentes); tabela no PR #30. |
| `RI-10` | 35 telas medidas com Playwright a 360 e 1366 px, claro e escuro, sem rolagem horizontal; tabela no PR #30. O passo T-04 repete a conferência por amostragem. |
| `RR-03` | Instalação do pacote 1.0.0 (SHA-256 `5630A5CB…57D1`) na AL_XAVIER em 03/12/2026, Joomla 6.2.0, com cópia antes; a comparação do núcleo com o pacote oficial 6.2.0 saiu 0 (nenhum arquivo alterado, faltando ou sobrando); as pastas ignoradas são só as do Prometheus e do pacote pt-BR. |
| `RD-16` | Nenhum registro da Base grava cotação; o critério é conferido de verdade na entrega que trouxer o primeiro valor em dinheiro. |
| `RN-51` | A Base não tem campo de documento societário, CPF ou signatário; o mascaramento é conferido na entrega que os trouxer. |
| Atualização 1.0.0 → 1.0.1 | Não há 1.0.1 ainda; confere-se na próxima instalação sobre esta. |

## 5. Ao terminar

Responda na conversa com os números que falharam e o que viu. Os que passaram viram testes no PR da tarefa 1.13.
