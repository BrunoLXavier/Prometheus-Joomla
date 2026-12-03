# Registro de decisão de arquitetura (ADR) 0014: captura de achados pelo componente compartilhado `com_achados`

Data: 2026-12-03 · Situação: Aceito · Decidido por: Bruno Xavier

## Contexto

O plano previa o `com_prometheus_bugs` na entrega 9 (RF-BUG-001 a 005, RO-07), ainda não construído. Em 03/12/2026, no projeto do site interno do Centro de Tecnologia da Firjan SENAI SESI, também em Joomla 6.2, o Bruno pediu o mesmo recurso, com acréscimos:

- estados Aberto, Em análise, Aceito, Recusado, Em desenvolvimento e Implantado;
- conversa com respostas da administração;
- o autor gerindo os próprios chamados.

Ele decidiu construir lá um componente genérico e reutilizável, sem nada específico daquele site, para este projeto adotar (ADR 0003 daquele projeto). Depois, pediu que o planejamento deste projeto fosse atualizado.

## Decisão

- **O `com_prometheus_bugs` sai do plano.** Na entrega 9, o Prometheus adota o componente compartilhado `com_achados`, com o plugin de sistema que põe o botão nas telas, construído no projeto do site do Centro de Tecnologia.
- **Fora da regra de nomes:** o `com_achados` não segue `com_prometheus_<capacidade>` nem o namespace `Prometheus\…`, porque não é do Prometheus.
- **Decisões para a entrega 9:**
  - se ele entra no `pkg_prometheus` numa versão fixada ou se é instalado à parte;
  - as diferenças entre ele e os requisitos RF-BUG, listadas na PEN-202.
  - Essas decisões ficam com o Bruno, na especificação da entrega 9.

## Alternativas descartadas

- **Construir o `com_prometheus_bugs` aqui:** seria o mesmo recurso feito duas vezes, com manutenção em dobro.
- **Copiar o código do outro projeto e adaptar:** as duas cópias se separariam a cada correção.

## Consequências

- **Contagem:** o Prometheus passa a ter 25 componentes próprios, mais o `com_achados` compartilhado. A divisão do ADR 0005 continua valendo para os demais.
- **Dependência:** a entrega 9 passa a depender de o `com_achados` estar pronto e estável no outro projeto. Se não estiver, o Bruno decide se espera ou se volta ao componente próprio.
- **Compatibilidade:** o componente precisa servir a dois sistemas. Para isso, traz os três idiomas, deixa estados e tipos de marcação configuráveis e não usa a `lib_prometheus`. As regras deste projeto que ele não segue sozinho (parâmetros com vigência, domínios protegidos, auditoria e ACL) estão na PEN-202.
- **Regras e CI:** o Deptrac e as regras de dependência deste repositório não valem para o código do `com_achados`, que vive fora daqui. A conferência dele é feita no projeto de origem.
