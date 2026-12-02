# 16. Riscos, premissas e dependências

Base: Volere (*project issues*); PMBOK (registro de riscos). Atualizado em 2026-10-30. Os riscos R01 a R08 vêm do que aconteceu no Prometheus entre 2026-10-05 e 2026-10-26, medido nos registros do projeto.

## 1. Riscos

| ID | Risco | Evidência ou causa | Prob. | Impacto | Resposta |
| --- | --- | --- | --- | --- | --- |
| R01 | Crescimento de escopo antes do sistema em uso | ACL configurável, 3 idiomas, IA local, temas, módulos, wiki e feedback de tela entraram na primeira semana (ADR-0004 a 0007); o sistema nunca foi usado em produção | Alta | Alto | Escopo livre aceito; mitigação pela ordem das ondas: cadastros utilizáveis primeiro |
| R02 | Stack que briga com os requisitos | Strapi aceita um papel por usuário; autoria só para usuários do admin; contornos em middlewares | Média | Alto | Monólito sem CMS (RR-03); sem spike, por decisão |
| R03 | Retrabalho de interface | 7 ondas de redesenho + revisão completa das telas em 3 semanas | Alta | Médio | Padrão de tela aprovado antes da primeira tela (RI-02) |
| R04 | Custo de uso dos agentes | US$ 614 equivalentes em 29 sessões; 3 conversas = 52% do custo; contexto de 200 mil a 370 mil tokens por chamada | Alta | Alto | Uma mudança por conversa; arquivos curtos; orçamento por mudança |
| R05 | Infraestrutura pessoal como dependência | Pilha local na AL_XAVIER com implantação automática; quedas por atualização do Docker Desktop e disco cheio (505 GB de vhdx) | Média | Alto | CI nos runners do GitHub; homologação na AL_XAVIER aceita, com retorno automático em falha de implantação (RT-08) e com alerta de disco (RO-08) |
| R06 | Uma pessoa decide, testa, opera e aprova tudo | Todos os merges, testes de aceite e operações dependeram do Bruno | Alta | Alto | Dono do produto substituto e TI no guia de operação |
| R07 | Adoção baixa | Notion continua editável em paralelo | Alta | Alto | Data de corte apoiada pela Coordenação; piloto (RT-03) |
| R08 | Pendências jurídicas sem dono | Consulta ao DPO (N-33) adiada desde outubro; o aviso de privacidade do portal é validado pela Coordenação (RS-24) | Média | Alto | Aceito pelo Bruno; política de saída de dados para IA (RIA-05) |
| R09 | Recomeço repete o mesmo resultado | O formato muda, mas as mesmas pessoas, pedidos e ferramentas continuam | Média | Alto | Responder o bloco A do questionário antes de qualquer especificação |
| R10 | Perda do que já funcionava | PRs #1 a #111 no Prometheus, migração revisada de 359 prospecções | Média | Médio | Reaproveitar manual, domínio, regras de migração e decisões |
| R11 | Escopo total com prazo de 1 semana | O escopo total traz de volta todo o escopo do Prometheus, que não ficou pronto em 3 semanas | Alta | Alto | Prazo de 1 semana só para a onda 1 |
| R12 | Portal externo sem MFA, sem backup e sem DPO | Contas locais sem MFA, sem backup e sem consulta ao DPO, e a empresa vê propostas sob NDA | Média | Alto | Link mágico para os convidados e backup antes de abrir o portal em produção |
| R13 | "Proteção contra download" não existe de fato no navegador | Todo conteúdo exibido pode ser capturado (print, ferramentas do navegador) | Certa | Médio | Marca-d'água, link curto e registro de visualização; a baixa permitida ao convidado é a impressão para PDF com a marca-d'água do visualizador (RS-15); alinhar a expectativa com a Coordenação |
| R14 | Arquivos editados pela interface num contêiner se perdem a cada rebuild e não existem na Cloudflare | Termos em arquivo por componente, editados pela tela | Alta | Médio | Arquivo como padrão e sobreposição no banco |
| R15 | Sem testes até a onda 5 (cancelada em 01/12, ADR 0003: a versão congelada fica sem testes) | Testes só depois da verificação humana: defeitos básicos chegam à onda 4 | Alta | Médio | Lint, tipos e build no CI; revisão automática por PR; roteiro da onda 4 por requisito |
| R16 | ~~Homologação em Node (Docker) e produção em Cloudflare Workers têm ambientes diferentes~~ Descartado em 01/12/2026: risco da pilha TypeScript, que não existe na versão em Joomla (ADR 0003) | Workers não tem sistema de arquivos e limita CPU por requisição no plano gratuito | — | — | — |
| R17 | Veto institucional com o sistema pronto | Aprovação da TI só no fim | Média | Alto | Aceito pelo Bruno; guia de operação e inventário de dados prontos para a avaliação |
| R18 | Reescrita do histórico não apaga tudo | PRs antigos mantêm referências (`refs/pull/*`) e páginas com diffs no GitHub | Certa | Médio | Pedido ao suporte do GitHub para remover referências e visualizações em cache |
| R19 | Nada do Prometheus pode ser recuperado | Apagado sem dump; histórico reescrito | Certa | Médio | Aceito pelo Bruno; o conhecimento útil já está nos requisitos e na memória do projeto |
| R20 | Defeito chega ao `main` sem olhar humano | Merge direto com CI verde (RR-18), e o teste só entra depois da verificação humana (ADR 0007 e 0008) | Média | Médio | CI com análise estática, regra de dependência e idiomas; revisão por PR; instalação e verificação do Bruno ao fim de cada entrega, antes da produção; `git revert` do PR |
| R21 | Bloqueio de edição abandonado trava o trabalho | Quem abre a edição e fecha o navegador ou some | Alta | Baixo | Bloqueio expira sem sinal de vida (15 min, parâmetro); o Administrador encerra o bloqueio (RF-BAS-005 e 006) |
| R22 | Cotação digitada errada distorce indicadores e regras | A cotação é manual (RD-16) | Média | Médio | Valor convertido ao lado do original; cotação salva por data e reaproveitada; auditoria; PEN-003 (PTAX automática) |
| R23 | Clean Architecture aumenta o código e o tempo da onda 1 | Portas, casos de uso e composição para cada componente | Média | Médio | Base genérica (fábrica de cadastros, CRUD de domínio) e portas só onde há troca real de implementação |

## 2. Premissas

| ID | Premissa | Se falhar |
| --- | --- | --- |
| P01 | O manual v1.13 descreve o processo real | Revisar o manual antes de especificar a capacidade afetada |
| P02 | Os planos gratuitos do Supabase e da Cloudflare comportam a produção | Rever hospedagem na onda 6, incluindo o Azure da corporação |
| P03 | ~25 usuários internos e contatos convidados das empresas no portal | Rever desempenho e segurança |
| P04 | O Bruno dispõe de 3 a 6 h por semana para entrevistas, revisões e aceite | A onda 4 (verificação humana) atrasa |

## 3. Dependências externas

| ID | Dependência | Dono | Necessária para |
| --- | --- | --- | --- |
| D01 | Servidor ou nuvem de produção | TI | Implantação |
| D02 | Credencial de aplicativo do Microsoft Graph para a pasta pai do SharePoint/Teams. Não será obtida (decisão do Bruno de 14/11): a integração fica desligada e a tarefa 4.4q desenha outra forma (PEN-140) | TI | RF-SHP-002 |
| D03 | Planilha-modelo da D-08 com os 14 critérios de risco | Bruno | RF-CUS-004 (PEN-002) |
| D04 | Apoio da Coordenação à data de corte | Coordenação | RT-03 |
| D05 | Subpasta 08_Restrito dos arquivos da prospecção, no sistema, e os perfis que a acessam (ACL `arquivo_restrito`) | Bruno / NIT | RN-51 |
