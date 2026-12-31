# 08. Segurança e privacidade

Base: OWASP ASVS 5.0 (alvo: **nível 2**, adequado a aplicação interna com dados de negócio e pessoais); LGPD (Lei 13.709/2018); OWASP Top 10 (2025). A segurança fica separada da qualidade porque tem verificação própria (revisão de segurança por PR) e risco jurídico.

## 1. Autenticação (contas locais sem MFA no início)

| ID | Nome | Enunciado | Prior. |
| --- | --- | --- | --- |
| RS-01 | Conta local dos internos | Usuários internos entram com conta local (e-mail e senha), sem MFA no início; a biblioteca de autenticação escolhida deve permitir ligar MFA e SSO depois sem refazer as contas. | Deve |
| RS-02 | Guarda das senhas | Senhas guardadas com algoritmo de derivação lento (Argon2id ou bcrypt), mínimo de 12 caracteres, verificação contra senhas vazadas conhecidas. Se a verificação de senhas vazadas não responder, a definição ou troca de senha é recusada. | Deve |
| RS-03 | Expiração da sessão | Sessões devem expirar pelo limite do dia (`sessao.horas_maximas`, contado da entrada) e pela inatividade (`sessao.minutos_inatividade`); sair encerra a sessão no servidor. O cabeçalho mostra quanto falta para a sessão terminar sem uso e o limite do dia; `sessao.minutos_aviso` antes do fim, a faixa avisa e oferece "Continuar conectado", que renova só a inatividade, pela mesma conferência do servidor, e nunca passa do limite do dia (pelo limite do dia, o aviso vem sem o botão); com uma janela ampliada aberta, que cobre a faixa, o aviso aparece no topo do corpo dela, e só lá. O limite do dia nunca se renova, porque é a proteção contra o uso de um cookie roubado: sem ele, quem tem o cookie o manteria vivo para sempre. Só o que a pessoa faz conta como uso (navegar, gravar, ações do servidor e "Continuar conectado"); o sinal de vida do bloqueio de edição só confere a sessão, sem renová-la, e, vencida a sessão, é recusado e o bloqueio expira sozinho (`bloqueio.expira_minutos`). Com várias abas abertas, elas dividem o instante da última atividade (só esse instante e o limite do dia, no `localStorage`), de modo que a aba parada não avisa nem vence enquanto outra mantém a sessão viva. Ao vencer, e também ao sair de um formulário sem gravar (RI-55), os campos alterados e não gravados dos formulários (também o campo do Canvas em reunião que ainda não perdeu o foco) ficam guardados só neste navegador, por usuário e tela, por `sessao.dias_do_rascunho`, sem senhas, arquivos nem nada do portal do convidado; ao abrir a mesma tela depois de entrar, a pessoa recupera ou descarta (o que estava no Canvas em reunião reabre a janela e, com a reserva do registro, volta ao campo, com o foco, e sair do campo grava como sempre; sem a reserva, fica guardado); uma nova saída junta-se ao que já estava guardado, e o prazo conta da primeira vez, e gravar ou cancelar um formulário tira do rascunho só o dele; "Sair" apaga os rascunhos da pessoa neste navegador e encerra as outras abas dela abertas nele: cada uma vai à entrada, sem pergunta e sem guardar rascunho (o aviso entre abas usa o mesmo canal da atividade e só leva o usuário e um carimbo); as abas de outra pessoa no mesmo navegador não são afetadas. Na versão em Joomla (decisão do Bruno de 14/12/2026, PEN-210): a inatividade é o tempo de sessão da Configuração Global, sem `sessao.minutos_inatividade`; digitar num formulário conta como uso (o script avisa o servidor no máximo uma vez por minuto) e não renova o limite do dia; o cabeçalho mostra a contagem até o prazo mais perto e o menu do usuário, os dois prazos; não há rascunho no navegador nem "Sair" que encerre as outras abas. Toda aba que volta à entrada porque a sessão venceu mostra o motivo do fim; ele some quando a pessoa entra de novo ou sai pelo menu (decisão 4B, ADR 0023, PEN-226). | Deve |
| RS-04 | Limite de tentativas | Tentativas de login com limite por usuário e por IP, sem revelar se o usuário existe. | Deve |
| RS-05a | Link mágico do portal | Usuários externos (portal da empresa) entram por link mágico enviado ao e-mail do convite, com validade curta e cancelável; o portal só abre em produção com backup ligado. | Deve |

## 2. Autorização (ACL por componente, ação e perfil)

| ID | Nome | Enunciado | Prior. |
| --- | --- | --- | --- |
| RS-05 | Verificação no servidor | Toda ação do servidor deve verificar o perfil do usuário; esconder o botão na tela não é controle de acesso. | Deve |
| RS-06 | Permissões pela ACL | As permissões vêm da tabela de ACL (capacidade ACL), semeada pela RACI do manual, com a variante "só nos próprios". | Deve |
| RS-06a | Alcance do usuário externo | Usuário externo só alcança o portal e só as prospecções em que foi convidado; nenhuma ação interna é concedível a perfil externo. | Deve |
| RS-06b | Perfil Administrador | Só o Administrador atribui o perfil Administrador (criando ou atualizando conta, inclusive a própria) e altera, inativa, reativa ou redefine a senha da conta de um Administrador; a guarda fica no caso de uso de usuário e vale qualquer que seja a ACL concedida. | Deve |
| RS-06c | Ações só do Administrador | Só o Administrador gerencia a ACL e mantém usuários (criar, alterar, inativar, reativar, redefinir a senha, excluir): essas ações não são concedíveis a outro perfil, porque quem as tem daria a si outros perfis ou ações; outros perfis podem receber a consulta e a exportação de usuários. Também só dele, em todas as ações, a configuração institucional da IA e a política de saída de dados para a IA (RIA-05): quem as tem decide o que vai a um provedor, inclusive os campos da RN-18.  No Joomla, redefinir a senha é o nativo: o Administrador marca "Exigir redefinição da senha" na ficha do usuário, e a pessoa que esqueceu a senha usa "Esqueceu a senha?" na entrada; não há botão de envio do link pela ficha, e o passo a passo fica no tutorial da wiki (ADR 0018). | Deve |
| RS-07 | Negação por padrão | O sistema deve negar por padrão: ação sem regra de permissão é recusada. | Deve |

## 3. Auditoria e registro

| ID | Nome | Enunciado | Prior. |
| --- | --- | --- | --- |
| RS-08 | Eventos auditados | O sistema deve auditar criação, alteração, inativação, reativação, exclusão definitiva, encerramento de bloqueio de edição, mudança de status, login, falha de autorização e alteração de perfil, com usuário, data, hora e origem. | Deve |
| RS-09 | Logs sem dados sensíveis | Logs técnicos não devem conter senhas, tokens nem dados pessoais além do identificador do usuário. | Deve |

## 4. Proteção de dados

| ID | Nome | Enunciado | Prior. |
| --- | --- | --- | --- |
| RS-10 | Tráfego em HTTPS | Todo tráfego deve usar HTTPS (TLS 1.2 ou superior), inclusive na rede interna. | Deve |
| RS-11 | Segredos fora do repositório | Segredos ficam em variáveis de ambiente ou cofre, nunca no repositório; o CI deve procurar segredos em todo PR (por exemplo, gitleaks). | Deve |
| RS-12 | Backups cifrados | Backups devem ser cifrados e ter acesso restrito. | Deve |
| RS-13 | Filtro único do que sai | Saídas destinadas à empresa devem passar por um único filtro que remove HH, Risco de P&D e custo por natureza (RN-18), com teste. | Deve |
| RS-14 | Verificação dos uploads | Uploads (capturas de bug, documentos) devem verificar tipo real e tamanho e ficar fora da área pública. | Deve |
| RS-15 | Documentos do portal | Documentos do portal: marca-d'água com a identidade de quem vê, link assinado de curta duração, data limite e cada visualização auditada. O convidado pode baixar o documento só com a marca-d'água do visualizador (a impressão para PDF do navegador mostra a marca-d'água); o sistema não oferece o arquivo sem ela. A baixa não é detectável no navegador: audita-se a abertura do visualizador. O navegador não impede captura de tela; a proteção é dissuasão e rastreio. | Deve |
| RS-16 | Saída de dados para IA | Saída de dados para IA segue a política configurável (arquivo 12, RIA-05). | Deve |
| RS-17 | Sem integração com o SharePoint | Sem integração com o SharePoint (decisão do Bruno de 14/11): não há credencial do Microsoft Graph. A `INTEGRACAO_CHAVE` continua e cifra as chaves de IA com AES-256-GCM (IV novo a cada cifragem, tag guardada, código como AAD); nunca vai ao banco, e a chave só é aceita em base64 estrito de 32 bytes. | Deve |

## 5. LGPD (sem consulta ao DPO; a Coordenação valida o aviso de privacidade do portal)

| ID | Nome | Enunciado | Prior. |
| --- | --- | --- | --- |
| RS-20 | Inventário dos dados pessoais | Cada dado pessoal tem finalidade registrada num inventário (registro das operações, art. 37). | Deve |
| RS-21 | Direitos do titular | O sistema deve permitir atender os direitos do titular (acesso, correção, anonimização) sem apagar a auditoria. Na versão em Joomla (decisão 3A do Bruno, 22/12/2026, ADR 0022), o titular sem conta confirma o pedido de privacidade pelo link do e-mail do núcleo, numa página pública do site, com o e-mail para o qual o pedido foi aberto e o código do link: a mesma conferência do núcleo (pedido pendente, código de menos de 24 horas), com o registro de ações, o aviso aos administradores e a linha na trilha; toda falha dá a mesma mensagem, no mesmo tempo de resposta, haja ou não pedido pendente, e as tentativas se limitam por endereço IP (o IPv6 pelo prefixo /64) e pelo e-mail, contadas juntas as grafias que a busca do pedido junta (caixa, acento), haja ou não pedido (`privacidade.tentativas`, semente 5, a cada `privacidade.tentativas_minutos`, semente 15); as tentativas são dado técnico, apagadas quando saem da janela, pela tentativa seguinte ou pela rotina diária do agendador. A página fica fora do cache de página do Joomla. Quem está conectado segue o fluxo do núcleo. No limite de tentativas, a recusa e a página dizem sempre o dia e a hora em que as tentativas voltam (decisão 7B, ADR 0023). | Deve |
| RS-22 | Base legal com o DPO | ~~O DPO confirma a base legal antes da produção.~~ Descartado; risco R08 aceito pelo Bruno. | Descartado |
| RS-23 | Sem dados pessoais reais | Dados pessoais reais não entram em testes, exemplos, capturas de tela nem no contexto de agentes de IA de desenvolvimento. | Deve |
| RS-24 | Aviso de privacidade | Contatos das empresas convidados ao portal recebem aviso de privacidade no primeiro acesso. O texto do aviso é editável pelo Administrador no sistema e versionado; publicar uma nova versão exige novo aceite de todos os convidados; a Coordenação valida o texto antes do portal ir a produção. | Deveria |
| RS-33 | Aviso da gravação de áudio | A gravação de áudio da reunião semanal só começa depois de quem grava confirmar que avisou os participantes (voz é dado pessoal); a confirmação é auditada, e a tela mostra o aviso de gravação enquanto ela dura. O áudio fica no armazém de arquivos do sistema (RF-SHP-005), com a ACL da reunião, até a exclusão definitiva pelo Administrador. Enquanto grava e até o envio terminar, o áudio fica só no navegador de quem grava (IndexedDB), para não se perder se a aba fechar; sai dali quando o envio conclui ou quando a pessoa baixa o arquivo, e só quem gravou o envia ou o baixa. | Deve |

## 6. Cadeia de suprimento

| ID | Nome | Enunciado | Prior. |
| --- | --- | --- | --- |
| RS-30 | Dependências com versão fixa | Dependências com versão fixa e arquivo de lock versionado; atualização automática semanal por PR (Dependabot ou Renovate). | Deve |
| RS-31 | Vulnerabilidades no CI | O CI deve falhar com vulnerabilidade crítica ou alta conhecida sem exceção registrada. | Deve |
| RS-32 | Licenças das dependências | Licenças das dependências compatíveis com uso institucional; lista gerada no CI. | Deveria |

## 7. Verificação

- Revisão de segurança em todo PR que toque autenticação, autorização, dados pessoais ou saídas à empresa.
- Varredura completa (skill `claude-security`) antes da produção e após mudanças grandes de acesso.
- Teste de acesso por perfil: para cada ação, um teste com perfil permitido e outro com perfil negado.
