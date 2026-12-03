# Registro de decisão de arquitetura (ADR) 0010: telas no padrão do Atum e temas filhos gratuitos com a identidade da Firjan SENAI

Data: 2026-12-02 · Situação: Aceito; o mobile-first das telas nativas foi detalhado pelo [ADR 0012](0012-decisoes-da-prova-de-conceito.md) · Decidido por: Bruno Xavier

## Contexto

Os requisitos de interface vieram da versão congelada, que tinha padrão de telas próprio. No Joomla, os internos trabalham na administração (Atum) e a empresa no site (ADR 0004). O Bruno escolheu o padrão do Atum, reescrevendo os requisitos que brigam com ele (1A); pediu temas simples, futuristas e tecnológicos, gratuitos, mobile-first e responsivos, inclusive nas telas nativas, com as cores e a identidade da Firjan SENAI; e escolheu a paleta medida no site e uma fonte livre parecida (1A 2A).

## Decisão

- Padrão de telas: o do Atum; RI-37, 40, 43, 45, 46, 48, 50, 52, 54 e 56 reescritos para ele (especificação, seção 11).
- Dois temas, filhos dos nativos e gratuitos: `tpl_prometheus_admin` (Atum) e `tpl_prometheus_portal` (Cassiopeia). Sem template comercial nem framework externo.
- Identidade: destaque `#00ABE5` só como fundo ou destaque com texto escuro; texto `#212529`; cinzas `#505153`, `#8C8D91`, `#E2E4E9`, `#F3F4F6`; tema claro e escuro com contraste AA. Fonte livre (SIL OFL) parecida com a Averta, servida pelo sistema. O manual oficial é pedido à Comunicação da Firjan; chegando, as cores se ajustam.
- Mobile-first em todas as telas, inclusive as nativas: camada responsiva no filho do Atum e override de layout nativo onde o CSS não basta, conferidos a cada minor; a prova de conceito mede as telas nativas a 360 px.

## Alternativas descartadas

- Manter o padrão próprio da versão congelada: reescreveria a administração inteira, contra o ganho do ADR 0004.
- Template comercial: pago (RR-01) e fora do padrão oficial de atualização.
- Averta: licença paga; só entra com licença confirmada.

## Consequências

- Mais fácil: listas, edição, check-out, ACL e mensagens vêm prontos do Atum.
- Mais difícil: requisitos de interface ficam menos ricos (navegação com recarga, menu nativo); overrides precisam ser conferidos a cada minor.
- Feito na entrega 1 (03/12/2026): alta fidelidade com a identidade; fonte Figtree (1A); cores medidas até o manual oficial chegar (2A).
