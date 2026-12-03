# Registro de decisão de arquitetura (ADR) 0004: decisões do mapeamento para o Joomla (versão, telas, workflow, perfis, wiki, login e arquitetura)

Data: 2026-12-01 · Situação: Aceito; a decisão 7 foi refinada pelo [ADR 0012](0012-decisoes-da-prova-de-conceito.md): o CRUD simples fica no ciclo nativo do Joomla · Decidido por: Bruno

## Contexto

O mapeamento do estado atual (`docs/migracao/mapeamento.md`) classificou cada capacidade dos requisitos como nativo do Joomla, extensão da comunidade ou desenvolver. Ficaram oito escolhas que mudam o resultado, levadas ao Bruno em entrevista numerada. Ele respondeu "1A 2A 3A 4A 5B 6B 7A com Clean Architecture 8B". Um dos achados: o Joomla 6.1, fixado no [ADR 0003](0003-migracao-para-o-joomla.md), está sem suporte desde o lançamento do 6.2.0, em 12/10/2026, porque o projeto Joomla só corrige a versão intermediária (minor) mais recente.

## Decisão

1. **Versão:** o Prometheus usa a minor atual do Joomla 6 (6.2 em 01/12/2026) e é atualizado a cada minor nova. Isso altera o "Joomla 6.1" do ADR 0003.
2. **Telas:** os usuários internos trabalham na administração do Joomla, com o template Atum; o site, com template filho do Cassiopeia, serve só ao portal da empresa.
3. **Status:** o quadro de status e as transições usam o workflow nativo (`com_workflow`), com um plugin que avalia os requisitos de cada transição. Antes do desenvolvimento, uma prova de conceito confirma que o workflow serve a um componente próprio.
4. **Perfis:** os perfis são os grupos de usuários do Joomla, com o comportamento nativo. Um plugin protege da exclusão os três perfis de que o código depende (Administrador, Coordenação e Empresa / Parceiro convidado). RF-ADM-005 a 011 foram reescritos para isso.
5. **Wiki:** a wiki é feita de artigos do Joomla, editáveis lá. A carga inicial vem do markdown do repositório (`docs/processo/` e os tutoriais); depois dela, o manual do processo e os tutoriais vivem no Joomla. As regras e os requisitos continuam com a fonte no repositório (hierarquia do `AGENTS.md`, seção 2), e as páginas das regras na wiki saem deles.
6. **Login do portal e tentativas de login:** o link mágico usa a extensão SimpleLogin, e o limite de tentativas usa a extensão Brute Force Stop. As duas só são instaladas depois que o código delas for lido e aprovado (ADR 0003).
7. **Arquitetura do código:** Clean Architecture dentro de cada componente. O domínio (entidades, valores e regras) e os casos de uso ficam em classes PHP puras, que não usam classes do Joomla; o MVC do Joomla (controladores, modelos e visões) é a camada de interface, e as tabelas e o acesso ao banco do Joomla são adaptadores das portas. A regra de dependência é verificada no CI.
8. **Dicionário de termos:** volta a ser cadastro no sistema, como na versão congelada (RF-I18N-006); o arquivo `docs/termos/dicionario.json` é o padrão versionado que a semente carrega e a exportação regrava.

## Alternativas descartadas

- Manter o Joomla 6.1 fixo, ou congelar no 6.2: instalação sem correções de segurança.
- Internos no site, com template próprio: mais código de tela para refazer o que a administração já traz.
- Motor de status próprio, portado da versão congelada: o outro setor não configuraria o quadro num painel conhecido.
- Reproduzir o cadastro de perfis da versão congelada: código para refazer o que os grupos nativos resolvem.
- Wiki só leitura, importada do repositório (a recomendação do agente): o Bruno preferiu que a wiki seja editável no Joomla, pelo setor que vai operá-lo.
- Link mágico próprio (a recomendação do agente): o Bruno preferiu a extensão, com a leitura do código antes da instalação.
- Só o MVC do Joomla, sem camada de domínio: regras e cálculos ficariam presos ao framework e ao banco.
- Dicionário só como arquivo: os termos do domínio deixariam de ser editáveis pelo Administrador.

## Consequências

- Mais fácil: o Joomla recebe correções de segurança; telas internas, ACL, check-out, workflow, grupos e artigos vêm prontos; o outro setor edita o manual sem passar por um PR.
- Mais difícil: cada minor nova do Joomla é testada antes de ser instalada (a minor pode trazer regressões, segundo o próprio projeto Joomla); os mockups das telas internas partem do Atum; o workflow nativo tem manual incompleto, daí a prova de conceito.
- A wiki editável cria duas fontes de documentação: o PR que muda comportamento não consegue atualizar o manual no Joomla. A forma de manter os dois em acordo está na PEN-199.
- A SimpleLogin tem um único mantenedor e nenhum histórico público de uso; a leitura do código antes da instalação é obrigatória, e uma falha grave nela leva o assunto de volta ao Bruno.
- As decisões foram aplicadas no `AGENTS.md`, no `README.md`, no ADR 0003, nos requisitos (RR-03, RR-12, RR-16, RQ-MAN-03, 07 e 08, RF-ADM-005 a 011, RF-I18N-006, RF-WIK-001 e 003), no guia dos requisitos e no mapeamento.
