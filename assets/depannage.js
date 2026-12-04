/* Règlement des dépannages téléphoniques : bouton de l'en-tête et fenêtre menant à Stripe */
(function () {
  "use strict";
  const { icon } = window.AXE;
  // Lien Stripe à prix fixe (30 €) : le montant affiché dans la fenêtre doit rester identique
  const LIEN = "https://buy.stripe.com/eVq14ha336gC9MufzM1VK00";
  const TEAMVIEWER = "https://download.teamviewer.com/download/TeamViewer_Setup_x64.exe";
  const actions = document.querySelector(".site-header .nav-actions");
  if (!actions) return;
  const PICTO = '<img src="images/depannage.png" alt="" width="22" height="22">';

  const btn = document.createElement("button");
  btn.type = "button";
  btn.className = "btn btn-sm btn-live";
  btn.setAttribute("aria-label", "Dépannage en direct");
  btn.innerHTML = `${PICTO}<span>Dépannage en direct</span>`;
  actions.prepend(btn);

  // Même entrée dans le menu du téléphone
  const li = document.createElement("li");
  li.className = "live-item";
  li.innerHTML = `<button type="button" class="btn btn-live">${PICTO}<span>Dépannage en direct</span></button>`;
  const nav = document.getElementById("nav-links");
  nav.append(li);

  const ov = document.createElement("div");
  ov.className = "overlay";
  const modal = document.createElement("div");
  modal.className = "modal live-modal";
  modal.inert = true;
  modal.setAttribute("role", "dialog");
  modal.setAttribute("aria-modal", "true");
  modal.setAttribute("aria-labelledby", "live-title");
  modal.innerHTML = '<div class="panel"></div>';
  document.body.append(ov, modal);
  const panel = modal.firstChild;
  let back = null;

  function show(html, focus) {
    panel.innerHTML = `<button type="button" class="icon-btn close" aria-label="Fermer">${icon("close")}</button>${html}`;
    panel.querySelector(".close").onclick = close;
    if (!modal.classList.contains("open")) back = document.activeElement;
    modal.inert = false;
    modal.classList.add("open"); ov.classList.add("open");
    setTimeout(() => panel.querySelector(focus || ".close")?.focus(), 60);
  }
  function close() {
    modal.classList.remove("open"); ov.classList.remove("open");
    modal.inert = true;
    back?.focus?.();
  }
  modal.addEventListener("click", (e) => { if (e.target === modal) close(); });
  document.addEventListener("keydown", (e) => { if (e.key === "Escape" && modal.classList.contains("open")) close(); });

  function form() {
    show(`
      <img class="live-picto" src="images/depannage.png" alt="" width="72" height="72">
      <h2 id="live-title">Règlement de votre dépannage téléphonique</h2>
      <p class="muted">Vous bénéficiez d'une assistance téléphonique AXE INFO ? Réglez votre intervention en toute sécurité.</p>
      <div class="live-price"><span>Dépannage à distance<br>de 0 à 30 minutes</span><strong>30,00 €</strong></div>
      <a class="btn btn-primary live-go" href="${LIEN}">Procéder au paiement</a>
      <a class="btn btn-ghost live-tv" href="${TEAMVIEWER}" rel="noopener">${icon("laptop")}Télécharger TeamViewer</a>
      <p class="live-os">Pour Windows 64 bits</p>
      <p class="live-safe">${icon("shield")}<span>Paiement sécurisé par Stripe</span></p>`, ".live-go");
  }

  btn.addEventListener("click", form);
  li.querySelector("button").addEventListener("click", () => {
    if (nav.classList.contains("open")) document.getElementById("burger").click();
    form();
  });
})();
