# Regras sensíveis no Joomla

Como as regras da seção 12 do `AGENTS.md` se implementam no Joomla. O `AGENTS.md` e os requisitos citados mandam; aqui está só o "como". Cada caso novo que não couber aqui vai para `docs/requisitos/pendencias.md`, não para uma solução inventada.

## Permissão (ACL, lista de controle de acesso)

- Perfis são grupos de usuários nativos (ADR 0004, decisão 4). O `plg_user_prometheusgrupos` protege da exclusão os grupos Administrador, Coordenação e Empresa / Parceiro convidado e grupo com usuário (com a árvore abaixo dele), escutando `onUserBeforeDeleteGroup`; recusa a regra da ACL que dê `prometheus.excluir_definitivo` a outro grupo; grava na trilha cada grupo excluído (um registro por grupo da árvore, `EXCLUSAO_DEFINITIVA`); e grava na trilha a entrada e a saída de usuário dos grupos, também pelo lote da lista de Usuários, que grava direto no banco sem evento de usuário ([plugin.md](plugin.md)). A troca de nome ou de grupo pai (`onUserBeforeSaveGroup`) não se recusa, porque a especificação não pede.
- Toda ação do servidor confere `authorise()` com a ação específica e o ativo (asset) mais preciso: `com_<nome>.<entidade>.<id>` quando a permissão pode variar por registro, senão `com_<nome>`. Detalhe e molde em [componente.md](componente.md).
- Ação sem permissão concedida é negada: o Joomla já nega por padrão (sem regra = negado). Não conceda nada a Público nem a Registrado na semente.
- Gestão da ACL (`core.admin`), manutenção de usuários (`com_users`), configuração da IA (inteligência artificial) e exclusão definitiva só se concedem ao Administrador. A semente de permissões e a revisão do pacote conferem isso.
- **Abas e requisitos entre componentes** (`onPrometheusAbasDaFicha`, `onPrometheusRequisitosDaTransicao`): a ficha confia no HTML da aba que outro componente nosso devolve, então a extensão dona escapa toda saída do layout da aba ([template-e-override.md](template-e-override.md)); a `chave` da aba segue `[a-z][a-z0-9_]*`, porque o `addTab` do núcleo não a escapa; o dono só devolve a aba a quem tem permissão de vê-la; o `link` do requisito vem vazio para quem não pode agir sobre ele (o dono decide pela ACL de quem vê).
- O Super Usuário do Joomla passa por cima de toda ACL. Ninguém da operação usa conta de Super Usuário no dia a dia; o Administrador do Prometheus é um grupo comum com as permissões concedidas.

## Ninguém apaga, só inativa (RD-10, RD-14)

- Registro de negócio não usa a lixeira nativa (estado `-2`) nem a tarefa `delete` padrão. No `AdminModel`, `canDelete()` devolve `false`; a barra de ferramentas não mostra "Lixeira" nem "Esvaziar lixeira".
- Inativar e reativar são tarefas próprias, com motivo obrigatório e auditoria (casos de uso `Inativar` e `Reativar` da `lib_prometheus`, sobre as colunas `situacao` e `motivo_inativacao`). Se a especificação usar a coluna nativa `state` (publicado e despublicado) para ativo e inativo, o motivo e o autor ficam em colunas próprias; a especificação decide.
- Listas e campos de seleção mostram só ativos, com filtro para ver inativos.
- Exclusão definitiva: tarefa própria, ação concedida só ao Administrador, que confere antes todas as referências (chaves estrangeiras e referências por código), pede motivo e grava auditoria. Não é a `delete` padrão do Joomla.
- O desinstalador do pacote não apaga tabelas de negócio ([pacote.md](pacote.md)).
- Exceção: dado técnico (sessão, cache, bloqueio vencido) é apagado pela retenção.

## Bloqueio de edição (RF-BAS-003 a 007)

- Base nativa: colunas `checked_out` (inteiro, aceita `NULL`) e `checked_out_time` (`DATETIME`, aceita `NULL`) na tabela. Com elas, `FormController::edit()` faz o check-out, a lista mostra quem edita e desde quando, e Sistema › Desbloqueio Global (`com_checkin`) libera.
- O que o núcleo **não** faz e é nosso: expirar sem sinal de vida (parâmetro `bloqueio.expira_minutos`), avisar quem editava e **exigir o bloqueio de quem grava**. O núcleo não confere, ao salvar, se o `checked_out` é de quem grava (conferido no `FormController::save()` da 6.2.2). Todo caso de uso que grava recebe o identificador de quem age e recusa se `checked_out` não for dele; vale também para transição de workflow e ação em massa. O CRUD simples, que fica no ciclo nativo `AdminModel → Table` (ADR 0012), exige o bloqueio pelo `PosseDaFicha` do `ControladorDeFicha` ([componente.md](componente.md)).
- Encerramento pelo Administrador é auditado. Há dois caminhos no núcleo, e os dois precisam do plugin de auditoria: `onTableAfterCheckin` (desbloqueio de um registro pela tabela) e `onAfterCheckin` (o Desbloqueio Global faz `UPDATE` direto e só dispara este evento, com o nome da tabela). Restrinja `com_checkin` ao Administrador.
- A tarefa agendada nativa "Desbloqueio Global" (`plg_task_globalcheckin`) conta o atraso em horas inteiras e faz `UPDATE` direto sem disparar evento: não serve para a expiração em minutos e escapa da auditoria. Ela age em todas as tabelas com `checked_out`, sem escolha por tabela: não a agende. A expiração é tarefa nossa no agendador, que audita.

## Auditoria (RD-05, RD-12)

- Tabela própria, sem exclusão e sem expurgo (salvo anonimização pela LGPD, Lei Geral de Proteção de Dados), gravada por um plugin que escuta `onContentBeforeSave` (lê o antes do banco) e `onContentAfterSave` (grava antes e depois), além das tarefas próprias (inativar, reativar, excluir, encerrar bloqueio, mudar status).
- O registro de ações nativo (Action Logs) continua só para login e falha de login: ele não guarda antes e depois e o Administrador pode expurgá-lo.
- Auditoria nunca grava documento societário, CPF ou dado de signatário (RN-51); campo com esse dado entra mascarado.
- Campo de dado pessoal comum entra mascarado do mesmo jeito: marque `sensivel="pessoal"` no `forms/<entidade>.xml` (a RN-51 é `sensivel="rn51"`). A trilha guarda a máscara (`[RN-51]` ou a chave `LIB_PROMETHEUS_MASCARA_DADO_PESSOAL`), nunca o valor; a tela traduz a chave ao exibir.
- O histórico de status (transições do workflow) é tabela nossa e não é editável.

## RN-18: o que sai para a empresa

- Um único filtro, em `Dominio` (PHP puro), remove HH (homem-hora), Risco de P&D (pesquisa e desenvolvimento) e custo por natureza de despesa. Tudo que sai para a empresa passa por ele: visões e layouts do site (portal), documentos, modelos de e-mail (`com_mails`) e qualquer exportação.
- O filtro (`FiltroDaRn18` da biblioteca) compara as chaves sem diferenciar maiúsculas e desce em arrays, `stdClass` e `JsonSerializable`; outro objeto é recusado com exceção. Entregue dados, não entidades com getters: o que o filtro não enxerga não sai.
- O código do site não lê essas colunas nem por `SELECT *`: a consulta do portal lista as colunas permitidas, e o filtro é a segunda barreira.
- Override de template, layout e módulo do site também passam pelo filtro: o template filho não pode reabrir campo que a visão removeu.
- Não exponha componente do Prometheus pelos serviços web (API) nem pela Busca Inteligente (`com_finder`): a API reaproveita os modelos da administração e a busca indexaria campos restritos. Se o plano pedir API, `JsonapiView` lista campo a campo o que sai, e o filtro da RN-18 vale também ali.

## Portal (RF-EXT-009 e 010, RF-POR-001 a 008)

- Convidado é usuário de um grupo sem acesso à administração. Login por link mágico pela extensão SimpleLogin e limite de tentativas pela Brute Force Stop, ambas só depois de lido e aprovado o código (ADR 0004, decisão 6).
- Cada requisição confere o convite e a data limite; documento sai como página com marca-d'água, por link assinado curto, e cada visualização é auditada. Arquivo nunca sai para a empresa como anexo.
- Aviso de privacidade editável e versionado; versão nova exige novo aceite.

## Arquivos e RN-51

- Arquivos no armazém do próprio sistema, fora da pasta pública (`images/`, `media/` não servem), entregues só por tarefa de controlador que confere a ACL e responde como anexo. Nada de link direto ao arquivo.
- Documento societário, com CPF ou de signatário só na subpasta 08_Restrito (download auditado) ou no armazém do pedido à empresa; nunca em campo de cadastro, auditoria, log ou contexto da IA.
- Sem integração com o SharePoint.

## Dinheiro, listas, regras e datas

- **Dinheiro (RD-08, RD-15 a RD-18):** coluna `DECIMAL` (precisão na especificação), sempre com a moeda (ISO 4217); fora da moeda base, também cotação (`DECIMAL`) e data da cotação. Cálculo em decimal (a biblioteca sai do plano), nunca `float`, `DOUBLE` ou `round()`. Somas e regras usam o valor convertido pela cotação gravada.
- **Listas (RD-19):** todo campo de seleção lê de um domínio com cadastro para o Administrador, por um campo de formulário próprio (`Field/`, estendendo `ListField`); nunca `<option>` fixo no XML para dado de negócio. Valores de que o código depende são protegidos.
- **Regras (RF-REG-005, RD-07):** número de regra vem de parâmetro com vigência, lido por uma porta; nunca constante, nunca `config.xml` sem vigência.
- **Datas (RD-06):** o Joomla grava `DATETIME` em UTC (tempo universal coordenado) e converte na exibição pelo fuso do usuário ou do site. Grave com `Factory::getDate()->toSql()` (no domínio, por uma porta de relógio) e exiba com `HTMLHelper::_('date', ...)`; o fuso do site e dos usuários é America/Sao_Paulo. Nunca `date()` do PHP, que usa o fuso do servidor. Leitura de RD-06 decidida pelo Bruno (PEN-200, 4A da entrega 1).

## IA

A IA lê com a ACL de quem pergunta e só recebe os campos liberados pelo Administrador menos os bloqueados pelo usuário; não guarda o conteúdo das conversas. A forma de implementar no Joomla sai da especificação da IA; até lá, nenhum código de extensão envia dado a serviço de IA.

## Segredos

Chave de IA e outros segredos só em variável de ambiente ou cifrados no banco; nunca em `config.xml`, parâmetro de extensão em texto claro, log ou repositório.
