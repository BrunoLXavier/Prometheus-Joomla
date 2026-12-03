/**
 * Sinal de vida da ficha aberta (plg_system_prometheusbloqueio, RF-BAS-005): a cada intervalo, enquanto a tela está
 * aberta, avisa o servidor que quem tem a posse continua editando. Recusado (a posse venceu ou o Administrador a
 * encerrou), para e avisa quem editava; falha de rede não para: o próximo sinal tenta de novo.
 */
((Joomla) => {
  const opcoes = Joomla.getOptions('prometheus.bloqueio');

  if (!opcoes) {
    return;
  }

  let relogio = null;

  const perdeu = () => {
    window.clearInterval(relogio);
    Joomla.renderMessages({ warning: [Joomla.Text._('PLG_SYSTEM_PROMETHEUSBLOQUEIO_PERDEU_A_POSSE')] });
  };

  const enviar = async () => {
    const dados = new FormData();

    dados.append('contexto', opcoes.contexto);
    dados.append('id', opcoes.id);
    dados.append(Joomla.getOptions('csrf.token'), '1');

    try {
      const resposta = await fetch(opcoes.url, {
        method: 'POST',
        body: dados,
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
      });
      const corpo = await resposta.json();

      if (!corpo.success) {
        perdeu();
      }
    } catch (erro) {
      // Rede fora ou resposta que não é JSON: o próximo sinal tenta de novo.
    }
  };

  enviar();
  relogio = window.setInterval(enviar, opcoes.intervalo);
})(Joomla);
