# Guia dos requisitos

Este arquivo explica como o conjunto de requisitos está organizado, como cada requisito é escrito e como humanos e agentes de IA o usam. Leia-o antes de qualquer outro arquivo desta pasta.

Situação: **rascunho 0.3 (2026-10-30)**, com as decisões do Bruno aplicadas. Os requisitos estão `Proposto` até a aprovação de cada capacidade. Pontos em aberto: [`pendencias.md`](pendencias.md).

## 1. Categorias e de onde vêm

As categorias combinam cinco referências. Nenhuma delas sozinha cobre bem um sistema construído com agentes de IA, por isso a tabela diz o que cada uma contribui.

| # | Arquivo | Categoria | Base na literatura | Por que existe aqui |
| --- | --- | --- | --- | --- |
| 01 | `01-visao-e-negocio.md` | Requisitos de negócio | BABOK v3 (business requirements); Wiegers e Beatty, *Software Requirements* 3ª ed. | Diz por que o sistema existe e o que fica de fora. É a principal defesa contra o crescimento de escopo |
| 02 | `02-partes-interessadas.md` | Requisitos das partes interessadas | ISO/IEC/IEEE 29148:2018 (StRS); BABOK (stakeholder requirements) | Quem usa, quem decide, o que cada perfil precisa |
| 03 | `03-dominio-e-glossario.md` | Linguagem do domínio | Evans, *Domain-Driven Design* (linguagem ubíqua) | Um termo, um significado. Agentes inventam sinônimos quando o glossário falta |
| 04 | `04-regras-de-negocio.md` | Regras de negócio | Wiegers e Beatty (regras como categoria própria, fora dos funcionais) | As 80 regras do manual mudam em ritmo diferente das telas |
| 05 | `funcionais/` | Requisitos funcionais | ISO 29148 (SyRS/SRS); IREB CPRE; EARS (Mavin et al., 2009) | O que o sistema faz, por capacidade, um arquivo por capacidade |
| 06 | `06-dados.md` | Requisitos de dados | ISO/IEC 25012 (qualidade de dados); LGPD | Dicionário C01 a C37, classificação, retenção, migração |
| 07 | `07-qualidade.md` | Requisitos de qualidade | ISO/IEC 25010:2023; cenários de qualidade do arc42 e do ATAM (SEI) | Desempenho, confiabilidade, manutenibilidade etc., todos mensuráveis |
| 08 | `08-seguranca-e-privacidade.md` | Segurança e privacidade | OWASP ASVS 5.0; LGPD (Lei 13.709/2018) | Separado da qualidade porque tem verificação própria e risco jurídico |
| 09 | `09-interface-e-acessibilidade.md` | Interação e acessibilidade | ISO 25010:2023 (capacidade de interação); WCAG 2.2 | Inclui o portão de mockup antes do código |
| 10 | `10-integracoes.md` | Interfaces externas | ISO 29148 (interfaces externas) | E-mail, login, consulta de CNPJ, migração |
| 11 | `11-restricoes.md` | Restrições | IREB CPRE (constraints); Volere (mandated constraints) | Decisões que não estão em discussão: custo, hospedagem, idioma, leis |
| 12 | `12-ia-no-produto.md` | IA dentro do produto | NIST AI RMF 1.0 e perfil de IA generativa (NIST AI 600-1); ISO/IEC 42001:2023; ISO/IEC 25059:2023; OWASP Top 10 para aplicações com LLM (2025) | Aprovada na Decisão do Bruno: configuração institucional e por usuário |
| 13 | `13-transicao-e-implantacao.md` | Requisitos de transição | BABOK v3 (transition requirements) | Migração, convivência com o Prometheus e o Notion, treinamento |
| 14 | `14-operacao-e-suporte.md` | Operação e suporte | ISO 25010 (confiabilidade); práticas de SRE | Backup, restauração, monitoramento, atualização |
| 15 | `15-verificacao-e-aceite.md` | Verificação, aceite e rastreabilidade | ISO 29148 (verificação); BDD/Gherkin; DoR/DoD do Scrum | Como se prova que cada requisito foi cumprido |
| 16 | `16-riscos-premissas-dependencias.md` | Riscos, premissas e dependências | Volere (project issues); PMBOK | Inclui as lições do Prometheus |

Uma categoria a mais, própria de engenharia com IA, atravessa todos os arquivos: **legibilidade por agente**. Ela não tem arquivo; são as regras da seção 3.

## 2. Formato de um requisito

### 2.1 Identificador

| Prefixo | Categoria | Exemplo |
| --- | --- | --- |
| `NEG-` | Negócio | NEG-03 |
| `PI-` | Parte interessada | PI-07 |
| `RN-` | Regra de negócio (numeração do manual, nunca reaproveitada) | RN-71 |
| `RF-<capacidade>-` | Funcional | RF-PRO-012 |
| `RD-` | Dados | RD-05 |
| `RQ-` | Qualidade | RQ-DES-02 |
| `RS-` | Segurança e privacidade | RS-11 |
| `RI-` | Interação e acessibilidade | RI-04 |
| `RX-` | Interface externa | RX-02 |
| `RR-` | Restrição | RR-03 |
| `RIA-` | IA no produto | RIA-01 |
| `RT-` | Transição | RT-02 |
| `RO-` | Operação | RO-04 |

Um identificador nunca muda de significado nem é reaproveitado. Requisito descartado fica com situação `Descartado` e o motivo.

Nas tabelas de regras e requisitos, a coluna "Nome", logo depois do código, diz o assunto em 2 a 5 palavras, com os termos do dicionário (Administração › Termos › Dicionário; o padrão versionado é o `docs/termos/dicionario.json`); a página da regra na wiki a mostra no título ("RN-71 Mudança de etapa"). O RF definido por título já tem o nome no título.

### 2.2 Ficha

Todo requisito tem esta ficha. Campos vazios são proibidos; use "não se aplica".

```markdown
### RF-PRO-012 Mudar o status da prospecção

- **Enunciado (EARS):** Quando o Líder Responsável pedir a mudança de status, o sistema deve aceitar só um dos próximos status da seção 2.4 do manual e só com os campos obrigatórios da etapa preenchidos.
- **Origem:** manual v1.13, seção 2.4; RN-71
- **Prioridade (MoSCoW):** Deve
- **Critério de aceite:** ver cenários abaixo
- **Situação:** Proposto | Aprovado | Especificado | Implementado | Verificado | Descartado
- **Depende de:** RF-PRO-001
- **Notas:** —

Cenário: transição permitida com campos completos
  Dado uma prospecção em Triagem com C01 a C07 e C37 preenchidos
  Quando o Líder pede a mudança para Apresentação
  Então o status passa a Apresentação
  E o histórico registra data, hora e usuário (RN-73)

Cenário: transição recusada por campo faltando
  Dado uma prospecção em Triagem sem o C05
  Quando o Líder pede a mudança para Apresentação
  Então o sistema recusa e lista o campo C05 como pendente
```

### 2.3 Sintaxe EARS

Os enunciados seguem os padrões da EARS (*Easy Approach to Requirements Syntax*), que reduzem ambiguidade e são fáceis de converter em teste:

| Padrão | Forma | Uso |
| --- | --- | --- |
| Ubíquo | O sistema deve `<resposta>` | Vale sempre |
| Por evento | Quando `<gatilho>`, o sistema deve `<resposta>` | Ação do usuário ou de outro sistema |
| Por estado | Enquanto `<estado>`, o sistema deve `<resposta>` | Depende de uma situação |
| Indesejado | Se `<condição indesejada>`, então o sistema deve `<resposta>` | Erros, abusos, falhas |
| Opcional | Onde `<recurso existir>`, o sistema deve `<resposta>` | Funcionalidade configurável |
| Composto | Combinações dos anteriores | Usar com parcimônia |

### 2.4 Características de um bom requisito (ISO 29148, 5.2.5)

Antes de passar a `Aprovado`, cada requisito é conferido contra a lista:

1. **Necessário:** sem ele falta algo ao negócio; aponta uma origem (manual, RN, decisão).
2. **Singular:** uma única exigência. "E" no enunciado costuma indicar dois requisitos.
3. **Sem ambiguidade:** um só jeito de ler. Proibido: "rápido", "amigável", "flexível", "etc.", "quando possível".
4. **Verificável:** tem critério de aceite ou medida (o *fit criterion* do Volere).
5. **Viável:** cabe nas restrições do arquivo 11.
6. **Correto e conforme:** não contradiz as RN nem outro requisito.
7. **Independente de solução:** diz o quê, não o como. O como vai para a especificação da mudança.

O conjunto também precisa ser **completo, consistente e rastreável** (seção 5).

### 2.5 Prioridade

MoSCoW: **Deve** (sem ele não há entrega), **Deveria** (importante, contornável), **Poderia** (desejável), **Não terá agora** (registrado e fora desta versão). "Não terá agora" é uma prioridade legítima e serve para registrar ideias sem implementá-las.

## 3. Regras de legibilidade por agente

Estas regras vêm da prática com o Prometheus e das recomendações de desenvolvimento guiado por especificação (*spec-driven development*: GitHub Spec Kit, o formato `requirements.md` em EARS do Kiro) e do formato AGENTS.md.

1. **Um arquivo por capacidade, curto.** Meta de até 300 linhas. Um agente carrega só o que a mudança precisa. No Prometheus, arquivos de 38 KB a 100 KB lidos inteiros custaram contexto sem necessidade.
2. **Referência, não cópia.** Uma regra vive em um lugar; os outros arquivos citam o ID. Cópias divergem.
3. **Dicionário obrigatório.** Termo novo entra no dicionário (o cadastro, e o `docs/termos/dicionario.json` pela exportação) antes de aparecer num requisito.
4. **"Fora do escopo" explícito** em cada arquivo. O agente trata o silêncio como permissão.
5. **Exemplos concretos** (especificação por exemplo): valores, datas, nomes fictícios. O agente erra menos com exemplo do que com descrição abstrata.
6. **Requisito negativo também é requisito** ("o sistema não deve enviar e-mail à empresa").
7. **Decisão tomada é aplicada na hora** em todos os arquivos que ela afeta (requisitos, especificação, plano, AGENTS.md). Não existe diário de decisões: o git guarda o histórico. Só a decisão de arquitetura ou de processo vira registro de decisão de arquitetura (ADR) em `docs/decisoes/`. O agente não reabre uma decisão por conta própria; se achar que está errada, diz ao Bruno. Agentes tendem a "melhorar" escolhas que não entendem.
8. **Nada de dado pessoal real** em requisito, exemplo ou teste.

## 4. Ciclo de vida

```text
Proposto → Aprovado (Bruno) → Especificado (mudança com spec e plano) → Implementado (PR mesclado) → Verificado (aceite passou)
                 ↘ Descartado (com motivo)
```

Sem OpenSpec. O fluxo de uma mudança é (testes só depois da verificação humana):

1. Escolher requisitos `Aprovado` de uma capacidade.
2. Brainstorming (skill de brainstorming, entrevista número+letra) e mockups das telas e dos documentos (skill frontend-design) para validação.
3. Especificação da mudança em `docs/especificacoes/AAAA-MM-DD-<tema>.md`, citando os IDs.
4. Plano de implementação em `docs/planos/AAAA-MM-DD-<tema>.md`.
5. Implementação em um PR; o markdown do processo e as regras são atualizados no mesmo PR.
6. Verificação humana em homologação (onda 4).
7. Testes automatizados que citam os IDs, escritos depois da aprovação humana. A onda 5, que os escreveria na versão em TypeScript, foi cancelada em 01/12 com a migração para o Joomla ([ADR 0003](../decisoes/0003-migracao-para-o-joomla.md)); os requisitos continuam a referência da versão em Joomla, e os testes dela saem do plano da migração.
8. Atualização da situação dos requisitos e da matriz de rastreabilidade.

## 5. Rastreabilidade

Cada requisito aponta para trás (origem: manual, RN, decisão, parte interessada) e para frente (especificação, teste, PR). A matriz fica em `15-verificacao-e-aceite.md`. Teste automatizado cita o ID no nome, por exemplo `it('RF-PRO-012: recusa transição sem C05')`, para que uma busca simples mostre a cobertura.

## 6. Hierarquia das fontes

Quando duas fontes divergem, vale a de cima, e a divergência é registrada como pendência:

O sistema é a referência e o manual acompanha o sistema. Por isso o manual deixa de ser uma fonte acima dos requisitos e passa a ser **documentação gerada junto com cada mudança**: todo PR que muda comportamento atualiza, no mesmo PR, as regras (arquivo 04), que alimentam as páginas das regras na wiki. O manual do processo vive na wiki do Joomla depois da carga inicial de `docs/processo/` (ADR 0004); como mantê-lo em acordo com cada mudança está na PEN-199.

1. Lei (LGPD e outras) e normas internas da instituição.
2. Requisitos aprovados (esta pasta, incluindo as regras do arquivo 04).
3. Especificação da mudança.
4. Código, que deve concordar com 2 e 3; o manual em markdown descreve o resultado.

Quando o código e a documentação divergirem, a divergência é um defeito: corrige-se um dos dois no mesmo PR.
