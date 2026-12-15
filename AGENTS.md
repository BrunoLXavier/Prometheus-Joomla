# AGENTS.md

Instruções para agentes de inteligência artificial (IA) neste repositório. Valem para qualquer agente (Claude Code, Codex, Copilot). O `CLAUDE.md` importa este arquivo.

Este arquivo nasce do modelo `BrunoLXavier/padrao-projetos` e do `AGENTS.md` de `BrunoLXavier/Prometheus` (versão congelada). As seções marcadas `[PROJETO]` são preenchidas em cada projeto; as outras são iguais em todos, e o que vem sob "No Prometheus" é o específico deste projeto. No que é específico do projeto, vale este arquivo, e exceção ao modelo fica escrita como exceção, com o motivo.

## 1. O projeto

`[PROJETO]` Sistema que controla todo o processo de prospecção de projetos de pesquisa, desenvolvimento e inovação (PD&I) do Instituto SENAI de Inovação em Sistemas Virtuais de Produção (ISI SVP), da demanda ao contrato e à delegação da execução, com portal para a empresa convidada. Usuários internos (~25) e contatos convidados das empresas. Interface em PT-BR, EN-US e ES-ES; documentação em PT-BR.

Esta é a versão em Joomla, decidida pelo Bruno em 01/12/2026 ([ADR 0003](docs/decisoes/0003-migracao-para-o-joomla.md)), com as escolhas do mapeamento no [ADR 0004](docs/decisoes/0004-decisoes-do-mapeamento-joomla.md). A versão anterior, em TypeScript, está congelada em `BrunoLXavier/Prometheus`, na homologação da AL_XAVIER e no Azure, sem correções; a equipe a usa para dar o feedback que alimenta o planejamento desta versão.

Comece por `docs/requisitos/00-guia-dos-requisitos.md`, pelo [ADR 0003](docs/decisoes/0003-migracao-para-o-joomla.md), pelo levantamento `docs/migracao/skills-e-boas-praticas.md` e pelo mapeamento `docs/migracao/mapeamento.md`. Não leia as pastas inteiras: abra só os arquivos que a tarefa cita.

Estado: documentação e a instalação do Joomla 6.2 na AL_XAVIER (`compose.yaml`, guia em `docs/operacao/`). O mapeamento do estado atual está feito (`docs/migracao/mapeamento.md`), com as decisões do Bruno aplicadas (ADR 0004). A skill própria de desenvolvimento Joomla está em `.claude/skills/joomla-prometheus/`. O plano de desenvolvimento está escrito (`docs/especificacoes/2026-12-02-plano-de-desenvolvimento-joomla.md` e `docs/planos/2026-12-02-plano-de-desenvolvimento-joomla.md`, ADRs 0005 a 0010), aprovado pelo Bruno em 02/12/2026. A entrega 0, a prova de conceito, está feita (relatório em `docs/migracao/prova-de-conceito.md`), com as decisões do Bruno de 03/12/2026 aplicadas (ADRs 0011 e 0012). A entrega 1, a Base, está feita (`docs/especificacoes/2026-12-03-entrega-1-base.md`, `docs/planos/2026-12-03-entrega-1-base.md`): instalada na AL_XAVIER, verificada pelo Bruno em 04/12/2026 (roteiro `docs/verificacao/entrega-1.md`, achados pelo sistema de achados) e coberta por testes de unidade e de integração no CI. A entrega 2, os Cadastros (`docs/especificacoes/2026-12-04-entrega-2-cadastros.md`, `docs/planos/2026-12-04-entrega-2-cadastros.md`, especificação, plano e mockups aprovados pelo Bruno em 04/12/2026), está instalada como pacote 1.1.0, verificada pelo Bruno em 05/12/2026 (roteiro `docs/verificacao/entrega-2.md`) e coberta por testes de unidade e de integração no CI, inclusive a atualização do pacote 1.0.0 para o 1.1.0. A entrega 3, a Entrada, vai em duas rodadas (ADR 0017): a rodada 3a (Triagem e Apresentação) tem especificação, plano e mockups aprovados pelo Bruno em 11/12/2026 (`docs/especificacoes/2026-12-11-entrega-3a-entrada.md`, `docs/planos/2026-12-11-entrega-3a-entrada.md`), com o padrão de telas do ADR 0016 valendo para todas as telas; está instalada na AL_XAVIER como pacote 1.2.0 (tarefas 3.1 a 3.9) e foi verificada pelo Bruno em 14/12/2026 (roteiro `docs/verificacao/entrega-3a.md`); as respostas dele (questionário de 14/12/2026) viram o acabamento da 3a, pacote 1.2.1 (`docs/especificacoes/2026-12-14-acabamento-3a.md`, `docs/planos/2026-12-14-acabamento-3a.md`, tarefas 3.11 a 3.19, aguardando a aprovação do Bruno), e depois a tarefa 3.10 (testes da 3a e do acabamento); a rodada 3b corre em paralelo, num thread próprio. O feedback da equipe sobre a versão congelada está em andamento e entra no planejamento depois (PEN-201).

## 2. Fontes e hierarquia

Ordem quando houver divergência:

1. Lei, inclusive a Lei Geral de Proteção de Dados (LGPD), e normas da instituição.
2. Requisitos aprovados, em `docs/requisitos/`, com um catálogo de regras com ID: regra de negócio (RN) como `RN-01` e requisito funcional (RF) como `RF-01`.
3. Especificação da mudança, em `docs/especificacoes/`.
4. Código.

- Código e documentação divergentes são defeito. Todo pull request (PR) que muda comportamento atualiza, no mesmo PR, a documentação e as regras afetadas.
- Não invente regra de negócio. Lacuna ou divergência que você não pode resolver vai para `docs/requisitos/pendencias.md` e para o Bruno.
- Leia só os requisitos que a tarefa cita.

No Prometheus:

- Os requisitos, o manual do processo (`docs/processo/`) e o dicionário de termos (`docs/termos/dicionario.json`) vieram da versão congelada em 01/12/2026 e são a referência desta versão. Os requisitos escritos para a pilha TypeScript estão listados na PEN-198 e são revistos no mapeamento.
- Referências a `src/`, a especificações e a planos com data até 2026-11-30 apontam para `BrunoLXavier/Prometheus`.
- As regras (`docs/requisitos/04-regras-de-negocio.md`) descrevem o sistema e alimentam as páginas das regras na wiki; o PR que muda comportamento as atualiza. O manual do processo (`docs/processo/`) é a carga inicial da wiki; depois dela, o manual vive nos artigos da wiki no Joomla, editáveis lá (ADR 0004), e o PR que muda comportamento segue a PEN-199 para mantê-lo em acordo.

## 3. Decisões

> Mesmo texto em `instrucao-padrao.md`; mude os dois juntos.

- Planejamento e decisões usam a skill de brainstorming.
- Decisões do Bruno vêm de uma entrevista numerada, num questionário clicável: as opções se marcam na tela e a resposta sai pronta para copiar. Cada pergunta traz: um texto que explica o problema; no mínimo quatro opções (A, B, C, D…), cada uma com seus prós e contras; a recomendação e o motivo em uma linha. Ele responde no formato "1A 2B 3C" (ADR 0013).
- Pergunte só o que muda o resultado. O que dá para desfazer (instalar ferramenta de desenvolvimento, criar ramo, mudar arquivo versionado no Git), faça e conte.
- Decisão nova é aplicada na hora em todos os arquivos que ela afeta (requisitos, especificação, plano, este arquivo). Sem diário de decisões: o Git guarda o histórico.
- Decisão de arquitetura ou de processo vira registro de decisão de arquitetura (ADR) em `docs/decisoes/NNNN-<titulo>.md`, no modelo `docs/decisoes/_modelo.md`. A numeração continua a da versão congelada.
- Não reabra uma decisão sem o Bruno pedir. Se achar que está errada, diga a ele.
- Ação irreversível (produção, exclusão em massa, envio externo) só com o ok explícito do Bruno.

## 4. Fluxo de trabalho

Sem OpenSpec. Antes de codificar, sempre, nesta ordem:

1. Brainstorming para levantar os requisitos.
2. Mockup de toda tela e todo documento com a skill frontend-design, aprovado pelo Bruno: ele valida os requisitos pelas telas.
3. Especificação em `docs/especificacoes/AAAA-MM-DD-<tema>.md`, no modelo `_modelo.md` da mesma pasta.
4. Plano em `docs/planos/AAAA-MM-DD-<tema>.md`, no modelo `_modelo.md` da mesma pasta.
5. Especificação e plano aprovados pelo Bruno. Sem aprovação, sem implementação.

Mudança pequena: especificação curta aprovada na conversa, sem arquivo e sem plano. O mockup continua obrigatório se ela mexe em tela ou documento.

No Prometheus:

- Antes de desenvolver uma função, confira se o Joomla já a traz (núcleo) ou se há extensão mantida da comunidade. Desenvolver é a última opção; o mapeamento registra a escolha de cada uma.
- Nada de alterar o núcleo do Joomla: o que faltar entra por extensão, override de template ou plugin.
- Cada tarefa do plano roda em contexto novo (subagente ou conversa nova) e vira um PR pequeno.
- Achado da homologação só é marcado resolvido com o ok escrito do Bruno, depois que ele confirma a correção.

## 5. Escopo

- Não acrescente funcionalidade, opção, configuração ou abstração que a tarefa não pede.
- Ideia nova vira item em `docs/requisitos/pendencias.md`, com o custo estimado, e sugestão separada ao Bruno.

No Prometheus:

- O escopo é o de `docs/requisitos/` e pode crescer por decisão do Bruno.
- Nada da wiki do Prometheus (repositório `Prometheus-wiki`, conteúdo, código ou configuração) é lido ou reaproveitado. A wiki nasce de `docs/processo/` e dos tutoriais, como carga inicial.

## 6. Arquitetura

`[PROJETO]` Joomla 6, sempre na versão intermediária (minor) atual, com MySQL ou MariaDB (ADR 0003 e 0004). Em 01/12/2026, a 6.2. Cada minor nova é testada antes de instalada. O sistema é um pacote (`pkg_prometheus`) de componentes, módulos, plugins, templates e idiomas. Referências: a especificação do plano (`docs/especificacoes/2026-12-02-plano-de-desenvolvimento-joomla.md`), o mapeamento (`docs/migracao/mapeamento.md`), a skill própria (`.claude/skills/joomla-prometheus/`) e o manual oficial do Joomla.

- **Núcleo intocado (ADR 0006).** Nenhum arquivo do núcleo do Joomla é alterado. Todo componente, módulo, plugin, template, biblioteca, idioma e pacote segue o padrão oficial de extensões do Joomla 6 (manifesto, namespace PSR-4 `Prometheus\…`, `services/provider.php`, eventos, override no template filho). O CI recusa PR que muda arquivo fora das pastas do repositório previstas, e cada instalação compara o núcleo com o pacote oficial.
- **Divisão (ADR 0005 e 0014).** 25 componentes `com_prometheus_<capacidade>` (namespace `Prometheus\Component\<Capacidade>`), em Base, Cadastros, Processo, Gestão, Portal e Apoio, mais o componente compartilhado `com_achados`, que vem de outro projeto (ADR 0014); `lib_prometheus` com dinheiro, parâmetros, domínios, auditoria, bloqueio, inativação, filtro da RN-18, relógio e a base comum do MVC (classe-base com `$option` e `$view_list`, fluxo de trabalho sem categoria, classes dos eventos; ADR 0012); 8 plugins; 5 módulos; 2 templates. Lista e tabelas de cada um na especificação do plano, seção 2. Uma pasta por extensão em `extensoes/`; ferramentas em `ferramentas/`.
- **Dependência entre extensões.** Só aponta para cima (Base ← Cadastros ← Processo ← Gestão, Portal, Apoio; todos usam a biblioteca). Um componente usa outro só pelo serviço público dele (`bootComponent()`), nunca pelas tabelas; quem está abaixo pergunta a quem está acima pelos eventos `onPrometheusRequisitosDaTransicao` e `onPrometheusAbasDaFicha`. Conferida no CI pelo Deptrac.
- **Telas e temas (ADR 0010):** os internos trabalham na administração do Joomla, no padrão do Atum, com o template filho `tpl_prometheus_admin`; o site, com o filho do Cassiopeia `tpl_prometheus_portal`, serve só ao portal da empresa. Temas gratuitos, simples, futuristas e tecnológicos, com a identidade da Firjan SENAI (destaque `#00ABE5` só como fundo, texto `#212529`, fonte livre servida pelo sistema). Mobile-first em toda tela, inclusive as nativas (ADR 0012): nenhuma tela rola na horizontal; nas nativas, a camada de CSS do filho do Atum faz as tabelas largas rolarem por dentro e põe reticência nos títulos longos; cartões só nas listas próprias do Prometheus; override de lista nativa só onde o Bruno pedir. Tudo conferido a 360 px a cada minor.
- **Clean Architecture dentro de cada componente.** Domínio (entidades, valores e regras) e casos de uso em classes PHP puras, que não usam classes do Joomla; casos de uso dependem de portas. O MVC do Joomla (controladores, modelos e visões) é a interface; tabelas e acesso ao banco do Joomla são adaptadores das portas. O CRUD simples (gravar campos sem regra de negócio) segue o ciclo nativo `AdminModel → Table`, com o bloqueio de edição exigido no controlador da ficha (`PosseDaFicha` do `ControladorDeFicha`); regra de negócio e transição de status só por caso de uso, que o controlador chama (ADR 0012). A regra de dependência é verificada no CI pelo Deptrac, que também recusa modelo ou tabela dependendo de domínio ou caso de uso (RQ-MAN-07).
- **Perfis** são grupos de usuários do Joomla, com o comportamento nativo; um plugin protege da exclusão Administrador, Coordenação e Empresa / Parceiro convidado.
- Status só muda por transição do workflow nativo (`com_workflow`), com o plugin que aplica as regras do motor (RN-71 a RN-73), depois da prova de conceito.
- Não use recursos exclusivos de um provedor de nuvem. Produção numa VM do Azure pelo crédito pessoal do Bruno, com Docker (ADR 0009).

## 7. Código

- Menor mudança que resolve, no estilo do código existente. Sem refatorar o vizinho.
- Nomes que dizem a intenção. Termos do domínio em português; termos técnicos como o framework usa.
- Comentário só no que não é óbvio: o porquê, nunca o que o código já diz.
- Sem código morto e sem duplicação.
- Limites para código novo: arquivo ≤ 300 linhas, função ≤ 40 linhas, complexidade ciclomática ≤ 10, até 4 parâmetros (objeto nomeado acima disso).
- Texto de interface fica fora do código, num arquivo de termos, quando o projeto tem mais de um idioma.

No Prometheus:

- Os termos do domínio são os do dicionário: um cadastro no sistema (RF-I18N-006), com o padrão versionado em `docs/termos/dicionario.json` (o termo, os sinônimos proibidos e o nome no código). Nada de abreviação obscura.
- Nenhum texto de interface escrito no código: todo texto tem chave nos arquivos de idioma `.ini` da extensão, nos três idiomas.

## 8. Comandos

`[PROJETO]` Instalação local na AL_XAVIER (guia em `docs/operacao/instalacao-al-xavier.md`), na pasta do repositório:

- Subir ou atualizar: `docker compose up -d` (site em <http://localhost:8080/>, administração em `/administrator/`, e-mails capturados pelo Mailpit em <http://localhost:8026/>).
- Estado e log: `docker compose ps` e `docker compose logs --tail 100 joomla`.
- Parar sem perder dados: `docker compose stop`.
- Cópia, restauração e diagnóstico: comandos no guia; a cópia vai para `C:\Projetos\Prometheus-Joomla-copias`, fora do repositório.

Checks (a partir da entrega 0, com o Composer; nomes finais no `composer.json`): `find extensoes ferramentas testes -name '*.php' -print0 | xargs -0 -n1 php -l`, `composer install`, depois `vendor/bin/phpcs`, `vendor/bin/phpstan analyse`, `vendor/bin/deptrac analyse --config-file=deptrac.php --fail-on-uncovered`, `vendor/bin/phpmd analyze extensoes ferramentas testes deptrac.php --ruleset phpmd.xml`, `vendor/bin/phpunit -c testes/phpunit.xml.dist` (cobertura, com pcov ou xdebug: `--coverage-clover _scratch/cobertura.xml` e `php ferramentas/verificar-cobertura.php _scratch/cobertura.xml 80`); integração, dentro do contêiner `joomla:6.2-php8.4-apache` com o repositório montado e um MariaDB 11.8: `ferramentas/montar-pacote-anterior.sh` (fora do contêiner; monta o pacote 1.0.0 do histórico do Git) e `PREPARAR_INTEGRACAO_APAGAR=sim PACOTE_ANTERIOR=build/pkg_prometheus-anterior.zip ferramentas/preparar-integracao.sh` (com `BD_HOST` e `BD_SENHA`, como www-data e `umask 022`; apaga e reinstala o Joomla do contêiner, primeiro com o pacote anterior e depois com o atual) e `vendor/bin/phpunit -c testes/phpunit-integracao.xml.dist`; e os scripts de `ferramentas/` (núcleo intocado, linhas, idiomas, padrão de telas, manifestos, `montar-pacote.sh`); ordem e opções exatas no `.github/workflows/ci.yml`. Instalação do pacote na AL_XAVIER e comparação do núcleo: `docs/operacao/instalacao-do-pacote.md` (entrega 0).

Antes de dizer "pronto": rode lint, tipos, build, os testes existentes e os checks do projeto, e mostre a evidência. Nunca diga que passou sem ter rodado.

## 9. Testes

- Testes automatizados só depois que o Bruno verificar o comportamento. Nenhum teste vai para o Git antes disso.
- Todo teste cita o ID do requisito, como `RN-71: recusa transição sem campo obrigatório`.
- Nunca desligue um teste para ficar verde.

`[PROJETO]` Estratégia (ADR 0007), sempre depois da verificação do Bruno:

- **Unidade:** PHPUnit no domínio e nos casos de uso, sem banco, rede ou Joomla carregado; meta de 80% das linhas de `Dominio/` e `Aplicacao/`. Roda no CI.
- **Integração:** PHPUnit com MariaDB (serviço do runner): adaptadores, tabelas, semente e instalação do pacote num Joomla limpo. Roda no CI.
- **Tela:** Cypress com `joomla-cypress` só nos fluxos sensíveis (filtro da RN-18, portal, ACL). Roda na AL_XAVIER, na instalação de cada entrega.
- O teste vem num PR próprio, depois do PR do comportamento.

## 10. Git, PR e integração contínua

- Um ramo e um PR por tarefa, saindo do `main` atualizado. PR de até ~400 linhas fora dos arquivos gerados (no Prometheus, exceção abaixo).
- Nunca faça push direto no `main` nem reescreva histórico compartilhado.
- Nunca faça commit vazio para reexecutar a integração contínua (CI): use o rerun.

`[PROJETO]` Repositório `BrunoLXavier/Prometheus-Joomla`, privado. CI só nos runners gratuitos do GitHub, em até 10 minutos; a AL_XAVIER não é runner (ADR 0007). Checks: núcleo intocado, sintaxe (`php -l` de todo PHP, antes do build), padrão de código PSR-12, PHPStan, Deptrac, tamanho e complexidade, idiomas nos três arquivos, padrão de telas com exceções que só diminuem, manifestos, `composer audit`, build do pacote e PHPUnit.

- **Tamanho do PR (ADR 0011), exceção ao modelo:** um PR por componente ou por tarefa do plano, sem o teto de ~400 linhas, separado em commits legíveis. Motivo: um componente mínimo do Joomla passa de 700 linhas antes de ter regra (os PRs da prova tiveram de 720 a 1.400). A revisão de código continua obrigatória.
- **Merge (ADR 0008, RR-18):** o agente mescla (squash) com o CI verde e a revisão sem achado bloqueante, sem esperar o Bruno.
- **Homologação:** ao fim de cada entrega, o agente instala o pacote na AL_XAVIER pelo Remote Control, com cópia do banco e dos arquivos antes e comparação do núcleo depois; falhou, restaura. A homologação externa reaproveita a VM do Azure só depois que o Bruno liberar (ADR 0002).
- **Produção (ADR 0009):** só com o ok explícito do Bruno, com `claude-security` antes da primeira publicação.

Fechamento de uma mudança:

1. Checks do projeto verdes localmente.
2. `code-review` no diff, sem achado bloqueante.
3. Requisitos, markdown do processo, regras e matriz de rastreabilidade atualizados.
4. Decisão nova do Bruno aplicada em todos os arquivos afetados; a de arquitetura ou de processo também vira ADR (seção 3).
5. Aprendizado durável registrado na seção 15, se houver.

## 11. Máquina local

- Build, testes e instalação rodam no PC do Bruno sempre que ele estiver acessível. Nuvem só gratuita, e diga que usou.
- Instalar ferramenta de desenvolvimento é reversível: faça e conte.
- Senhas e chaves de assinatura o Bruno digita; ficam fora da pasta do repositório.

`[PROJETO]` A instalação do Joomla roda no Docker da AL_XAVIER (Windows, Docker Desktop), ao lado da homologação da versão congelada, que fica em `C:\Projetos\Prometheus-v2` e não se mexe.

## 12. Segurança e dados

- Segredos nunca no repositório, em log ou em mensagem; só em variável de ambiente ou cofre.
- Dados pessoais reais nunca em repositório, teste, exemplo, captura de tela ou contexto de IA. Dados fictícios usam o domínio `exemplo.invalid`.
- Arquivos temporários em `_scratch/`, que fica no `.gitignore`.

No Prometheus, segredos (chaves de IA) ficam só em variáveis de ambiente ou cifrados no banco.

### No Prometheus: regras de dados

- **Ninguém apaga, só inativa.** O usuário inativa (com motivo) e reativa. Exclusão definitiva só pelo Administrador, depois da verificação de dependências e das regras de integridade, com motivo e auditoria; a ação não pode ser concedida a outro perfil (RD-10, RD-14). Exceção: dado técnico, que não é registro de negócio, é apagado pela retenção.
- **Bloqueio de edição.** Abrir um registro para edição o bloqueia para os outros, que veem quem edita e desde quando. Toda escrita no registro exige o bloqueio de quem escreve. O bloqueio expira sem sinal de vida (parâmetro `bloqueio.expira_minutos`) e o Administrador pode encerrá-lo (RF-BAS-003 a 007).
- **Dinheiro.** Decimal com moeda (ISO 4217); fora da moeda base, também cotação e data da cotação, gravadas no registro. Cálculo em decimal, nunca em ponto flutuante. Somas, indicadores e regras usam o valor convertido pela cotação gravada (RD-15 a RD-18).
- **Listas.** Todo campo de seleção lê de um domínio com cadastro para o Administrador; nenhuma lista fixa no código. Valores de que o código depende são protegidos (RD-19).
- **Regras.** Todo número de regra vem de um parâmetro com vigência, editável pelo Administrador; nunca de constante (RF-REG-005).
- Datas com fuso, exibidas em America/Sao_Paulo.

### No Prometheus: regras sensíveis

- **RN-18:** tudo que sai para a empresa (documentos, portal, e-mails) passa pelo filtro único que remove HH (homem-hora), Risco de pesquisa e desenvolvimento (P&D) e custo por natureza de despesa.
- **Portal:** usuário externo entra por link mágico e só vê as prospecções em que foi convidado, até a data limite; documento exibido como página com marca-d'água, por link assinado curto; cada visualização é auditada; o aviso de privacidade é editável e versionado, e nova versão exige novo aceite. O portal recebe arquivos e dados da empresa só pelo pedido à empresa (RF-EXT-009 e 010).
- **IA:** a IA lê com a ACL de quem pergunta e só recebe os campos liberados pelo Administrador menos os que o usuário bloqueou; não guarda o conteúdo das conversas.
- **RN-51:** documentos societários, com CPF ou dados de signatários só ficam na subpasta 08_Restrito dos arquivos da prospecção (download auditado) ou, até a revisão, no armazém do pedido à empresa; nunca em campo de cadastro, auditoria, log ou contexto da IA.
- **Arquivos:** guardados no armazém do próprio sistema, entregues só pela rota que confere a ACL, sempre como anexo; nunca à empresa nem à IA. Sem integração com o SharePoint.
- **Permissão:** toda ação do servidor verifica a ACL (no Joomla, `authorise()` em todo controlador); esconder botão não é controle. Ação sem permissão concedida é negada. Gestão da ACL, manutenção de usuários, configuração da IA e exclusão definitiva só se concedem ao Administrador.
- **Auditoria:** criação, alteração (valores antes e depois), inativação, reativação, exclusão definitiva, encerramento de bloqueio e mudança de status; histórico de status não é editável.

## 13. Contexto e custo

- Uma tarefa por conversa. Tarefa seguinte, conversa nova.
- Não leia inteiros lock, código gerado, documento grande, captura ou log longo: busque o trecho. Filtre a saída dos comandos antes de trazê-la para a conversa.
- Não use recursos pagos (interfaces de programação (APIs) pagas, créditos de serviços, minutos pagos de CI, nuvem paga) quando houver alternativa gratuita.
- Subagentes só quando o ganho justificar o custo, com aviso antes. Plano aprovado que já os prevê conta como o aviso.
- Se o limite semanal de uso chegar a 95%, pause e avise o Bruno.

`[PROJETO]` Arquivos que não se leem inteiros: `docs/processo/` (manual), `docs/requisitos/pendencias.md`, `docs/requisitos/15-verificacao-e-aceite.md`, `docs/verificacao/roteiro.md`, capturas e logs longos.

## 14. Comunicação com o Bruno

> Mesmo texto em `instrucao-padrao.md`; mude os dois juntos.

- Português do Brasil, inclusive em relatórios de subagentes, mensagens de commit e descrições de PR. Resultado primeiro, detalhes depois.
- Sigla por extenso na primeira ocorrência, em textos, slides e telas.
- Sem bajulação. Se a proposta comprometer o objetivo, discorde e diga por quê.
- Quando precisar dele, comece por "Preciso de você:" e diga a ação exata. Não peça para ele rodar comandos que você pode rodar.
- Diga o que verificou e como. Palpite sem evidência é marcado como palpite.

## 15. Armadilhas conhecidas

Ao fim de cada mudança, registre aqui uma linha com o aprendizado durável (comando, armadilha, convenção). Procedimento longo vai para `docs/`, com um ponteiro de uma linha aqui.

`[PROJETO]`

- Skill de terceiro vira instrução para o agente: não se instala direto; é lida, filtrada e incorporada à skill própria deste repositório (ADR 0003), com o que entrou e o que saiu em `.claude/skills/joomla-prometheus/fontes-e-descartes.md`.
- O contêiner na nuvem não abre `manual.joomla.org`: o manual se lê clonando `joomla/Manual` (pasta `versioned_docs/version-6.x`) e o código por etiqueta de `joomla/joomla-cms`. Os exemplos do manual têm erros (por exemplo `bind()` com literal); o código da etiqueta decide.
- `bind()` do banco do Joomla recebe a variável por referência: literal dá erro fatal no PHP 8.
- Docker na AL_XAVIER: todo comando leva o projeto `prometheus-joomla` (o `compose.yaml` já o nomeia). Nada de `prune`, `down -v` ou comando sobre o projeto `prometheus-v2`, que é a homologação congelada.
- A imagem oficial do Joomla só instala na primeira subida, com volume vazio; depois, `JOOMLA_ADMIN_*` não têm efeito e o Joomla se atualiza pela administração, não pela troca da imagem (`docs/operacao/instalacao-al-xavier.md`).
- No PowerShell 5.1, aspas duplas dentro de `sh -c '...'` somem ao passar para o `docker`. Senha do banco vai por `MYSQL_PWD=$MARIADB_ROOT_PASSWORD`, sem aspas, lida dentro do contêiner. O `mariadb-dump` leva `--add-drop-database`, senão a restauração deixa tabelas que não estavam na cópia.
- Instalação pela CLI do Joomla no contêiner: `-u www-data` e `umask 022` (no contêiner da nuvem o `docker exec` rodou com `umask 0000` e os arquivos saíram graváveis por todos). Montagem, instalação e comparação do núcleo: `docs/operacao/instalacao-do-pacote.md`.
- Componente `com_prometheus_<x>`: o MVC do Joomla deduz a opção do namespace (dá `com_<x>`, sem o prefixo) e pluraliza em inglês; todo controlador e modelo herda das bases `ControladorDeFicha`, `ControladorDeLista`, `ModeloDeFicha` ou `ModeloDeLista` da `lib_prometheus`, com as constantes `OPCAO` e (controladores) `LISTA` (relatório em `docs/migracao/prova-de-conceito.md`).
- Biblioteca (`lib_prometheus`): o idioma vai em `<folder>language</folder>` dentro de `<files>`, não em `<languages>`, que só instala os idiomas já instalados no site. Atualizar o plugin não apaga arquivo que saiu do `src/`: o script do pacote apaga os que a lista dele nomeia (a pasta antiga `plugins/system/prometheusficha/src/Evento/` sai na atualização para o 1.0.0).
- `bcmath` vem na imagem `joomla:6.2-php8.4-apache`, mas não no PHP do contêiner da nuvem: `apt-get install -y php8.3-bcmath` antes do PHPStan e dos scripts de conferência.
- Para conferir no Joomla de verdade, o contêiner da nuvem tem Docker (`dockerd`): um `compose.yaml` descartável com `joomla:6.2-php8.4-apache` e `mariadb:11.8`, fora do repositório, e Playwright para as telas (360 × 800 px no celular). Com `debug` ligado, a barra de depuração cobre o botão do menu no rodapé a 360 px.
- Erro de compilação num plugin de sistema derruba a administração e a CLI do Joomla; só se conserta trocando o arquivo no disco (restaurar a cópia, com o ok do Bruno). Por isso o CI roda `php -l` antes do build.
- Soma do pacote oficial do Joomla: campo `digest` do arquivo na API de lançamentos do GitHub; a imagem Docker oficial guarda o SHA-512 do `.tar.zst` em `JOOMLA_SHA512`, útil para conferência cruzada.
- PHPMD com resultado velho (complexidade de uma versão anterior do arquivo, linha deslocada): é o cache do PDepend em `~/.cache/pdepend`; apague a pasta e rode de novo. No CI o runner é limpo.
- No contêiner da nuvem, `api.github.com` responde 403: o `composer install` cai para `git clone` de cada pacote (uns 10 minutos) e o `phpstan/phpstan`, que no `composer.lock` só tem o zip, falha. Contorno local: clonar a etiqueta e gravar o zip no cache do Composer com o nome do SHA-1 da URL do lock. O `joomla/joomla-cms` (só zip no lock) baixa por `curl` do github.com (releases) e o `phpstan/phpstan` por `git clone --depth 1 --branch <versão>`; o arquivo vai em `~/.cache/composer/files/<fornecedor>/<pacote>/<sha1 da URL do lock>.zip`. No CI do GitHub o download funciona.
- Texto que a CLI, o agendador ou um script de instalação grava (título de tarefa, motivo de auditoria, registro da tarefa) sai no idioma padrão do site, que pode não ter arquivo do Prometheus: carregue com queda para pt-BR (`Idioma::carregar()` da biblioteca, `idioma()` dos scripts, `hasKey()` no plugin). Pasta pt-BR de teste copiada do en-GB precisa renomear a classe `En_GBLocalise` do `localise.php`, senão a queda dá erro fatal.
- Joomla descartável para conferir telas: a imagem só tem en-GB, então as chaves aparecem cruas até gravar em `com_languages` a queda `en-GB` → `pt-BR` (`fallback_overrides`); desligue o plugin `system/guidedtours`, senão o primeiro acesso de cada usuário vai para a visita guiada do painel. No `verificar-idiomas.php`, todo literal em maiúsculas que começa por `J` ou por `COM_`, `PLG_`, `PKG_`, `LIB_`, `MOD_` ou `TPL_` (como `'JA_COMECOU'` ou `'COM_VALORES'`) conta como chave de idioma; num `Text::`, também passa o literal que é chave do en-GB do núcleo (`'INFO'`).
- Os módulos Barra (`mod_toolbar`), Título e Menu da administração têm acesso Special: grupo fora dele (os do Prometheus descendem de Registered) entra sem botões nem título; o instalador põe "Prometheus: interno" no Special (`NiveisDeAcessoDosPerfis`). O Playwright não move o `dragula` do `draggablelist`: confira o `saveOrderAjax` com um POST do formulário, token no corpo.
- Pacote: atualizar não desinstala a extensão que saiu do manifesto (fica presa a ele) e, no `postflight`, o namespace de biblioteca ou componente instalado na mesma requisição não carrega sozinho; o script do pacote cuida dos dois (`.claude/skills/joomla-prometheus/pacote.md`). A CLI do Joomla fala en-GB: texto do `.sys.ini` gravado como dado cai para pt-BR.
- Diálogo do Bootstrap dentro do cartão da lista fica sob o fundo escuro: o `lib_prometheus.motivo` o move para o `body` e liga o motivo ao `adminForm` pelo atributo `form`. Na conferência em Joomla descartável, a administração vem em en-GB e os nossos `.ini` (pt-BR, en-US, es-ES) não carregam: copie `administrator/language/en-GB` para `pt-BR` (tag no `langmetadata.xml`), instale pela descoberta da CLI e ponha pt-BR como idioma da administração.
- Campo de formulário que monta subcampos (`DinheiroField`): dentro de uma subclasse de `FormField`, `$subcampo->input` lê a propriedade protegida vazia sem passar pelo `__get()`; use `renderField()`. O subcampo criado por `FormHelper::loadFieldType()` não recebe o banco (o calendário exige `setDatabase()`), e `filter()`/`validate()` recebem o grupo do `Registry` como objeto, não como array.
- Requisição que só carrega plugins de sistema (o AJAX das permissões do `com_config`) não chega a plugin de conteúdo: o `plg_system_prometheusficha` importa o `plg_content_prometheusauditoria` no `onAfterInitialise`. Em plugin, o despachante vem de `$this->getApplication()->getDispatcher()`; `$this->getDispatcher()` lança exceção e derruba a administração. Atualizar a biblioteca apaga as pastas de idioma que não vêm no pacote (a cópia `en-GB` da conferência).
- Conferência com Playwright num Joomla novo: desligue o `plg_system_guidedtours`, cujo tour de boas-vindas navega a página para `index.php` no meio do roteiro; idioma pt-BR, en-US ou es-ES de mentira se faz copiando a pasta `en-GB` sem o `localise.php` (a classe repetida derruba o site). Na tela, `Route::_()` já devolve `&amp;`: com `$this->escape()` em volta, use `Route::_($url, false)`.
- `com_users`: excluir um grupo exclui a árvore abaixo dele; o lote da lista de Usuários grava os grupos direto no banco, sem evento de usuário (o `plg_user_prometheusgrupos` lê antes no `onAfterRoute` e compara no `onContentCleanCache`); o Salvar das Opções do `com_config` perde a mensagem da exceção na 6.2.2 (detalhe em `.claude/skills/joomla-prometheus/plugin.md`). Na conferência, a exclusão na lista de Grupos pede um `confirm()` nativo depois do diálogo do Joomla (Playwright: `page.on('dialog')`).
- Senha na conferência: o contêiner não alcança a consulta de senhas vazadas e o `plg_user_prometheussenha` recusa (falha fechada) até o `user:add` da CLI; crie os usuários antes de instalar o pacote ou troque, só no Joomla descartável, o endereço do serviço no arquivo instalado por um servidor falso (`php -S`). Tabela nova num componente que já está em 1.0.0 no `main` não chega por atualização a quem tem esse `main` instalado (o núcleo só roda `sql/updates` de versão maior): só a instalação limpa a cria.
- Na administração, sem `option` na URL, o núcleo só põe `com_cpanel` na entrada no `dispatch()`: ouvinte de `onAfterRoute` que mira o painel aceita a opção vazia (`AvisoDeSaude`). Para simular a falha de um componente na conferência, troque o `register()` do `services/provider.php` instalado por um que lança exceção e restaure a cópia depois.
- `transactionStart()` do banco do Joomla dentro de outra transação faz um novo `START TRANSACTION`, que confirma a de fora no MySQL e no MariaDB: transação que pode ficar aninhada usa `transactionStart(true)`, `transactionCommit(true)` e `transactionRollback(true)` (a `TransacaoJoomla` da biblioteca já faz isso). `RENAME TABLE` no Joomla descartável simula a falha de uma gravação.
- Testes de unidade (ADR 0007): `testes/phpunit.xml.dist`, rodado da raiz com `-c`; o `testes/bootstrap.php` carrega as classes pelo `<namespace>` dos manifestos, sem Joomla, e os dublês das portas ficam em `testes/Unidade/Dubles/`. Cobertura no contêiner da nuvem: `apt-get install -y php8.3-pcov`. Os checks (phpcs, PHPStan, PHPMD e linhas) também leem `testes/`; o Deptrac não, porque teste não é camada de extensão.
- Testes de integração: o `testes/Integracao/bootstrap.php` sobe a aplicação da administração (a da CLI não monta rotas: `Route::_()` devolve null), põe `$_SERVER['HTTP_HOST']`, chama `createExtensionNamespaceMap()` (sem ele as classes do Prometheus não carregam) e `loadLanguage()`; o carregador do Composer do Joomla precisa vencer o do repositório (PSR e Symfony em comum). Cada teste roda numa transação desfeita no `tearDown` (`TesteComBanco`): nada de DDL dentro dele, porque `RENAME TABLE` confirma a transação; para fazer uma gravação falhar, uma `CREATE TEMPORARY TABLE` com o nome da tabela a esconde sem confirmar. O instalador do Joomla pela CLI sai com 0 mesmo quando falha: confira o `configuration.php`. O `preparar-integracao.sh` apaga banco e site: exige `PREPARAR_INTEGRACAO_APAGAR=sim` e recusa o banco `prometheus`. No CI ele e o PHPUnit rodam com `-u www-data` e `umask 022`; exceção: o checkout é do usuário do runner, então o CI entrega ao www-data (`chown 33:33`) só o `build/` e o `_scratch/`, onde ele escreve o pacote e o cache do PHPUnit.
- Template filho do Atum: o padrão das opções só vira parâmetro do estilo na instalação e só para campo filho direto do `<fieldset>`; o Joomla recusa desinstalar o template padrão (o script do pacote devolve a administração ao Atum antes); a tela de entrada não tem `com_login` no `body` (`body:has(#content .login)`). Detalhes em `.claude/skills/joomla-prometheus/template-e-override.md`.
- Subformulário com layout próprio (`layout="x"` no campo `subform`): o layout sai do `layouts/` do componente e precisa de `rows-container` no `joomla-field-subform` para o botão de acrescentar ficar fora das linhas (`com_prometheus_contatos`). O `verificar-idiomas.php` aceita as chaves do diálogo do motivo pelo sufixo (`_TITULO`, `_TITULO_VARIOS`, `_EXPLICACAO`, `_ALERTA`). No Playwright a 360 px, as abas da ficha viram sanfona e os botões da barra ficam escondidos: abra a aba por `[aria-controls="<aba>"]:visible` e chame `Joomla.submitbutton()`.
- `com_privacy` só abre com `core.admin` (no componente e, no menu do `mod_menu`, também global): o pacote concede `core.admin` no `com_privacy` ao Administrador do Prometheus (`AclDoPacote`), e o `CssMenu` só mostra o item "Pedidos de privacidade" a quem tem `core.admin` global: o override do `mod_menu` no `tpl_prometheus_admin` o recoloca para o Administrador (decisão 4C). A visão `request` do `com_privacy` não dispara evento para os plugins `privacy` (PEN-208) e o `Status` do núcleo só tem `canRemove` e `reason`: a contagem sai na mensagem do `onPrivacyRemoveData`; o `RemoveDataEvent` não tem canal de falha, por isso a conferência prévia recusa antes (`impedimentoParaAnonimizar`).
- Modelo do Joomla: `getState()` dentro do `populateState()` entra em recursão (o estado ainda não está marcado) e estoura a memória; use `$this->state->get()`. Campo `sql` sem `key_field` e `value_field` gera aviso do PHP que, com o relato de erros no máximo, alarga a ficha a 360 px. `Joomla.submitbutton()` sem seletor procura `form.form-validate`: o formulário da tela precisa dessa classe. A busca de valor de domínio no MySQL não diferencia maiúsculas ('C' acha 'c'): a biblioteca confere o código exato no PHP (`ValoresDosDominios::ativo()`). Gravação concorrente de fila na conferência: um gatilho `AFTER INSERT` na auditoria que sobe a versão das outras filas (sem `BEGIN`, porque o cliente `mariadb` corta no `;`). Para vencer um bloqueio na conferência, envelheça `checked_out_time` e o `ultimo_sinal` de `#__prometheus_bloqueio_sinal`.
- Script que embrulha `Joomla.submitbutton` numa tela com o diálogo do motivo depende do asset `lib_prometheus.motivo` no `joomla.asset.json` (senão o `motivo.js`, carregado depois, pega a tarefa antes dele). Seleção com busca (`choices`) travada fica com o texto branco no Atum: o `tpl_prometheus_admin` dá a cor por `--choices-item-disabled-color` e tira o ×, a seta e o fundo azul (no tema escuro, a regra do Atum só perde para um seletor com `[data-type]`). As Opções do `com_privacy` não têm aba Permissões e só abrem com `core.admin` global; a gravação de regras pelo AJAX do `com_config` só exige `core.admin` no componente.
- Sem a API do GitHub (403 no contêiner da nuvem), a soma do pacote oficial para o `comparar-nucleo.sh` sai assim: baixe também o `.tar.zst` dos lançamentos, confira o SHA-512 com o `JOOMLA_SHA512` da imagem, extraia os dois (`zstandard` do Python; a imagem não tem `zstd`) e, com `diff -r` vazio, passe o SHA-256 do `.tar.gz` em `SHA256_OFICIAL`. Atualizar o pacote troca o `extension_id` da biblioteca (o núcleo a desinstala e reinstala) e copia os arquivos do componente que ficou na mesma versão (sem rodar `sql/updates`). O www-data do contêiner não lê a pasta do scratchpad (700): leve o pacote com `docker compose cp`.
- Testes de integração da entrega 2: o `bootstrap.php` põe o idioma da aplicação em `Factory::$language` (senão o `Text::` lê outro objeto e devolve a chave crua); anonimizar ou excluir de vez no teste exige o grupo Administrador do Prometheus, não só o Super User (`comoAdministradorDoPrometheus()` do `TesteComBanco`, com `Access::clearStatics()`); `insertObject()` recebe o objeto por referência (variável, não expressão). O teste da atualização (`AtualizacaoTest`) compara o banco com a foto tirada sobre o pacote 1.0.0, que sai do histórico do Git (no CI, checkout com `fetch-depth: 0`); o `ReinstalacaoTest` muda a ordem das chaves das Opções, por isso a foto se compara sem ordem e o `preparar-integracao.sh` roda de novo antes de repetir a suíte.
- Padrão de telas (ADR 0016 e 0018): as peças comuns (ⓘ, barra de preenchimento, lista de erros, blocos, janela, filtros, ícones de link, rolagem única) ficam no `tpl_prometheus_admin`, ligadas pelo override de `joomla/system/message.php`, e se marcam por atributos `data-prometheus-*`, porque o `verificar-telas` só aceita classes do Atum e do Bootstrap; referência a outro registro sai por `Referencia::link()` (layout `prometheus.registro.link`, consulta pela visão `leitura`, em janela a partir da ficha e como página a partir da lista, nunca por `task=<ficha>.edit`, que faria check-out só para consultar). O `verificar-telas` também lê os `.ini` e os `.sys.ini` e recusa código da documentação (RN-, RF-, C01, D-1, M2, ADR) e entrega, rodada ou decisão com número (nos três idiomas) em texto de tela; o `verificar-idiomas` exige `<RÓTULO>_DICA` em todo rótulo de campo e de coluna. O `table.columns` do núcleo tira o `d-md-table-cell` das células e o evento `close` do `<dialog>` chega depois do `close()`: detalhes em `.claude/skills/joomla-prometheus/template-e-override.md`. Toda coluna das listas ordena (RI-06): `ORDENAVEIS` do modelo, opções `fullordering` do `filter_*.xml` e `searchtools.sort` no cabeçalho; lista montada em memória ordena no PHP pelo estado `list.ordering`; na visão, `$state` e `$filterForm` sem tipo (a classe do núcleo os declara sem tipo). No Playwright, o clique no `searchtools.sort` navega para `#` antes de enviar: espere a rede. Componente que sobe de versão sem mudar o banco leva `sql/updates/mysql/<versão>.sql` vazio (o `verificar-atualizacoes-sql.sh` o exige).
- Sessão (RS-03): o keepalive das telas de edição (`com_ajax` sem plugin) renova a sessão nativa, por isso o `plg_user_prometheussenha` conta o tempo sem uso por conta própria (`TempoDaSessao`, último uso na sessão), e o keepalive, o sinal de vida do bloqueio e a consulta dos prazos não contam como uso. Mensagem depois do `logout()` num pedido da Ajax não chega à página de entrada: os pedidos paralelos da mesma página (sinal de vida e consulta) recriam a sessão de visitante e um sobrescreve o cookie do outro, e o `JsonResponse` consome a fila; o motivo vai num cookie próprio, lido só em página (`Sec-Fetch-Dest: document`), porque o fetch do keepalive vencido segue o redirecionamento à entrada. Com `format=json`, o `com_ajax` responde a recusa (visitante, exceção do ouvinte) com 200 e `success: false`, nunca 401 ou 403 (por isso o plugin devolve a própria falha como `erro` em `data`, e o `sessao.js` só vai à entrada depois de duas recusas seguidas), e `module` e `template` vêm antes de `plugin`. `$input->getCmd('x')` sem o segundo argumento devolve `null`, não `''`: compare com o padrão explícito (`getCmd('x', '')`). Na conferência, prazos curtos: `$lifetime` no `configuration.php` (minutos) e `sessao.minutos_aviso` na vigência; o limite do dia se testa recuando o `entrada` dentro do `data` da `#__session` (base64 de um `Registry` serializado; troque o número com expressão regular, sem `unserialize`, que precisa das classes do Joomla).
- PTAX (RD-16): a busca sai do servidor pelo `HttpFactory` do Joomla (5 s, sem seguir redirecionamento, só `https`), pelo `com_ajax` do `plg_system_prometheusficha` (`group=system&plugin=prometheusficha&tarefa=ptax`, POST com token); a falha volta como `erro` em `data`, nunca como exceção (o `com_ajax` a responderia com `success: false`). Na conferência, um servidor https falso (`ssl` do Python, certificado próprio copiado para `/usr/local/share/ca-certificates` do contêiner, `extra_hosts: host-gateway`) com o `cotacao.ptax_url` apontado para ele; o contêiner da nuvem não alcança `olinda.bcb.gov.br` (403 do proxy). O botão é `data-prometheus-ptax` (`lib_prometheus.ptax`); o calendário se preenche por `_joomlaCalendar.setDate()` e `callHandler()`, não pelo `value`.
- `$db->quoteName([...])` devolve array: concatenado (`'DISTINCT ' . $db->quoteName([...])`) vira a coluna `Array` e o PHPStan não acusa; use `implode(', ', ...)`. Opção fixa do XML num campo `Dominio` (o `*` "todas" de um filtro) não é valor do domínio, e o `DominioField` não a marca como inativo. Na conferência, o diálogo do motivo é um modal do Bootstrap (`#prometheus-motivo.show`, confirmar por `[data-prometheus-confirmar]`), não um `<dialog>`; numa coluna da lista em cartão, o conteúdo de um layout vai num só bloco, senão a pílula se espreme a 360 px. Tela de um componente aberta fora do `core.manage` (a lista Dispensas, para o grupo de dispensa): despachante próprio em `Administrator\Dispatcher\Dispatcher` (camada Dispatcher do Deptrac), com `protected $option` explícito (o núcleo deduziria `com_regras`), que libera só o controlador que o `dispatch()` vai escolher; o item do menu volta pelo override do `mod_menu`, porque o `CssMenu` o tira de quem não tem `core.manage`.
- Campo de relação (`RelacaoField`, tarefa 3.6): o "Novo" abre `task=<entidade>.add&tmpl=component&relacao=1` e só volta escolhido se o controlador dono chamar `parent::postSaveHook()` (o `ControladorDeFicha` redireciona à leitura com `escolhido=1`, que avisa a página por `postMessage`); o `relacao.js` põe `relacao` e `tmpl` ocultos no `adminForm` do iframe antes do `submitbutton`, porque o formulário do cadastro não os posta. Na instalação limpa, o `ComponentHelper` guarda a lista de componentes do começo da requisição e não vê o que o pacote acabou de instalar: as Opções de um componente da mesma instalação se leem do banco (`OpcoesDoComponente::valor()`, como no `gruposDosPerfis()`). Edição por seção (`layout=secao`) precisa estar no `TelaDeEdicao` do `plg_system_prometheusbloqueio`, senão não há faixa para os outros nem sinal de vida do dono. Depois de uma transação desfeita no `save`, use `setRedirect(url, msg, 'error')`, senão o "Item saved" do núcleo sobra na fila. Data da etapa já feita sai do histórico de status da Auditoria (`AuditoriaService::historicoDeStatus()`), em UTC, exibida pelo `HTMLHelper::date()`.
- Mensagem com HTML (`enqueueMessage`): o `InputFilter` do núcleo tira o atributo sem valor (`data-x` vira nada; use `data-x=""`) e o `sanitizeHtml` do `messages.js` só deixa `title` em `a`; por isso o "→ Ir" da recusa da transição é um link e o layout do ⓘ (`prometheus.campo.rotulo`) escreve `data-prometheus-dica=""`. Para simular, no Joomla descartável, um save recusado pela validação numa seção sem campo obrigatório, ponha um campo `required` no XML instalado do formulário e restaure a cópia depois.
- Questionário e registro da demanda (tarefa 3.5): `$input->getInt('x')` sem o segundo argumento devolve `null` no Joomla 6 (erro fatal em propriedade `int`): sempre `getInt('x', 0)`. O `verificar-telas` recusa `<input>` feito à mão: as opções de cada pergunta são campos `radio` de um `Form` montado na visão (layout `joomla.form.field.radiobasic`); `<th scope="col">` e `<dt>` com rótulo usam `Dica::coluna()`. O `[data-prometheus-ir]` do template tem `display: inline-flex`, que vence o atributo `hidden`: esconda com `d-none`. Data digitada no calendário (`31/12/2030`) chega ao servidor no formato da tela e o filtro do Joomla a converte errado: o controlador lê só `Y-m-d` estrito; no Playwright, preencha pelo `_joomlaCalendar` do `.closest('.field-calendar')`. A janela do `joomla-dialog` com `data-close-on-message` fecha com qualquer `postMessage` do iframe.
- ACL do pacote (`AclDoPacote`): o instalador aplica as regras de cada ativo uma vez só (o registro da instalação anota o ativo feito); mudar a regra de um componente já instalado não chega por atualização, só a uma instalação limpa (na conferência, grave o `rules` do `#__assets` à mão). Botão da barra que não deve validar o formulário (o Salvar de um rascunho incompleto): `->formValidation(false)` no `apply()`/`save()`; no Playwright, clique no `#toolbar-apply button`, porque `Joomla.submitbutton()` chamado direto valida tudo que não é `.cancel`.
- Apresentação e temperatura (tarefa 3.7): o Deptrac não deixa a visão (`View`, `tmpl`) usar `Dominio` nem `Aplicacao`; o que a tela precisa calcular com eles fica numa classe do `Extension` (`AvaliacaoNaTela`). O `verificar-idiomas` recusa prefixo de chave montado por concatenação (`'COM_X_Q' . $n`): use um mapa com as chaves inteiras; e `<dt>` com `Text::_('CHAVE')` literal exige a `_DICA`, por isso o resumo sai de um laço com variáveis. As questões e as respostas da temperatura vêm de domínios (o rótulo do campo sai do valor do domínio, no `getForm()`, e o ⓘ, da chave fixa do atributo `dica`, com o nome do artigo no `artigo`: `Dica::doCampo()`) e os pontos, de parâmetro; a resposta forjada cai na conferência de domínio do `ModeloDeFicha`. Um `<form>` de subformulário trocado por engano por um `<fieldset>` deixa o XML bem-formado, e o Joomla acha as seções pelo nome assim mesmo: confira a árvore do formulário (`grep -n '<form\|</form>'`), não só se ele carrega. No Playwright, o calendário se preenche como `AAAA-MM-DD` (outro formato grava data errada sem recusar), e a recusa ao gravar a seção recarrega só o iframe da janela: espere a resposta do POST, não a navegação da página. Parâmetro com formato próprio (as faixas do fator, os pontos por código) é um tipo do `TipoDoParametro` das Regras (`faixas`, `por_codigo`), que confere o formato ao gravar a vigência pelo mesmo leitor da biblioteca que o componente dono usa (`Parametro\FaixasDeDias`, `Parametro\InteirosPorCodigo`), sem as Regras dependerem dele; parâmetro que já tem vigência não muda de tipo pela semente. O `curl` do contêiner `joomla:6.2-php8.4-apache` não confia no proxy da nuvem: para o `comparar-nucleo.sh`, copie `/root/.ccr/ca-bundle.crt` para o contêiner e passe `CURL_CA_BUNDLE` e `HTTPS_PROXY`.
- Delegação (tarefa 3.8): o `ajax-badge` do item do preset só se desenha, no `mod_menu` do núcleo, em item com `target` ou sem link, e o esquema do preset só aceita `target` `_blank`: a contagem de Minhas delegações vem do override `tpl_prometheus_admin/html/mod_menu/default_submenu.php`, que põe a contagem também no link comum (o CssMenu inclui o arquivo dentro do `renderSubmenu()`, por isso a exceção do PHPStan). Em tela com `form-validate`, o diálogo do motivo (`DialogoDeMotivo::html`) vai depois do `</form>`, senão o motivo obrigatório e vazio barra o envio dos outros botões; a tela carrega `form.validate`, senão o `Joomla.submitbutton()` quebra. Modelo de e-mail do `com_mails` se grava pelo `TemplateModel` dele (`bootComponent('com_mails')`, `MVCFactoryServiceInterface` de `Joomla\CMS\MVC\Factory`; o `MailTemplate::createTemplate()` está obsoleto na 6.2), com `language` vazio, assunto e corpo como chaves do `.ini`, e as chaves `<OPÇÃO>_MAIL_<X>_TITLE` e `_DESC` para a lista (o `verificar-idiomas` aceita o sufixo); o idioma do e-mail é o da administração de quem recebe (ou o padrão da administração), e o `MailsHelper` do núcleo só carrega um idioma por extensão em cada requisição e procura os textos no site: a fábrica `IdiomaDoEmail` carrega os da administração, com o pt-BR por baixo. Uma só delegação aberta por prospecção: índice único na coluna gerada `aberta_de` (nula fora de sugerida e pendente), e a inserção que perde a corrida vira recusa de negócio. `FOR UPDATE` acrescentado ao texto da consulta perde os binds: os valores vão no texto (inteiros por `implode`, textos por `quote()`). Controlador não usa `Prometheus\Biblioteca\Evento` (Deptrac): quem despacha o evento é o serviço do componente (`Extension`). Um rádio por linha de tabela: um `Form` por linha, com só a opção dela e o mesmo nome, sem `required` (o validador confere cada rádio pelo id e barra as linhas não escolhidas). Mudança de status ou de seção que outro componente precisa ouvir: `onPrometheusRegistroMudou` (`RegistroMudouEvent`, repassado pelo `plg_system_prometheusficha`), disparado dentro da transação: a exceção de quem ouve desfaz a gravação, e o componente que não inicia vai ao log e é pulado (senão travaria toda transição). Impasse do banco (1213, ou 40001 no PDO) na releitura travada vira recusa de negócio. Na seção de uma ficha (`layout=secao`), o botão Salvar é `button[name=task]`, sem `task` oculto: no Playwright, clique nele (`Joomla.submitbutton()` posta sem tarefa e só recarrega). Na conferência, o Docker Hub pode responder 429 ao `mailpit`: um SMTP falso em Python (`smtpd`/`asyncio` gravando cada mensagem num arquivo) com `extra_hosts: host-gateway` serve.
- Conferência da atualização (tarefa 3.9): o pacote 1.1.0 da AL_XAVIER sai do commit `9829a43` (`git archive` e `montar-pacote.sh 1.1.0`, SHA-256 `3984206…`, igual ao instalado); os dados da versão anterior se criam pela tela com Playwright (os modelos dos Cadastros chamados direto pulam o controlador, que normaliza o CNPJ e mexe nas filas, e o `loadForm()` fora da requisição exige `JPATH_COMPONENT`); a foto do banco antes e depois é um `mariadb-dump --skip-extended-insert --order-by-primary --no-create-info` por tabela, comparado por `comm` (só versões das extensões e itens do menu de componentes mudam; o Joomla os recria). O `ferramentas/montar-pacote-anterior.sh` continua no 1.0.0 até a tarefa 3.10, que acerta os testes junto.
- Cabeçalho do Atum (`mod_user`): o `template.js` leva para o menu "…" todo item do cabeçalho cujo primeiro filho não tem a classe `dropdown`, e a menos de 768 px move os itens para a barra inferior; a pílula da sessão leva `dropdown` para o item (com o menu do usuário) ficar fora do "…", e `d-none` (não `hidden`) a esconde, porque `d-inline-flex` vence o atributo.
- Coluna de domínio nas listas (M1): ordena pelo rótulo exibido com `OrdemPorRotulo::expressao()` (`FIELD()` com os códigos de `FonteDosCampos::ordemDosRotulos()`, sem ler a tabela da Configuração; lista vazia cai na coluna crua); o apelido do `SELECT` vale dentro do `FIELD()` no `ORDER BY`. A ordem pela razão social da empresa (Contatos) vem de `EmpresasService::ordemPelaRazaoSocial()`. A linha clonada de um subformulário repete o `id` do resumo do ⓘ: o `dica.js` o troca no `subform-row-add`. `@var` com dois nomes num só bloco de comentário não passa no PHPStan.
- Tipo de parâmetro novo (3.13): a coluna `tipo` tem 10 caracteres (`url_https`, `limitado`); a semente não muda o tipo de quem já tem vigência, por isso `RegrasService::acertarTipo()` o muda (idempotente, só se as vigências que ainda valem cabem; senão, log) e a `semear()` das Regras o chama a cada instalação. Na conferência da PTAX, o servidor https falso precisa de `Content-Length` (sem ele o cURL acusa `unexpected eof` e a falha sai como "fora do ar", não como erro HTTP), e o tempo esgotado do `HttpFactory` vem como exceção com `timed out` na mensagem (`PtaxDoBancoCentral` separa os três motivos).
- Acabamento das Demandas (3.14): uma aba do `onPrometheusAbasDaFicha` pode levar ações para o quadro de outra ficha (`AbaDaFicha::comAcoes()`, `AcaoDoRequisito`): o quadro das Prospecções as acha por `acaoDoRequisito(<código>)`, sem escrever URL de outro componente. O `RelacaoField` aceita `filtro="chave=valor"`, que vai na busca do dono (o Líder escolhido usa `apto=conduzir`). Campo que só existe para parte dos usuários sai do `getForm()` do modelo (`removeField()`), e a conferência de quem forja o POST fica no caso de uso, lendo o valor cru de `jform`, porque o `validate()` descarta o que não está no formulário. Atualização que acrescenta coluna: o `ADD COLUMN` vai no `sql/updates/mysql/<versão>.sql` e no `install.mysql.utf8.sql`; coluna nula quer dizer "não gravado" e a tela não mostra zero.

## 16. Nunca

- Implementar sem especificação e plano aprovados, ou tela e documento sem mockup aprovado.
- Versionar teste antes da verificação humana.
- Inventar regra de negócio ou acrescentar o que não foi pedido.
- Push direto no `main`, commit vazio para o CI, histórico compartilhado reescrito ou teste desligado.
- Segredo ou dado pessoal real no repositório, em log, em mensagem ou no contexto de IA.
- Ação irreversível sem o ok explícito do Bruno.

No Prometheus, também nunca:

- Alterar o núcleo do Joomla.
- Apagar registro de negócio fora da exclusão definitiva, ou escrever num registro sem o bloqueio de edição.
- Mexer na versão congelada (`BrunoLXavier/Prometheus`, pastas da AL_XAVIER e Azure) a partir deste repositório.
- Rodar comando destrutivo na AL_XAVIER ou em produção sem ok escrito do Bruno na conversa.
- Expor HH, Risco de P&D ou custo por natureza à empresa.
