/**
 * Páginas de produto: botão "Fazer pedido" abre o pop-up (<dialog id="pedido">).
 *  · Vinhos, tamanhos e o mínimo por item vêm do painel (api/produtos.php).
 *  · Sem o painel (site estático), o botão segue como link do WhatsApp.
 *  · O pedido vai para api/pedido.php; se o servidor não responder,
 *    abre o WhatsApp com o pedido escrito.
 */
(() => {
  const modal = document.getElementById("pedido");
  const botoes = document.querySelectorAll("[data-pedido]");
  if (!modal || !botoes.length || typeof modal.showModal !== "function") return;

  const form = modal.querySelector(".pedido-form");
  const lista = modal.querySelector("[data-pedido-itens]");
  const total = modal.querySelector("[data-pedido-total]");
  const status = form.querySelector(".visitas__status");
  const enviar = form.querySelector('button[type="submit"]');
  const WHATSAPP = "5548999546255";
  const MAX_ITENS = 15;

  let produtos = [];
  let minimo = 1;

  const setStatus = (msg, kind) => {
    status.textContent = msg;
    status.dataset.kind = kind || "";
  };

  const el = (tag, attrs = {}, ...filhos) => {
    const n = document.createElement(tag);
    Object.entries(attrs).forEach(([k, v]) => (k === "text" ? (n.textContent = v) : n.setAttribute(k, v)));
    n.append(...filhos);
    return n;
  };

  const porSlug = (slug) => produtos.find((p) => p.slug === slug);
  const porNome = (nome) => produtos.find((p) => p.nome === nome);

  function preencherTamanhos(selTam, produto, atual) {
    const tamanhos = produto ? produto.tamanhos : [];
    selTam.replaceChildren(...tamanhos.map((t) => el("option", { value: t, text: t })));
    if (atual && tamanhos.includes(atual)) selTam.value = atual;
    selTam.disabled = tamanhos.length < 2;
  }

  function atualizarTotal() {
    const soma = [...lista.querySelectorAll('[name="qtd"]')].reduce((s, i) => s + (parseInt(i.value, 10) || 0), 0);
    total.textContent = soma ? `Total: ${soma} ${soma === 1 ? "unidade" : "unidades"}` : "";
    const linhas = lista.children.length;
    modal.querySelector("[data-pedido-add]").hidden = linhas >= MAX_ITENS;
    lista.querySelectorAll(".pedido-item__remover").forEach((b) => (b.hidden = linhas < 2));
  }

  function novaLinha(slug) {
    const n = lista.children.length + 1;
    const selVinho = el("select", { name: "produto", required: "", "aria-label": `Vinho ${n}` },
      el("option", { value: "", text: "Escolha o vinho…" }),
      ...produtos.map((p) => el("option", { value: p.nome, text: p.nome })));
    const selTam = el("select", { name: "tamanho", "aria-label": `Tamanho ${n}` });
    const qtd = el("input", {
      type: "number", name: "qtd", min: String(minimo), max: "9999", step: "1",
      inputmode: "numeric", value: String(minimo), required: "", "aria-label": `Quantidade ${n}`,
    });
    const remover = el("button", { type: "button", class: "pedido-item__remover", "aria-label": `Remover vinho ${n}` });
    remover.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>';

    const linha = el("div", { class: "pedido-item" },
      el("label", { class: "visitas__field pedido-item__vinho" }, el("span", { class: "visitas__field-label", text: "Vinho" }), selVinho),
      el("label", { class: "visitas__field pedido-item__tam" }, el("span", { class: "visitas__field-label", text: "Tamanho" }), selTam),
      el("label", { class: "visitas__field pedido-item__qtd" }, el("span", { class: "visitas__field-label", text: "Qtd." }), qtd),
      remover);

    const p = porSlug(slug);
    if (p) selVinho.value = p.nome;
    preencherTamanhos(selTam, p);

    selVinho.addEventListener("change", () => preencherTamanhos(selTam, porNome(selVinho.value), selTam.value));
    qtd.addEventListener("input", atualizarTotal);
    remover.addEventListener("click", () => {
      linha.remove();
      atualizarTotal();
    });
    lista.append(linha);
    atualizarTotal();
    return linha;
  }

  function abrir(slug) {
    lista.replaceChildren();
    novaLinha(slug);
    setStatus("", "");
    modal.showModal();
    document.documentElement.classList.add("agendar-lock");
  }

  const fechar = () => modal.close();
  modal.addEventListener("close", () => document.documentElement.classList.remove("agendar-lock"));
  modal.addEventListener("click", (e) => {
    if (e.target === modal || e.target.closest("[data-pedido-fechar]")) fechar();
  });
  modal.querySelector("[data-pedido-add]").addEventListener("click", () => {
    const linha = novaLinha("");
    linha.querySelector("select").focus();
  });

  function itensDoForm() {
    return [...lista.children].map((l) => ({
      produto: l.querySelector('[name="produto"]').value,
      tamanho: l.querySelector('[name="tamanho"]').value,
      qtd: parseInt(l.querySelector('[name="qtd"]').value, 10) || 0,
    }));
  }

  function whatsappFallback(dados) {
    const linhas = [
      "Olá! Quero fazer um *pedido* de vinhos Quarezemin:",
      "",
      ...dados.itens.map((i) => `• ${i.qtd}x ${i.produto} (${i.tamanho})`),
      "",
      `*Nome:* ${dados.nome}`,
      `*E-mail:* ${dados.email}`,
    ];
    if (dados.cidade) linhas.push(`*Cidade:* ${dados.cidade}`);
    if (dados.observacoes) linhas.push(`*Observações:* ${dados.observacoes}`);
    window.open(`https://api.whatsapp.com/send?phone=${WHATSAPP}&text=${encodeURIComponent(linhas.join("\n"))}`, "_blank", "noopener");
  }

  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    form.querySelectorAll("[aria-invalid]").forEach((n) => n.removeAttribute("aria-invalid"));
    const invalido = [...form.querySelectorAll("[required]")].find((n) => !n.value.trim() || !n.checkValidity());
    if (invalido) {
      invalido.setAttribute("aria-invalid", "true");
      invalido.focus();
      if (invalido.name === "qtd") {
        return setStatus(`A quantidade mínima é de ${minimo} ${minimo === 1 ? "garrafa" : "garrafas"} por vinho.`, "error");
      }
      return setStatus(invalido.name === "produto" ? "Escolha o vinho." : "Preencha nome, WhatsApp e e-mail.", "error");
    }

    const fd = new FormData(form);
    const dados = {
      nome: fd.get("nome"), whatsapp: fd.get("whatsapp"), email: fd.get("email"),
      cidade: fd.get("cidade"), observacoes: fd.get("observacoes"), site: fd.get("site"),
      itens: itensDoForm(),
    };
    enviar.disabled = true;
    setStatus("Enviando o seu pedido...", "");

    let body = null;
    try {
      const res = await fetch(form.getAttribute("action"), {
        method: "POST",
        headers: { "Content-Type": "application/json", Accept: "application/json" },
        body: JSON.stringify(dados),
      });
      body = await res.json();
    } catch (_) {
      body = null;
    }
    enviar.disabled = false;

    if (body && body.ok) {
      form.reset();
      lista.replaceChildren();
      novaLinha("");
      return setStatus("Pedido recebido! Vamos falar com você pelo WhatsApp para combinar pagamento e entrega.", "ok");
    }
    if (body && body.error) return setStatus(body.error, "error");
    whatsappFallback(dados);
    setStatus("Abrimos o WhatsApp com o seu pedido escrito. É só enviar.", "ok");
  });

  // Carrega vinhos e tamanhos do painel. Sem resposta, o botão continua indo para o WhatsApp.
  fetch("api/produtos.php", { headers: { Accept: "application/json" } })
    .then((r) => (r.ok ? r.json() : null))
    .then((j) => {
      if (!j || !j.ok || !Array.isArray(j.produtos) || !j.produtos.length) return;
      produtos = j.produtos;
      minimo = Math.max(1, parseInt(j.minimo, 10) || 1);

      document.querySelectorAll("[data-tamanhos]").forEach((n) => {
        const p = porSlug(n.dataset.tamanhos);
        if (!p || p.tamanhos.length < 2) return;
        n.textContent = `Disponível em ${p.tamanhos.join(" · ")}`;
        n.hidden = false;
      });

      botoes.forEach((b) => b.addEventListener("click", (e) => {
        e.preventDefault();
        abrir(b.dataset.pedido);
      }));
    })
    .catch(() => {});
})();
