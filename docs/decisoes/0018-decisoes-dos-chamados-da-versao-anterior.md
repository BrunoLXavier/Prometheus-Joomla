# Registro de decisão de arquitetura (ADR) 0018: decisões sobre os chamados abertos da versão anterior

Data: 2026-12-11 · Situação: Aceito; complementa o [ADR 0016](0016-padrao-de-telas-da-entrada.md) · Decidido por: Bruno Xavier

## Contexto

Em 11/12/2026 foram lidos os 128 chamados (achados) da versão congelada, nas homologações da AL_XAVIER (123: 113 resolvidos e 10 abertos) e da VM do Azure (5 abertos), só com consulta ao banco. Os resolvidos já tinham virado requisito na versão congelada e vieram para esta versão com os requisitos. Dos 15 abertos, 10 já estão resolvidos pelo ADR 0016 e pelo desenho da rodada 3a. Os outros 5 pediam decisão, e o Bruno respondeu "1A 2A 3A 4A 5A". A triagem completa está nos arquivos do projeto (`chamados-versao-anterior/triagem.md`), fora do repositório, porque traz o texto dos chamados.

## Decisão

1. **Redefinir a senha (RS-06c):** só o nativo do Joomla, o "Exigir redefinição da senha" na ficha do usuário e o "Esqueceu a senha?" na entrada, explicado no tutorial da wiki. Sem botão de envio do link pela ficha.
2. **Rolagem única (RI-58):** só a página rola na vertical, com a barra sempre visível; nada de rolagem vertical dentro de tabela, bloco ou lista. Concilia o pedido de não ter barra vertical na lista de prospecções com o de manter a barra sempre visível para o layout não pular.
3. **Consulta de outro registro em janela (RI-09):** de dentro de uma ficha ou formulário, o link para outro registro abre a leitura dele na janela padrão, com o botão "Abrir como página"; links do menu e das listas abrem na página. Entra na rodada 3a e vale para as telas das entregas 1 e 2.
4. **Tour do sistema (RI-59):** tours guiados nativos do Joomla (`com_guidedtours`), com o de boas-vindas no primeiro acesso e o item "Tour" fixo no menu do usuário, que não se dispensa. Entrega 8.
5. **Relatar um problema:** ícone com a bandeira no cabeçalho do Atum, ao lado do menu do usuário, mais o atalho Ctrl+Alt+R (PEN-202, item h). É ação do sistema, não da página, por isso não vai para a barra de botões. Entrega 9.

## Alternativas descartadas

- **Botão "Enviar link de troca de senha" na ficha:** código próprio sobre tela nativa, com e-mail novo nos três idiomas, para um caso que o nativo já cobre.
- **Lista que cabe na tela, sem rolagem da página:** não funciona a 360 px.
- **Rolagem só dentro da tabela:** rolagem dupla, ruim no celular e no leitor de tela.
- **Abrir os registros em nova aba do navegador:** abas esquecidas prendem o bloqueio de edição.
- **Aviso fixo do tour no painel, sem ×:** contraria a regra de toda mensagem ter × (ADR 0016).
- **Relatar e Ajuda no fim da barra de botões de cada página:** exige script em toda tela nativa e própria.

## Consequências

- RI-09 e RS-06c reescritos; RI-58 e RI-59 novos; mapeamento (tours guiados) e PEN-202 (h) atualizados; PEN-201 registra a triagem.
- A tarefa 3.1 da rodada 3a ganha a rolagem única e a consulta de outro registro em janela (layout de link da `lib_prometheus` e visão de leitura em janela de empresa, contato, colaborador e prospecção): cerca de um dia a mais.
- A entrega 8 escreve os tours guiados de cada tela e os confere a cada minor do Joomla.
- Os chamados continuam abertos na versão congelada, que não recebe alteração.
