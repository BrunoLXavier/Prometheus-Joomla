# 02. Partes interessadas e perfis

Fonte: manual v1.13, seção 3.1 (papéis) e 3.2 (RACI). Os nomes de quem exerce cada papel ficam fora do repositório (dado pessoal; o Apêndice C do manual não entra).

## 1. Partes interessadas

| ID | Parte | Interesse | Influência | Como participa |
| --- | --- | --- | --- | --- |
| PI-01 | Bruno Xavier | Dono do produto e do projeto; decide escopo e aceite | Alta | Responde entrevistas, aprova mockups e specs, verifica na onda 4; os merges são feitos pelo agente com CI verde |
| PI-02 | Coordenação ISI SVP | Visão do funil, delegação, carga, aprovação de propostas | Alta | Valida requisitos de gestão; determina a obrigatoriedade de uso |
| PI-03 | Líderes Responsáveis (prospectores) | Registrar rápido, saber o que falta em cada etapa | Média | Usuários principais; testes de aceite |
| PI-04 | Mercado / Negócios (Regional) | Originar demandas, acompanhar | Média | Usuário de registro e consulta |
| PI-05 | Gerência de PD&I / Gerência Geral | Plano anual, de acordo em propostas acima do limite, indicadores | Alta, pouco uso | Aprovações pontuais |
| PI-06 | PMO de PDI | Validar cronogramas (RN-10) e registrar projetos | Média | Usuário pontual |
| PI-07 | NIT e Jurídico | NDA e instrumento contratual | Média | Usuário pontual |
| PI-08 | DICAP | Fomento, EMBRAPII | Média | Usuário pontual |
| PI-09 | Financeiro / Controladoria | Linhas dos Indicadores Nacionais e receita | Média | Usuário dos Indicadores |
| PI-10 | TI da instituição | Hospedagem, segurança, operação | Alta (pode vetar) | Avalia o sistema pronto; opera com o guia |
| PI-11 | Encarregado de dados (DPO) | Base legal, retenção, anonimização | Alta (pode vetar) | Não será consultado, risco R08 aceito; o aviso de privacidade do portal é validado pela Coordenação (RS-24) |
| PI-13 | Empresa / Parceiro convidado | Acompanhar a prospecção, ver documentos, dar feedback | Média | Usa o portal |
| PI-12 | Agentes de IA (Claude) | Requisitos legíveis, sem ambiguidade | — | Implementam sob as regras do AGENTS.md |

## 2. Perfis de usuário do sistema

Os perfis seguem os papéis do manual. Um usuário pode ter mais de um perfil; as permissões se somam.

| Perfil | Escopo | O que precisa fazer |
| --- | --- | --- |
| Líder Responsável | Interno | Conduzir as prospecções delegadas a ele: registros, NDA, soluções, cronograma, proposta, mudança de status, encerramento |
| Coordenação | Interno | Delegar, ver tudo, aprovar, ver carga, agir em qualquer prospecção, autorizar exceção de status |
| Mercado / Negócios | Interno | Registrar demanda, encaminhar a proposta à empresa (RN-69) |
| Gerência de PD&I / Gerência Geral | Interno | Aprovar plano anual, propostas acima de 2× o ticket médio (RN-66), indicadores |
| PMO de PDI | Interno | Validar cronogramas (RN-10), registrar projetos |
| NIT e Jurídico | Interno | NDA, cláusulas EMBRAPII, instrumento contratual |
| DICAP | Interno | Fomento, EMBRAPII, submissão |
| Financeiro / Controladoria | Interno | Linhas dos Indicadores Nacionais e receita |
| Equipe técnica | Interno | Revisão técnica da proposta |
| Apoio Administrativo | Interno | Apoiar a apresentação (logística da visita) e aplicar, com o PMO, o checklist mensal de qualidade dos dados (D-25) |
| Leitor | Interno | Só consultar |
| Administrador do sistema | Interno | ACL, parâmetros, motor de regras, termos, temas, módulos, IA |
| Empresa / Parceiro convidado | **Externo** | No portal: ver status, apresentações, atas e propostas liberadas para ele até a data limite; registrar feedback |

## 3. Necessidades por perfil (a validar em entrevista)

- **PI-03 Líder:** "Ao abrir uma prospecção, quero ver o que falta para passar de etapa, sem ler o manual."
- **PI-02 Coordenação:** "Quero ver numa tela quantas prospecções cada Líder conduz e quais estão paradas há mais de 14 dias (RN-74) ou sem retorno da empresa há 21 dias (RN-75)."
- **PI-04 Mercado:** "Quero registrar uma demanda em menos de 3 minutos e saber quem ficou com ela."
- **PI-10 TI:** "Quero saber onde os dados ficam, quem acessa e como se faz backup."

Cada necessidade vira um ou mais requisitos funcionais com origem `PI-xx`.
