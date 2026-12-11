/**
 * Registrar demanda (RF-PRO-001, RF-DEM-007): ao escolher a empresa, o bloco com a UF, o porte, a empresa nova e as prospecções da
 * mesma raiz do CNPJ (as encerradas viram as opções da prospecção anterior, na porta 4); as respostas do questionário
 * chegam da janela e vão ao campo oculto do formulário.
 */
(() => {
  const formulario = document.querySelector('[data-prometheus-registrar]');

  if (!formulario) {
    return;
  }

  const empresa = formulario.querySelector('[name="jform[empresa_id]"]');
  const anterior = formulario.querySelector('[name="jform[prospeccao_anterior_id]"]');
  const porta = formulario.querySelector('[name="jform[porta_entrada]"]');
  const bloco = formulario.querySelector('[data-prometheus-bloco-empresa]');
  const lista = bloco.querySelector('[data-prometheus-anteriores]');
  const respostas = formulario.querySelector('[name="jform[respostas]"]');
  const escolhida = anterior.value;

  const mostrarPorta = () => {
    const reativacao = porta.value === formulario.dataset.prometheusReativacao;
    anterior.closest('.control-group').hidden = !reativacao;
    anterior.required = reativacao;
    anterior.classList.toggle('required', reativacao);
  };

  const carregar = async () => {
    const id = parseInt(empresa.value, 10) || 0;
    bloco.hidden = !id;
    anterior.querySelectorAll('option:not([value=""])').forEach((o) => o.remove());
    lista.replaceChildren();

    if (!id) {
      return;
    }

    const url = `${formulario.dataset.prometheusAnteriores}&empresa=${id}`;
    const resposta = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    const dados = (await resposta.json()).data || {};

    bloco.querySelector('[data-prometheus-uf]').textContent = dados.uf || '—';
    bloco.querySelector('[data-prometheus-porte]').textContent = dados.porte || '—';
    bloco.querySelector('[data-prometheus-empresa-nova]').textContent = dados.nova || '—';
    bloco.querySelector('[data-prometheus-sem-anteriores]').hidden = (dados.prospeccoes || []).length > 0;

    (dados.prospeccoes || []).forEach((p) => {
      // O link vem do layout da referência, montado e escapado no servidor.
      const item = document.createElement('li');
      item.innerHTML = p.html;
      lista.append(item);

      if (p.encerrada) {
        anterior.add(new Option(p.nome, p.id, false, String(p.id) === escolhida));
      }
    });
  };

  window.addEventListener('message', (evento) => {
    if (evento.origin !== window.location.origin || !evento.data || !evento.data.prometheusQuestionario) {
      return;
    }

    respostas.value = evento.data.prometheusQuestionario;
    formulario.querySelector('[data-prometheus-resumo]').textContent = evento.data.resumo || '';
    formulario.querySelector('[data-prometheus-respondido]').hidden = false;
  });

  empresa.addEventListener('change', carregar);
  porta.addEventListener('change', mostrarPorta);
  mostrarPorta();
  carregar();
})();
