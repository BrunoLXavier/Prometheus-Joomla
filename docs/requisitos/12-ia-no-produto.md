# 12. IA dentro do produto

Para a onda 3. Base: NIST AI RMF 1.0 e o perfil de IA generativa (NIST AI 600-1); ISO/IEC 42001:2023; ISO/IEC 25059:2023; OWASP Top 10 para aplicações com LLM (2025).

## 1. Configuração em duas camadas

| Camada | Quem configura | O que configura |
| --- | --- | --- |
| Institucional (padrão) | Administrador | Provedor (API de mercado ou modelo em contêiner Docker com API compatível), endereço, modelo, chave, limites de uso; vale para todos por padrão |
| Pessoal | O próprio usuário | O seu provedor, modelo e chave; substitui a institucional só para ele |

## 2. Saída de dados

O Administrador define quais entidades e campos podem sair do sistema para um modelo de IA; o usuário pode ajustar na sua configuração. Regra de combinação: o usuário só restringe o que o Administrador liberou, nunca amplia. Campos da RN-18 vêm bloqueados e só o Administrador libera.

## 3. Requisitos

| ID | Nome | Enunciado | Base | Prior. |
| --- | --- | --- | --- | --- |
| RIA-01 | Leitura com a ACL | A IA só lê dados com as permissões (ACL) do usuário que pergunta, nunca com usuário técnico. | OWASP LLM: permissões excessivas | Deve |
| RIA-02 | IA só sugere | A IA não executa ações que mudem dados; sugere, e a pessoa confirma. | NIST AI RMF (supervisão humana) | Deve |
| RIA-03 | Números do sistema | Números vêm de consultas do sistema, nunca de cálculo do modelo; cada número cita o registro de origem. | ISO 25059 | Deve |
| RIA-04 | Texto da empresa não confiável | Texto vindo da empresa (feedback do portal, descrições) é tratado como não confiável (injeção de instruções). | OWASP LLM01 | Deve |
| RIA-05 | Política de saída de dados | Antes de cada chamada, o sistema aplica a política de saída de dados (seção 2) e remove os campos não liberados; campos da RN-18 vêm bloqueados por padrão. | RN-18 | Deve |
| RIA-06 | Resposta marcada como IA | Toda resposta de IA é marcada como gerada por IA. | NIST AI 600-1 | Deve |
| RIA-07 | Chaves de API cifradas | Chaves de API (institucional e pessoais) são guardadas cifradas e nunca aparecem na tela depois de salvas. | RS-11 | Deve |
| RIA-08 | Registro de cada chamada | O sistema registra, por chamada, usuário, camada usada (institucional ou pessoal), provedor, campos enviados e custo estimado, sem guardar o conteúdo da conversa. | Decisão do Prometheus (não guardar conversas); auditoria | Deve |
| RIA-09 | Falha do provedor | Se o provedor falhar ou não estiver configurado, o chat avisa e o resto do sistema continua funcionando. | RX regras comuns | Deve |
| RIA-10 | Perguntas de referência | Um conjunto de perguntas e respostas esperadas é executado ao trocar de provedor ou de instrução (na onda 5, depois da verificação humana). | ISO 25059 | Deveria |
| RIA-11 | Ferramentas de leitura | O chat consulta indicadores e o funil por ferramentas de leitura que usam a ACL de quem pergunta e a política de saída; os campos calculados são declarados no catálogo da IA. | RIA-01, RIA-03, RIA-05 | Deve |

## 4. Riscos aceitos

- Sem consulta ao DPO: dados enviados a provedores externos não têm base legal confirmada pela instituição. A política de saída (RIA-05) é a única barreira.
- A camada pessoal permite que um usuário mande dados a um provedor que a instituição não contratou, limitado ao que o Administrador liberou.
