# 10. Interfaces externas e integrações

Base: ISO 29148 (requisitos de interface externa). Princípio: cada integração fica atrás de uma interface própria (porta e adaptador), para que trocar ou desligar o fornecedor não toque tela nem regra. Integração que não é essencial ao MVP fica para depois; cada uma é uma fonte de falha e de manutenção.

| ID | Nome | Sistema externo | Direção | No MVP? | Requisito | Questão |
| --- | --- | --- | --- | --- | --- | --- |
| RX-01 | Entrada pelo SSO | Diretório corporativo (SSO OIDC) | entrada | Não por ora | Contas locais no início; a autenticação deve permitir ligar SSO depois | Bruno |
| RX-02 | E-mail interno | E-mail interno (SMTP ou Microsoft Graph) | saída | Sim | Enviar avisos internos (designação, alertas RN-50 e RN-75); nunca à empresa | Bruno |
| RX-03 | Consulta de CNPJ | Consulta pública de CNPJ (BrasilAPI ou similar) | entrada | Poderia | Preencher razão social e endereço a partir do CNPJ; porte nunca vem da Receita (RN-25); com limite de consultas e cache | — |
| RX-04 | Pasta de trabalho | Pasta de trabalho no SharePoint/Teams ou em rede | link | Onda 2 | Sem integração (decisão do Bruno de 14/11, a TI não fornece a credencial): a prospecção guarda só o link da pasta de trabalho (RF-SHP-001), e os arquivos de registro e o áudio da reunião ficam no armazém do próprio sistema (RF-SHP-002 a 005, especificação `2026-11-14-arquivos-da-prospeccao.md`). | Bruno |
| RX-05 | Migração do Prometheus | Base do Prometheus ou CSV do Notion | — | Não | Descartado: sem migração | Bruno |
| RX-06 | Exportação em planilha | Exportação em planilha | saída | Deveria | Listas e relatórios em .xlsx/.csv | — |
| RX-07 | Acompanhamento EMBRAPII | Sistema de acompanhamento EMBRAPII | — | Não | Fora do escopo; o Líder registra lá (RN-59) | — |
| RX-08 | Plataformas de fomento | Plataformas de fomento | — | Não | Fora do escopo | — |
| RX-09 | Modelo de IA | Modelo de IA (API de mercado ou contêiner Docker com API compatível) | saída | Onda 3 | Camada institucional e pessoal; política de saída de dados (arquivo 12) | Bruno |
| RX-10 | Aplicativo de e-mail | Aplicativo de e-mail do usuário (`mailto:`) | saída | Onda 2 | Abrir o modelo E-xx preenchido (RF-MOD-001) | Bruno |
| RX-11 | Impressão em PDF | Impressão do navegador (PDF) | saída | Onda 2 | Documentos e apresentações em HTML/CSS para impressão (RF-DOC-002) | Bruno |
| RX-12 | Sistemas externos da casa | Formulários on-line (Forms), planilhas xlsx e arquivos csv de outras áreas | link | Onda 4 (4.4ah) | Sem integração: o sistema monta a página de apoio (resposta pronta para copiar, documentos para baixar, link do sistema em outra aba) e o arquivo xlsx ou csv a partir do cadastro do Administrador; a pessoa preenche e envia no sistema externo, e "Marcar como enviado" só registra o envio (RF-EXT-001 a 006). Link pré-preenchido só se o dono do formulário o liga. Os dados e documentos da empresa chegam pelo pedido no portal, não pelo sistema externo (RF-EXT-007 a 012) | Bruno |

## Regras comuns

- Se a integração estiver fora do ar, então o sistema deve continuar funcionando sem ela e avisar quem depende do resultado.
- Toda chamada externa tem prazo máximo e nova tentativa limitada.
- Credenciais de integração seguem RS-11.
- Teste automatizado usa um falso da integração; o teste com o serviço real é manual e documentado.
