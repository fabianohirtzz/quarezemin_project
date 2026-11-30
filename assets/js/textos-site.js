/**
 * Textos editáveis no painel (api/textos.php).
 *  · [data-texto="chave"]          texto simples
 *  · [data-texto-titulo]           primeira palavra em itálico dourado (<em>), resto romano
 *  · [data-texto-lista="chave"]    <li> com o ícone de check do primeiro item
 *  · [data-texto-pares="chave"]    <li><strong>título</strong><span>detalhe</span></li>
 * Sem resposta do servidor, fica o texto que já está no HTML.
 */
(() => {
  const alvos = document.querySelectorAll("[data-texto], [data-texto-lista], [data-texto-pares]");
  if (!alvos.length) return;

  const titulo = (el, txt) => {
    const [primeira, ...resto] = txt.trim().split(/\s+/);
    const em = document.createElement("em");
    em.textContent = primeira;
    el.replaceChildren(em, resto.length ? " " + resto.join(" ") : "");
  };

  fetch("api/textos.php", { headers: { Accept: "application/json" } })
    .then((r) => (r.ok ? r.json() : null))
    .then((j) => {
      if (!j || !j.ok || !j.textos) return;
      const t = j.textos;

      document.querySelectorAll("[data-texto]").forEach((el) => {
        const v = t[el.dataset.texto];
        if (typeof v !== "string" || !v.trim()) return;
        if (el.hasAttribute("data-texto-titulo")) titulo(el, v);
        else el.textContent = v;
      });

      document.querySelectorAll("[data-texto-lista]").forEach((ul) => {
        const itens = t[ul.dataset.textoLista];
        if (!Array.isArray(itens) || !itens.length) return;
        const icone = ul.querySelector("svg");
        ul.replaceChildren(...itens.map((txt) => {
          const li = document.createElement("li");
          if (icone) li.append(icone.cloneNode(true));
          li.append(txt);
          return li;
        }));
      });

      document.querySelectorAll("[data-texto-pares]").forEach((ul) => {
        const itens = t[ul.dataset.textoPares];
        if (!Array.isArray(itens) || !itens.length) return;
        ul.replaceChildren(...itens.map(([forte, detalhe]) => {
          const li = document.createElement("li");
          const s = document.createElement("strong");
          s.textContent = forte;
          li.append(s);
          if (detalhe) {
            const d = document.createElement("span");
            d.textContent = detalhe;
            li.append(d);
          }
          return li;
        }));
      });
    })
    .catch(() => {});
})();
