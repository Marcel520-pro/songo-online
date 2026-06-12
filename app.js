// ============================================================
//  app.js — JavaScript du jeu Songho (version en ligne)
//  Polling toutes les 3s, envoi de coups via fetch, mise à jour UI
// ============================================================

function initSongho(PARTIE, JOUEUR, BASE, dernierUpdateInitial) {
  if (!PARTIE || !JOUEUR) return;

  let dernierUpdate = dernierUpdateInitial;
  let intervalPolling = null;

  // ---- POLLING : récupère l'état toutes les 3 secondes ----
  function rafraichir() {
    fetch(BASE + '?action=etat&partie=' + PARTIE)
      .then(r => r.json())
      .then(jeu => {
        if (!jeu || jeu.erreur) return;
        if (jeu.updated_at !== dernierUpdate) {
          dernierUpdate = jeu.updated_at;
          mettreAJourUI(jeu);
        }
      })
      .catch(() => {}); // silencieux si réseau coupé
  }

  intervalPolling = setInterval(rafraichir, 3000);

  // ---- JOUER UN COUP ----
  window.jouerCoup = function(caseIdx) {
    document.querySelectorAll('.case-btn').forEach(b => b.disabled = true);

    const form = new URLSearchParams();
    form.append('case', caseIdx);

    fetch(BASE + '?action=jouer&partie=' + PARTIE + '&joueur=' + JOUEUR, {
      method: 'POST',
      body: form,
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
    })
    .then(r => r.json())
    .then(jeu => {
      if (jeu.message_temp) {
        const msgEl = document.getElementById('message');
        if (msgEl) msgEl.textContent = jeu.message_temp;
      }
      mettreAJourUI(jeu);
    });
  };

  // ---- METTRE À JOUR L'INTERFACE SANS RECHARGER ----
  function mettreAJourUI(jeu) {
    // Message principal
    const msgEl = document.getElementById('message');
    if (msgEl) msgEl.textContent = jeu.message;

    // Scores
    const spans = document.querySelectorAll('.scores span');
    if (spans[0]) {
      spans[0].innerHTML = 'Joueur 1' + (JOUEUR == 1 ? ' <span class="moi-badge">moi</span>' : '')
                         + ' : ' + jeu.scores[1] + ' pts';
    }
    if (spans[1]) {
      spans[1].innerHTML = 'Joueur 2' + (JOUEUR == 2 ? ' <span class="moi-badge">moi</span>' : '')
                         + ' : ' + jeu.scores[2] + ' pts';
    }
    spans.forEach(s => s.classList.remove('actif'));
    if (!jeu.termine && spans[jeu.joueur - 1]) {
      spans[jeu.joueur - 1].classList.add('actif');
    }

    // Plateau J2 (cases 13,12,11,10,9,8,7)
    const ordre_j2 = [13, 12, 11, 10, 9, 8, 7];
    document.querySelectorAll('#rangee_j2 .case-btn').forEach((btn, i) => {
      const c = ordre_j2[i];
      const jouable = !jeu.termine && jeu.joueur === 2 && jeu.cases[c] > 0 && JOUEUR === 2;
      btn.querySelector('.nb').textContent = jeu.cases[c];
      btn.disabled = !jouable;
      btn.classList.toggle('jouable', jouable);
      btn.onclick = jouable ? () => jouerCoup(c) : null;
    });

    // Plateau J1 (cases 0,1,2,3,4,5,6)
    const ordre_j1 = [0, 1, 2, 3, 4, 5, 6];
    document.querySelectorAll('#rangee_j1 .case-btn').forEach((btn, i) => {
      const c = ordre_j1[i];
      const jouable = !jeu.termine && jeu.joueur === 1 && jeu.cases[c] > 0 && JOUEUR === 1;
      btn.querySelector('.nb').textContent = jeu.cases[c];
      btn.disabled = !jouable;
      btn.classList.toggle('jouable', jouable);
      btn.onclick = jouable ? () => jouerCoup(c) : null;
    });

    // Arrêter le polling si partie terminée
    if (jeu.termine) clearInterval(intervalPolling);

    // Si J2 vient de se connecter et que le plateau n'est pas encore affiché
    if (jeu.j2_connecte && !document.getElementById('rangee_j1')) {
      location.reload();
    }
  }
}

// ---- COPIER UN LIEN ----
function copier(id, btn) {
  const el = document.getElementById(id);
  el.select();
  document.execCommand('copy');
  btn.textContent = '✓ Copié';
  setTimeout(() => btn.textContent = 'Copier', 2000);
}
