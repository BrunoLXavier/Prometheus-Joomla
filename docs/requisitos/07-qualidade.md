# 07. Requisitos de qualidade

Base: ISO/IEC 25010:2023, que organiza a qualidade do produto em nove características (a versão de 2023 trocou "usabilidade" por **capacidade de interação**, "portabilidade" por **flexibilidade** e acrescentou **segurança operacional**). Cada requisito é escrito como cenário de qualidade (arc42, seção 10; ATAM): fonte, estímulo, ambiente, resposta e **medida**. Requisito sem medida não é aceito.

Números para ~25 usuários internos e contatos convidados das empresas.

## 1. Adequação funcional

| ID | Nome | Cenário | Medida |
| --- | --- | --- | --- |
| RQ-FUN-01 | Testes das regras de validação | Toda RN classificada como validação (arquivo 04) tem teste automatizado que a exercita (onda 5, depois da verificação humana) | 100% das RN de validação com teste que cita o ID |
| RQ-FUN-02 | Cálculos conferidos | Cálculos (valor, marcos, carga, empresa nova) conferem com um conjunto de casos calculados à mão | 0 divergências no conjunto de referência |

## 2. Eficiência de desempenho

| ID | Nome | Cenário | Medida |
| --- | --- | --- | --- |
| RQ-DES-01 | Abertura das listas | Usuário abre uma lista com filtros, base de 5 mil prospecções, rede interna | p95 ≤ 1,5 s até a lista utilizável |
| RQ-DES-02 | Gravação do formulário | Usuário salva um formulário | p95 ≤ 1 s |
| RQ-DES-03 | Usuários simultâneos | 25 usuários simultâneos em horário de pico | sem degradação acima das medidas acima |

## 3. Compatibilidade

| ID | Nome | Cenário | Medida |
| --- | --- | --- | --- |
| RQ-COM-01 | Exportação de listas | Exportação de listas abre no Excel e no LibreOffice sem ajuste | arquivo .xlsx ou .csv UTF-8 com BOM |
| RQ-COM-02 | Navegadores suportados | Navegadores suportados | duas últimas versões de Edge e Chrome |

## 4. Capacidade de interação

Detalhe no arquivo 09.

| ID | Nome | Cenário | Medida |
| --- | --- | --- | --- |
| RQ-INT-01 | Primeiro registro de demanda | Líder que nunca usou o sistema registra uma demanda | ≤ 3 minutos, sem ajuda, em teste com 3 pessoas |
| RQ-INT-02 | Recusa compreensível | Ao ser recusada uma transição, o usuário entende o que falta | 3 de 3 participantes acertam a correção no teste |

## 5. Confiabilidade

| ID | Nome | Cenário | Medida |
| --- | --- | --- | --- |
| RQ-CON-01 | Disponibilidade | Disponibilidade em dias úteis, 7h às 20h | ≥ 99% por mês, em produção |
| RQ-CON-02 | Perda de dados | Perda de dados após falha do servidor | Adiado (sem backup por enquanto) |
| RQ-CON-03 | Retomada após falha | Tempo para voltar a operar após falha | Adiado junto com RQ-CON-02 |
| RQ-CON-04 | Edição simultânea | Dois usuários tentam editar o mesmo registro | o segundo não entra em edição e vê "Em edição por <nome> desde <hora>"; nenhuma gravação é perdida em silêncio (RF-BAS-003 a 007) |

## 6. Segurança da informação

Detalhe no arquivo 08.

## 7. Manutenibilidade

Esta característica pesa mais que o normal, porque o código é escrito e mantido por agentes e revisado por uma pessoa.

| ID | Nome | Cenário | Medida |
| --- | --- | --- | --- |
| RQ-MAN-01 | Mudança de regra | Uma regra de negócio muda no manual | a mudança toca 1 módulo de domínio e seus testes; parâmetros mudam sem deploy |
| RQ-MAN-02 | Tamanho de arquivos e funções | Tamanho dos arquivos e das funções (Clean Code) | ≤ 300 linhas por arquivo, ≤ 40 linhas por função, complexidade ciclomática ≤ 10 e ≤ 4 parâmetros por função; o CI falha acima disso, pela ferramenta que o plano da migração escolher para o PHP |
| RQ-MAN-03 | Domínio isolado | Regras de domínio isoladas de framework e banco | domínio testável sem banco e sem rede; cobertura de linhas ≥ 90% no domínio a partir da onda 5 |
| RQ-MAN-04 | Tempo do CI | Tempo do CI de um PR em homologação | ≤ 10 min do push ao resultado, mesmo sem testes |
| RQ-MAN-05 | Dependências | Dependências | 0 vulnerabilidades críticas ou altas conhecidas sem exceção registrada |
| RQ-MAN-07 | Regra de dependência | Regra de dependência da Clean Architecture | verificada no CI (dependency-cruiser): `dominio/` não importa nada de fora dele; `aplicacao/` importa só `dominio/` e as próprias portas; `infra/` implementa as portas; `interface/` chama só casos de uso; um componente usa outro só pelos casos de uso dele; `src/base` não importa `src/componentes` nem `src/app` (o que vem deles chega pela composição da aplicação, em `src/app`), salvo o registro dos termos (`src/base/termos/infra/arquivos-de-termos.ts`), que junta os `termos/*.json` dos componentes; 0 violações |
| RQ-MAN-08 | SOLID | SOLID | cada caso de uso é uma classe ou função com uma responsabilidade; casos de uso dependem de portas (interfaces), nunca de Drizzle, Next.js ou SDK; as implementações são ligadas num ponto de composição por componente; revisão de cada PR confere |
| RQ-MAN-09 | Padrão de telas | Padrão de telas | verificado no CI (lint próprio e `pnpm padrao`): controle, cor, classe, texto e código fora do padrão falham o PR; a lista de exceções conhecidas só diminui (RI-48) |
| RQ-MAN-06 | Ambiente de desenvolvimento | Uma pessoa nova sobe o ambiente de desenvolvimento | ≤ 30 min seguindo o README, com um comando |

## 8. Flexibilidade

| ID | Nome | Cenário | Medida |
| --- | --- | --- | --- |
| RQ-FLE-01 | Troca de hospedagem | Mudar de servidor ou de provedor de hospedagem | restauração do backup e subida em outro host em ≤ 1 dia de trabalho |
| RQ-FLE-02 | Configuração por ambiente | Configuração por ambiente | só por variáveis de ambiente; nenhum segredo no código |

## 9. Segurança operacional (safety)

| ID | Nome | Cenário | Medida |
| --- | --- | --- | --- |
| RQ-SAF-01 | Ações em massa | Inativação, exclusão definitiva, encerramento ou mudança em massa | sempre pede confirmação com motivo e fica na auditoria; a exclusão definitiva é só do Administrador e só sem dependências (RD-14) |
| RQ-SAF-02 | Manutenção em produção | Migração ou script de manutenção em produção | só roda após simulação e backup, com aprovação escrita do Bruno |
