# Mapeamento do estado atual para o Joomla

Mapeamento de 01/12/2026, segundo passo da migração ([ADR 0003](../decisoes/0003-migracao-para-o-joomla.md)). As decisões do Bruno sobre ele estão no [ADR 0004](../decisoes/0004-decisoes-do-mapeamento-joomla.md) e já estão aplicadas aqui. Cada capacidade dos requisitos está classificada como **nativo do Joomla**, **extensão da comunidade** ou **desenvolver**, com a justificativa, a fonte e se a classificação foi verificada ou é palpite.

## 1. Resultado

- **O núcleo do Joomla cobre a casca, não o negócio.** Contas, grupos, ACL (lista de controle de acesso) com negação por padrão, idiomas com sobreposição pela interface, bloqueio de edição (check-out), agendador de tarefas, modelos de e-mail, autenticação multifator (MFA), cores, logo e modo escuro da administração, ligar e desligar extensões e atualização vêm prontos e foram conferidos no código do Joomla 6.1.4.
- **Quase todo o processo é "desenvolver".** Prospecção, Canvas, cronograma de custos, proposta, delegação, reunião semanal, funil, indicadores, portal, IA, captura de bugs e as 80 regras de negócio não têm equivalente no núcleo nem em extensão que caiba nas regras do projeto. O ganho do Joomla está em não reescrever a base (contas, ACL, idiomas, agendador, painel), que na versão congelada era cerca de um terço do código.
- **Extensões da comunidade entram em três pontos:** backup (Akeeba Backup Core), limite de tentativas de login (Brute Force Stop) e link mágico do portal (SimpleLogin, decisão 6B). Todas a ler antes de instalar, como pede o ADR 0003.
- **Seis achados mudam o plano** (seção 3). O maior: **o Joomla 6.1 já está sem suporte**. O 6.2.0 saiu em 12/10/2026, e a regra do projeto Joomla é que uma minor deixa de ter suporte quando sai a seguinte; o próprio manual marca o 6.1 como "Archived". Decisão 1A: o Prometheus segue a minor atual do Joomla 6.
- **As oito decisões do Bruno** estão na seção 11, com as respostas de 01/12/2026.

Números: 171 requisitos funcionais no catálogo, mais os 20 do Canvas e dos sistemas externos; 80 regras de negócio; 19 regras de dados (RD); 30 de segurança (RS); 11 de IA (RIA). Na seção 5 há 33 linhas de capacidade: 4 nativas e 29 a desenvolver, 6 delas sobre um recurso nativo. As duas extensões estão na seção 8.

## 2. Como ler

| Classe | Quando |
| --- | --- |
| **Nativo** | O núcleo do Joomla 6.1 faz; o nosso código só registra, configura ou chama a interface de programação (API) dele. |
| **Extensão** | Uma extensão mantida da comunidade, gratuita e compatível com o Joomla 6, faz. Entra só depois de lida e aprovada. |
| **Desenvolver** | Código nosso, em componente, plugin ou módulo do pacote `pkg_prometheus`. "Sobre X" diz qual recurso nativo serve de base. |
| **Fora do sistema** | Regra de orientação humana: vai para a wiki, sem código. |

- **Verificado**: conferido na fonte citada (manual oficial do Joomla 6.1, código do núcleo na versão 6.1.4 ou página da extensão), em 01/12/2026.
- **Palpite**: do meu conhecimento ou deduzido, sem conferência na fonte. Precisa de prova antes de entrar no plano.
- As fontes estão na seção 12, pelo código (F01, F02...). O comportamento atual foi lido em `BrunoLXavier/Prometheus` (commit `9ac7c22`), sem alteração.

## 3. Achados que mudam o plano

1. **Joomla 6.1 sem suporte.** "A software release is no longer supported when the next minor release is released" (F19). O 6.1.4 (29/09/2026) foi a última do 6.1; o 6.2.0 saiu em 12/10 e o 6.2.2 em 27/11. Seguir no 6.1 é instalar uma versão sem correção de segurança. Decidido (1A): minor atual do Joomla 6.
2. **O bloqueio de edição nativo não expira em minutos.** O check-out do Joomla mostra quem edita e desde quando, e o Administrador o encerra (F02). A tarefa nativa que solta bloqueios antigos conta o atraso em horas inteiras, com padrão 1 hora (F03). A expiração por falta de sinal de vida em 15 minutos (RF-BAS-005) e a regra "toda escrita exige o bloqueio" (RF-BAS-007) são código nosso.
3. **O workflow nativo não guarda histórico e tem manual incompleto.** O `com_workflow` tem estágios, transições com permissão própria (`core.execute.transition`) e um evento que pode recusar a transição (`onWorkflowBeforeTransition` com `stopTransition`) (F04). Não grava o histórico das transições (RN-73), não tem campos obrigatórios por transição (RN-71) e a página do manual sobre plugin de workflow está marcada como inacabada (F05). Decidido (3A): workflow nativo, depois de uma prova de conceito.
4. **A auditoria nativa não serve como auditoria do Prometheus.** O registro de ações (Action Logs) grava login, falha de login e gravações, sem valores de antes e depois, e o Administrador pode apagá-lo (botão "purge") (F07). O histórico de versões nativo (`Versioning`) guarda a cópia de cada gravação, mas apaga as versões acima do limite configurado (F06). A auditoria com antes e depois, sem expurgo (RD-05, RD-12), continua sob medida.
5. **Arquivos nativos ficam na área pública.** O gerenciador de mídia trabalha com pastas dentro da raiz do site (F17). Os arquivos da prospecção, a 08_Restrito e o armazém do pedido à empresa precisam de armazém próprio fora da área pública, entregue só pela rota que confere a ACL.
6. **Link mágico não existe no núcleo e foi recusado nele.** O pedido para incluí-lo no 6.1 foi fechado em 07/01/2026; os mantenedores sugeriram uma extensão, e um deles o chamou de "insecure by design" (F25). Há uma extensão gratuita (SimpleLogin, F24), de um único mantenedor e sem histórico público de uso. Decidido (6B): usar a SimpleLogin, depois de lido o código.

Outros pontos conferidos: o núcleo não tem proteção contra tentativas repetidas de login (F27); não tem IA nem captura de bugs (F22); o aviso de privacidade nativo pede consentimento com prazo de expiração, mas não versiona o texto nem pede novo aceite a cada versão (F15).

## 4. Peças nativas que o Prometheus usa

| Recurso do Joomla | Substitui na versão congelada | Requisitos | Fonte | Verificação |
| --- | --- | --- | --- | --- |
| Usuários, grupos (vários por usuário) e níveis de acesso | `usuario`, `perfil`, `base/autenticacao` | RF-ADM-001, RS-01, RS-06a | F01, F13 | verificado |
| ACL: ações em `access.xml`, `authorise()`, aba Permissões, negação implícita | `base/acl`, `permissao` | RF-ACL-001, 002, 005; RS-05, RS-07 | F01 | verificado |
| Check-out e check-in, com o Administrador soltando bloqueios | `base/bloqueio` (parte) | RF-BAS-003, 004, 006 | F02, F03 | verificado |
| Arquivos de idioma `.ini` por extensão e sobreposições pela interface | `base/termos` (parte) | RF-I18N-001, 002, 003, 005 | F10 | verificado |
| Agendador (`com_scheduler`), disparado por linha de comando ou pelo agendador "preguiçoso" | `scripts/tarefas-diarias.ts` | RN-23, 45, 50, 59, 70, 75; RF-BUG-004 | F08 | verificado |
| Modelos de e-mail (`com_mails`): assunto e corpo por idioma, com marcadores | parte de `modelo-email` | RF-MOD-004 | F09 | verificado |
| MFA (TOTP, WebAuthn, e-mail, YubiKey) | não havia | RS-01 | F12 | verificado |
| Template Atum: logo, cores para claro e escuro, modo claro, escuro ou do sistema por usuário | `base/tema` (parte) | RF-TEM-001, 002 | F16 | verificado |
| Ligar e desligar extensões; atualização por servidor de atualização do pacote | `base/modulos` | RF-TEM-003, RO-04 | F20 | verificado |
| Componente de privacidade (pedidos de exportação e remoção, plugins por extensão) | não havia | RS-21 (base) | F15 | verificado |
| Datas em UTC (tempo universal coordenado), exibidas no fuso do usuário ou do site | código próprio | RD-06 | F29 | verificado |
| Tours guiados, também para extensões de terceiros | tours guiados nativos do Prometheus (boas-vindas e "Tour" fixo no menu do usuário) e tutoriais da wiki (ADR 0018) | RT-06, RI-59 | F11 | verificado |
| Artigos, categorias e busca inteligente (`com_finder`) | `wiki` (parte) | RF-WIK-001, 003 | F22 | palpite (caber a wiki neles; decisão 5B) |

## 5. Requisitos funcionais por capacidade

| Capacidade | Requisitos | Classe | Como fica no Joomla | Fonte | Verificação |
| --- | --- | --- | --- | --- | --- |
| BAS Inativação e exclusão definitiva | RF-BAS-001, 002 | Desenvolver | O estado publicado ou não publicado das tabelas serve de base, mas motivo, auditoria, a lixeira fora do alcance do usuário e a verificação de dependências antes da exclusão são nossos | F02 | palpite (a lixeira e a exclusão nativas não conferem dependências) |
| BAS Bloqueio de edição | RF-BAS-003 a 007 | Desenvolver sobre o check-out | 003, 004 e 006 nativos; expiração sem sinal de vida, aviso a quem editava, auditoria do encerramento e bloqueio exigido em transição e ação em massa são nossos | F02, F03 | verificado |
| BAS Dinheiro e domínios | RF-BAS-008, 009 | Desenvolver | Não há tipo monetário nem cadastro genérico de listas com valores protegidos | F28 | verificado (lista de campos padrão) |
| ADM Usuários e perfis | RF-ADM-001, 005 a 012 | Nativo | Perfis são grupos do Joomla, com o comportamento nativo (decisão 4A, RF-ADM-005 a 011 reescritos); um plugin pequeno recusa a exclusão dos três perfis protegidos e de perfil com usuários | F01, F13 | palpite (comportamento fino do cadastro de grupos) |
| ADM Parâmetros com vigência | RF-ADM-002, RF-REG-001, 005 | Desenvolver | As opções dos componentes não têm vigência; parâmetros viram tabela própria | F01 | palpite |
| ADM Domínios | RF-ADM-003 | Desenvolver | Ver BAS | — | palpite |
| ADM e ACL Auditoria | RF-ADM-004, RF-ACL-003 | Desenvolver sobre o registro de ações | Antes e depois em tabela própria, sem exclusão; o registro de ações nativo continua para login e falha de login | F06, F07 | verificado |
| ACL Controle de acesso | RF-ACL-001, 002, 005 | Nativo | Ações personalizadas em `access.xml`; "só nos próprios" do Joomla é por autor (`core.edit.own`), e a do Prometheus é pelo Líder e pela equipe, que fica em código | F01 | verificado |
| ACL Semente e menus | RF-ACL-004, 006 | Desenvolver | Semente da matriz de responsabilidades (RACI) do manual no script de instalação; menus e botões conferem `authorise()` | F01 | verificado |
| I18N Idiomas e termos | RF-I18N-001, 002, 003, 005 | Nativo | `.ini` em pt-BR, en-US e es-ES por extensão; sobreposições em Sistema › Idiomas | F10 | verificado; a queda para PT-BR quando falta a tradução (RF-I18N-003) é nativa desde a 6.2, pela cadeia de queda nas opções do `com_languages` (conferido em `libraries/src/Language/Language.php` da 6.2.2) |
| I18N Pendências e dicionário | RF-I18N-004, 006 | Desenvolver | Lista de traduções que faltam e de sinônimos proibidos; dicionário como cadastro, com o arquivo versionado (decisão 8B) | — | verificado (não há equivalente) |
| ORG Cadastros | RF-ORG-001 a 007 | Desenvolver | Componente com empresa, unidade, colaborador, contratos anteriores e Classificação Nacional de Atividades Econômicas (CNAE) | F28 | verificado (não há equivalente) |
| PRO Prospecção | RF-PRO-001 a 014 | Desenvolver sobre `com_workflow` | Status como estágio do workflow e transição pelo evento que recusa; ficha, seções, quadro da etapa e histórico são nossos | F04, F05 | verificado (API); palpite (esforço; prova de conceito da decisão 3A) |
| DEM Demanda e questionário | RF-DEM-001 a 014 | Desenvolver | Questionário versionado, pontos e qualificação | — | verificado (não há equivalente) |
| DEL Delegação e fila | RF-DEL-001 a 009 | Desenvolver | Fila, carga, aceite | — | verificado (não há equivalente) |
| NDA (acordo de confidencialidade) | RF-NDA-001 a 006 | Desenvolver | Registro, datas, alerta (tarefa do agendador) | F08 | verificado |
| CAN Canvas | RF-CAN-001 a 008 | Desenvolver | Blocos, versões, revisão no portal | — | verificado (não há equivalente) |
| EXT Sistemas externos e pedido à empresa | RF-EXT-001 a 012 | Desenvolver | Página de apoio, arquivo gerado, pedido no portal e revisão | — | verificado (não há equivalente) |
| APR, TEC, COM | RF-APR-001, RF-TEC-001 a 003, RF-COM-001, 002 | Desenvolver | Registros e validações do processo | — | verificado (não há equivalente) |
| PRP Proposta | RF-PRP-001 a 008 | Desenvolver | Versões, submissões, concessão, filtro da RN-18 | — | verificado (não há equivalente) |
| ENC Encerramento e handoff | RF-ENC-001 a 005 | Desenvolver | Causa, evidência do aceite, checklist D-15 | — | verificado (não há equivalente) |
| CUS Cronograma de custos | RF-CUS-001 a 006 | Desenvolver | Montagem, Risco de P&D (pesquisa e desenvolvimento), preço em decimal exato | — | verificado (não há equivalente) |
| ACO Acompanhamento e reunião semanal | RF-ACO-001 a 011 | Desenvolver | Listas com filtros no padrão do Joomla; exportação, pendências, pauta e condução da reunião são nossas | F18 | verificado; palpite na falta de exportação nativa de listas |
| PAI Painéis | RF-PAI-001 a 009 | Desenvolver | O painel nativo da administração é montado pelo Administrador com módulos por posição; bloco pessoal por usuário não existe | F18 | verificado |
| REG Motor de regras | RF-REG-002 a 004 | Desenvolver sobre `com_workflow` | Transições pelo workflow; campos obrigatórios por transição, dispensas e auditoria das mudanças em tabela própria | F04 | verificado |
| MOD Modelos de e-mail | RF-MOD-001 a 005 | Desenvolver sobre `com_mails` | Texto dos E-xx nos modelos nativos, lido sem enviar (`MailTemplate::getTemplate`); `mailto:`, registro do envio, destinatários e áreas de e-mail são nossos | F09 | verificado |
| DOC Documentos | RF-DOC-001 a 004 | Desenvolver | Formulário, prévia em HTML e folha de estilo (CSS) de impressão para o PDF do navegador (RR-09) | — | verificado (não há equivalente) |
| SHP Arquivos da prospecção | RF-SHP-001 a 005 | Desenvolver | Armazém fora da área pública, rota com ACL, gravação de áudio | F17 | verificado |
| POR Portal | RF-POR-001 a 008 | Desenvolver | No site, com template filho do Cassiopeia; convidado é usuário de um grupo sem acesso à administração; link mágico pela extensão SimpleLogin (decisão 6B); marca-d'água, link assinado e auditoria das visualizações são nossos | F01, F24, F25 | verificado |
| IA Chat | RIA-01 a 11 | Desenvolver | O núcleo 6.1 não tem IA | F22 | verificado |
| BUG Captura de bugs | RF-BUG-001 a 005 | Componente compartilhado | O núcleo não tem; vem do `com_achados`, construído no projeto do site do Centro de Tecnologia (ADR 0014), com as diferenças na PEN-202 | F22 | decidido (ADR 0014) |
| WIK Wiki | RF-WIK-001 a 007 | Desenvolver sobre artigos e busca | Artigos editáveis no Joomla, com a carga inicial do markdown (decisão 5B); páginas das regras, trilhas e links das telas são nossos | F22 | palpite (PEN-199) |
| TEM Temas e módulos | RF-TEM-001 a 004 | Nativo | Atum e Cassiopeia; extensões ligáveis; página inicial pelo menu | F16, F20 | verificado; palpite na página inicial por item de menu |

Capacidades sem requisito funcional próprio, só regras: FUN, IND, SIM e EMB. Ficam na seção 6, todas "desenvolver".

## 6. Regras de negócio (RN-01 a RN-80)

| Grupo | Regras | Classe | Como fica | Fonte | Verificação |
| --- | --- | --- | --- | --- | --- |
| Validação de transição configurável no motor | RN-06, 08, 09, 10, 12, 16, 17, 21, 25, 28, 30, 31, 33, 34, 35, 42, 44, 54, 55, 56, 57, 58, 60, 63, 71, 80 | Desenvolver sobre `com_workflow` | Cada requisito é uma classe na linguagem PHP avaliada no `onWorkflowBeforeTransition`, lendo os parâmetros com vigência | F04 | verificado (o evento recusa); palpite (cabem todos) |
| Validação estrutural | RN-01, 02, 22, 26, 27, 29, 36, 72, 79 | Desenvolver | Regras no modelo e na tabela do componente | — | verificado (não há equivalente) |
| Cálculo | RN-04, 11, 13, 14, 32, 37, 41, 43, 61, 67, 70, 73, 76, 78 | Desenvolver | Decimal exato; a RN-73 (histórico) não existe no workflow nativo | F04 | verificado |
| Alerta e prazo | RN-23, 45, 50, 53, 59, 65, 66, 74, 75 | Desenvolver sobre `com_scheduler` | Tarefas nossas no agendador nativo | F08 | verificado |
| Exibição | RN-18, 51 | Desenvolver | Filtro único e armazém restrito (seção 8) | — | verificado (não há equivalente) |
| Orientação com implementação | RN-03, 20, 38, 39, 40, 64, 77 | Desenvolver | Registros que a versão congelada já implementa (concessão, decisão da fila esgotada, handoff, reunião, evidência do aceite) | — | verificado (não há equivalente) |
| Orientação humana | RN-05, 07, 15, 19, 24, 46, 47, 48, 49, 52, 62, 68, 69 | Fora do sistema | Wiki; no máximo um lembrete na tela | — | — |

## 7. Regras de dados

| Regra | Requisitos | Classe | Como fica | Fonte | Verificação |
| --- | --- | --- | --- | --- | --- |
| Ninguém apaga, só inativa | RD-10, RD-14, RF-BAS-001, 002 | Desenvolver | Sem `core.delete` para nenhum grupo além do Administrador; inativação com motivo; exclusão definitiva com verificação de referências | F01 | verificado (a ACL permite tirar a ação); palpite (o resto) |
| Bloqueio de edição | RF-BAS-003 a 007 | Desenvolver sobre o check-out | Ver achado 2 | F02, F03 | verificado |
| Dinheiro | RD-08, RD-15 a 18 | Desenvolver | `DECIMAL` no MySQL ou MariaDB e cálculo com BCMath ou biblioteca de dinheiro no PHP | — | palpite (escolha da biblioteca vai ao plano) |
| Listas por domínio | RD-19 | Desenvolver | Componente de domínios | — | palpite |
| Parâmetros com vigência | RD-07, RF-REG-005 | Desenvolver | Tabela de parâmetros | — | palpite |
| Datas com fuso | RD-06 | Nativo | Joomla grava em UTC e mostra no fuso do usuário; o padrão do site fica America/Sao_Paulo | F29 | verificado |
| Auditoria e histórico sem expurgo | RD-05, RD-12 | Desenvolver | Ver achado 4; desligar a tarefa nativa que apaga registros de ações antigos | F06, F07 | verificado |
| Dicionário, classificação, marcos, qualidade | RD-01, 02, 09, 11, 13 | Desenvolver | Tabelas e relatórios do componente | — | verificado (não há equivalente) |
| Dados pessoais de contato | RD-03, RD-04 | Desenvolver sobre o componente de privacidade | Finalidade e anonimização por um plugin de privacidade nosso | F15 | verificado (a base); palpite (anonimizar sem quebrar a auditoria) |

## 8. Regras sensíveis

| Regra | Requisitos | Classe | Como fica | Fonte | Verificação |
| --- | --- | --- | --- | --- | --- |
| RN-18: filtro único do que sai à empresa | RN-18, RS-13, RF-PRP-006, RF-DOC-003, RF-POR-007 | Desenvolver | Um serviço do componente por onde passam documento, portal e e-mail | — | verificado (não há equivalente) |
| Portal | RS-05a, RS-06a, RS-15, RS-24, RF-POR-001 a 008 | Desenvolver | Grupo e nível de acesso do convidado são nativos; link mágico pela SimpleLogin; data limite, marca-d'água, link assinado, auditoria e aviso de privacidade versionado são nossos | F01, F15, F24, F25 | verificado |
| IA | RS-16, RS-17, RIA-01 a 11 | Desenvolver | Leitura com a ACL de quem pergunta, política de saída, chaves cifradas | F22 | verificado |
| RN-51: documentos restritos | RN-51, RD-03, RF-NDA-005, RF-SHP-004 | Desenvolver | Subpasta 08_Restrito no armazém próprio, com ação de ACL própria e download auditado | F17 | verificado |
| Arquivos | RS-14, RF-SHP-002, 003 | Desenvolver | Armazém fora da área pública; tipo real e tamanho conferidos; sempre como anexo | F17 | verificado |
| Permissão | RS-05, RS-06, RS-06b, RS-06c, RS-07 | Nativo | `authorise()` em todo controlador; gestão da ACL e dos usuários só no grupo Administrador | F01 | verificado; palpite em RS-06b (só quem é Super User mexe em Super User) |
| Auditoria | RS-08, RS-09 | Desenvolver sobre o registro de ações | Login e falha de login pelo nativo; o resto na auditoria própria | F07 | verificado |
| Autenticação | RS-01, RS-02, RS-03 | Nativo, com complemento | Senhas com bcrypt (padrão) ou Argon2id e tamanho mínimo configurável são nativos; conferência de senha vazada, limite de horas por dia e inatividade da sessão são nossos (`plg_user_prometheussenha`, que conta o tempo sem uso com o tempo de sessão da Configuração Global, porque o keepalive nativo das telas de edição renova a sessão do Joomla), com o aviso do fim e o "Continuar conectado" no `tpl_prometheus_admin` (decisão 7B, ADR 0017) | F13, F14 | verificado |
| Tentativas de login | RS-04 | Extensão | Brute Force Stop: gratuita, Joomla 6, bloqueia o IP após falhas; o Admin Tools não conta falhas de login, segundo o próprio desenvolvedor | F23, F27 | verificado (página); palpite (qualidade do código) |
| Backup | RS-12, RO-01, RO-02 | Extensão | Akeeba Backup Core: gratuito, compatível com Joomla 6.0 a 6.2 na versão 10.5.1 | F26 | verificado (compatibilidade); palpite (cifragem do arquivo na edição gratuita) |

Demais requisitos externos e de operação: e-mail interno (RX-02) e o protocolo seguro HTTPS (RS-10) são configuração nativa; consulta do Cadastro Nacional da Pessoa Jurídica, CNPJ (RX-03), exportação (RX-06), verificação de saúde (RO-03) e versão do pacote na tela (RO-06) são "desenvolver", palpite; entrada pelo login único corporativo, SSO (RX-01), fica para depois, com o plugin nativo do diretório (LDAP) ou uma extensão de OpenID Connect (OIDC), palpite.

## 9. Pendências abertas da versão congelada

O ADR 0003 pede que as pendências que importam entrem no mapeamento.

| Pendência | Destino na versão em Joomla |
| --- | --- |
| PEN-004 (limite de login por IP atrás de proxy) | Entra com RS-04: a extensão de força bruta precisa do IP real atrás do proxy reverso |
| PEN-006 (anonimização na auditoria) | Entra com RD-04 e RS-21, no desenho da auditoria própria |
| PEN-140 (arquivos sem a TI) | Já resolvida no desenho (armazém próprio); entra com SHP |
| PEN-177 (ícone de notificações) | Continua ideia; avaliar o componente de mensagens nativo quando for planejada |
| PEN-183 (nome do arquivo e termos aparecendo) | Entra na especificação de SHP e de parâmetros |
| PEN-147, 150, 151, 154, 185 (polimentos da pilha TypeScript) | Ficam com a versão congelada; não se aplicam |
| PEN-076, PEN-131 (semente e migração da pilha TypeScript) | Ficam com a versão congelada; a regra de expandir e contrair migrações vai ao plano |

## 10. Revisão dos requisitos da PEN-198

| Requisito | Situação no Joomla | O que foi feito |
| --- | --- | --- |
| RR-07 Integração contínua (CI) nos runners do GitHub | Vale | Nada |
| RR-13 Testes após verificação humana | Vale (AGENTS.md, seção 9) | Nada |
| RR-16, RQ-MAN-03, 07, 08 Clean Architecture e SOLID | O padrão do Joomla é MVC (modelo, visão e controlador) com injeção de dependência; "dependency-cruiser", "Drizzle" e "Next.js" não existem aqui | Decisão 7A com Clean Architecture: RR-16, RQ-MAN-03, 07 e 08 reescritos (ADR 0004) |
| RQ-MAN-02 Tamanho de arquivos e funções | Os limites continuam (AGENTS.md, seção 7) | Medida reescrita: verificação no CI pela ferramenta do plano |
| RQ-MAN-09 e RI-48 Padrão de telas no CI | `pnpm padrao` não existe; o padrão nasce com a skill e o mockup | Ficam para o plano da migração |
| RR-18 e R20 Merge com CI verde | Vale para documentação (AGENTS.md, seção 10); para código, sai do plano | Ficam para o plano |
| R15 Sem testes até a onda 5 | Já anotado em 01/12 | Nada |
| R16 Node e Cloudflare Workers | Não se aplica | Descartado |
| Seção 5 do arquivo 15 (Vitest, Playwright) | O manual do Joomla usa PHPUnit e Cypress nos testes do núcleo (F21) | Marcada como histórica; a estratégia sai do plano |
| RF-I18N-006 Dicionário como cadastro | Hoje é o arquivo `docs/termos/dicionario.json` | Decisão 8B: volta a ser cadastro, com o arquivo como padrão versionado |
| RT-04, RT-08, RO-09 (pilha, implantação e log da AL_XAVIER) | Também são da pilha TypeScript, e não estavam na lista | Acrescentados à PEN-198 |
| Referências a `src/`, Drizzle, `pnpm`, Next.js, decimal.js | Descrevem a versão congelada (AGENTS.md, seção 2) | Ficam como estão; cada uma é reescrita na especificação da capacidade em Joomla |

## 11. Decisões do Bruno

Perguntas feitas em entrevista numerada, com recomendação. Resposta do Bruno em 01/12/2026: **1A 2A 3A 4A 5B 6B 7A com Clean Architecture 8B**. As respostas estão aplicadas nos requisitos, no `AGENTS.md` e no [ADR 0004](../decisoes/0004-decisoes-do-mapeamento-joomla.md), que altera a versão fixada no ADR 0003. Na 7A, "com Clean Architecture" quer dizer que as classes puras de regras e cálculos se organizam em domínio, casos de uso e portas, e o MVC do Joomla é a camada de interface.

1. **Versão do Joomla.** A) Seguir a minor atual do Joomla 6 (hoje 6.2) e atualizar a cada minor; B) manter o 6.1 fixo; C) começar no 6.2 e congelar nele. Recomendo A: só a minor atual recebe correção de segurança (F19).
2. **Onde os internos trabalham.** A) Na administração do Joomla, com o template Atum, e o site só para o portal; B) tudo no site, com template próprio; C) misto. Recomendo A: listas, edição com check-out, ACL, workflow e painel vêm prontos lá.
3. **Status e transições.** A) `com_workflow` com plugin de requisitos, depois de uma prova de conceito; B) motor próprio, portado da versão congelada; C) workflow só para o quadro, motor próprio para os requisitos. Recomendo A: o outro setor configura o quadro num painel conhecido; a prova cobre o manual incompleto.
4. **Perfis.** A) Grupos nativos, reescrevendo RF-ADM-005 a 011 para o comportamento do Joomla e protegendo os três perfis por plugin; B) grupos nativos e código para reproduzir tudo; C) cadastro de perfis próprio. Recomendo A: menos código onde o Joomla já resolve.
5. **Wiki.** A) O markdown do repositório é importado em artigos, só leitura no Joomla, com a busca nativa; B) artigos editáveis no Joomla, que passa a ser a fonte; C) componente próprio que mostra o markdown. Recomendo A: o repositório continua a fonte e o Joomla mostra.
6. **Link mágico e tentativas de login.** A) Plugin de link mágico nosso e Brute Force Stop depois de lido; B) SimpleLogin e Brute Force Stop depois de lidos; C) os dois nossos. Recomendo A: o link mágico é a porta do portal e a extensão tem um só mantenedor.
7. **Arquitetura do código (RR-16 e RQ-MAN).** A) MVC do Joomla com as regras e os cálculos em classes PHP puras, testáveis sem banco; B) Clean Architecture completa sobre o Joomla; C) só o MVC do Joomla. Recomendo A: mantém o domínio testável sem brigar com o framework.
8. **Dicionário de termos (RF-I18N-006).** A) Fica só o arquivo `docs/termos/dicionario.json`, conferido na revisão; B) volta a ser cadastro no sistema; C) cadastro no sistema exportado para o arquivo. Recomendo A: os termos de interface já se editam pelas sobreposições nativas.

## 12. Fontes

Manual: repositório `joomla/Manual`, commit `40a886e` (24/11/2026), pasta `versioned_docs/version-6.1`. Código: `joomla/joomla-cms`, etiqueta `6.1.4`.

| Código | Fonte |
| --- | --- |
| F01 | [Manual 6.1, ACL e permissões](https://github.com/joomla/Manual/blob/40a886e19798c0520a03cb45eff67bbd1aee7d71/versioned_docs/version-6.1/general-concepts/acl/acl-permissions.md) |
| F02 | [Manual 6.1, tutorial de componente, edição e check-out](https://github.com/joomla/Manual/blob/40a886e19798c0520a03cb45eff67bbd1aee7d71/versioned_docs/version-6.1/building-extensions/components/component-development-tutorial/step07-admin-edit.md) |
| F03 | [Tarefa nativa de check-in (atraso em horas)](https://github.com/joomla/joomla-cms/blob/6.1.4/plugins/task/globalcheckin/src/Extension/Globalcheckin.php) |
| F04 | [Classe `Workflow` (permissão e evento da transição)](https://github.com/joomla/joomla-cms/blob/6.1.4/libraries/src/Workflow/Workflow.php) |
| F05 | [Manual 6.1, plugin de workflow (página inacabada)](https://github.com/joomla/Manual/blob/40a886e19798c0520a03cb45eff67bbd1aee7d71/versioned_docs/version-6.1/building-extensions/plugins/plugin-examples/workflow-plugin.md) |
| F06 | [Histórico de versões (`Versioning`)](https://github.com/joomla/joomla-cms/blob/6.1.4/libraries/src/Versioning/Versioning.php) |
| F07 | [Registro de ações: eventos](https://github.com/joomla/joomla-cms/blob/6.1.4/plugins/actionlog/joomla/src/Extension/Joomla.php) e [exclusão](https://github.com/joomla/joomla-cms/blob/6.1.4/administrator/components/com_actionlogs/src/Controller/ActionlogsController.php) |
| F08 | [Agendador pela linha de comando](https://github.com/joomla/joomla-cms/blob/6.1.4/libraries/src/Console/TasksRunCommand.php) e [componente](https://github.com/joomla/joomla-cms/tree/6.1.4/administrator/components/com_scheduler) |
| F09 | [Manual 6.1, e-mail e modelos](https://github.com/joomla/Manual/blob/40a886e19798c0520a03cb45eff67bbd1aee7d71/versioned_docs/version-6.1/general-concepts/mail.md) e [`MailTemplate`](https://github.com/joomla/joomla-cms/blob/6.1.4/libraries/src/Mail/MailTemplate.php) |
| F10 | [Sobreposições de idioma](https://github.com/joomla/joomla-cms/blob/6.1.4/administrator/components/com_languages/src/Model/OverrideModel.php) |
| F11 | [Manual 6.1, criar tours guiados](https://github.com/joomla/Manual/blob/40a886e19798c0520a03cb45eff67bbd1aee7d71/versioned_docs/version-6.1/general-concepts/guided-tours/creating-tours.md) |
| F12 | [Plugins de MFA](https://github.com/joomla/joomla-cms/tree/6.1.4/plugins/multifactorauth) |
| F13 | [Opções de senha](https://github.com/joomla/joomla-cms/blob/6.1.4/administrator/components/com_users/config.xml) e [`UserHelper`](https://github.com/joomla/joomla-cms/blob/6.1.4/libraries/src/User/UserHelper.php) |
| F14 | [Configuração padrão da sessão](https://github.com/joomla/joomla-cms/blob/6.1.4/installation/configuration.php-dist) |
| F15 | [Componente de privacidade](https://github.com/joomla/joomla-cms/tree/6.1.4/administrator/components/com_privacy), [consentimento](https://github.com/joomla/joomla-cms/blob/6.1.4/plugins/system/privacyconsent/privacyconsent.xml) e [expiração](https://github.com/joomla/joomla-cms/blob/6.1.4/plugins/task/privacyconsent/forms/privacyconsentForm.xml) |
| F16 | [Template Atum: parâmetros](https://github.com/joomla/joomla-cms/blob/6.1.4/administrator/templates/atum/templateDetails.xml) e [modo de cor por usuário](https://github.com/joomla/joomla-cms/blob/6.1.4/administrator/templates/atum/component.php) |
| F17 | [Armazenamento local da mídia](https://github.com/joomla/joomla-cms/blob/6.1.4/plugins/filesystem/local/local.xml) |
| F18 | [Manual 6.1, painéis](https://github.com/joomla/Manual/blob/40a886e19798c0520a03cb45eff67bbd1aee7d71/versioned_docs/version-6.1/general-concepts/dashboard.md) |
| F19 | [Manual, ciclo de lançamentos](https://github.com/joomla/Manual/blob/40a886e19798c0520a03cb45eff67bbd1aee7d71/versioned_docs/version-6.1/development-strategy/software-release-cycle.md) e [versões do manual (6.1 "Archived")](https://github.com/joomla/Manual/blob/40a886e19798c0520a03cb45eff67bbd1aee7d71/docusaurus.config.js) |
| F20 | [Manual 6.1, pacote](https://github.com/joomla/Manual/blob/40a886e19798c0520a03cb45eff67bbd1aee7d71/versioned_docs/version-6.1/building-extensions/install-update/installation/package.md) e [manifesto](https://github.com/joomla/Manual/blob/40a886e19798c0520a03cb45eff67bbd1aee7d71/versioned_docs/version-6.1/building-extensions/install-update/installation/manifest.md) |
| F21 | [Manual 6.1, testes automatizados](https://github.com/joomla/Manual/tree/40a886e19798c0520a03cb45eff67bbd1aee7d71/versioned_docs/version-6.1/testing/automated) |
| F22 | [Componentes](https://github.com/joomla/joomla-cms/tree/6.1.4/administrator/components) e [plugins](https://github.com/joomla/joomla-cms/tree/6.1.4/plugins) do núcleo 6.1.4 |
| F23 | [Brute Force Stop no diretório de extensões do Joomla (JED)](https://extensions.joomla.org/extension/brute-force-stop/): versão 1.5.2, 26/04/2026, Joomla 3 a 6, gratuita, GPL |
| F24 | [SimpleLogin no JED](https://extensions.joomla.org/extension/simplelogin/) e [no GitHub](https://github.com/adstam/simplelogin): link de uso único por e-mail, Joomla 5 e 6, gratuita, GPL, um mantenedor |
| F25 | [Pedido "[6.1] magic login plugin", fechado em 07/01/2026](https://issues.joomla.org/tracker/joomla-cms/46116) |
| F26 | [Akeeba Backup, downloads oficiais](https://www.akeeba.com/download/official/akeeba-backup): 10.5.1, 26/11/2026, Joomla 6.0 a 6.2, edição Core gratuita |
| F27 | [Suporte do Admin Tools, força bruta no Joomla 6](https://www.akeeba.com/support/admin-tools/42954-brute-force-login-protection-on-joomla-6---current-recommended-configuration.html) |
| F28 | [Manual 6.1, campos padrão de formulário](https://github.com/joomla/Manual/blob/40a886e19798c0520a03cb45eff67bbd1aee7d71/versioned_docs/version-6.1/general-concepts/forms-fields/standard-fields/index.md) |
| F29 | [Manual 6.1, classe de data e fuso](https://github.com/joomla/Manual/blob/40a886e19798c0520a03cb45eff67bbd1aee7d71/versioned_docs/version-6.1/general-concepts/classes/date.md) |
