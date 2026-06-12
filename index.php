<?php
// ============================================================
//  index_online.php — Point d'entrée Songho en ligne
//  Gère : session, actions AJAX, affichage HTML
// ============================================================
require_once 'game_online.php';

nettoyer_vieilles_parties();

$base_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
          . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['PHP_SELF'];

$action = $_GET['action'] ?? '';
$partie = $_GET['partie'] ?? '';
$joueur = isset($_GET['joueur']) ? (int)$_GET['joueur'] : 0;
$erreur = '';
$jeu    = null;

// ---- AJAX : polling de l'état ----
if ($action === 'etat' && $partie) {
    header('Content-Type: application/json');
    $j = charger_partie($partie);
    echo json_encode($j ?: ['erreur' => 'Partie introuvable']);
    exit;
}

// ---- AJAX : jouer un coup ----
if ($action === 'jouer' && $partie && $joueur && isset($_POST['case'])) {
    header('Content-Type: application/json');
    $j = charger_partie($partie);
    if (!$j) { echo json_encode(['erreur' => 'Partie introuvable']); exit; }
    $j = jouer($j, (int)$_POST['case'], $joueur);
    sauvegarder_partie($j);
    echo json_encode($j);
    exit;
}

// ---- Créer une nouvelle partie ----
if ($action === 'nouvelle') {
    $id  = generer_id();
    $jeu = init_jeu($id);
    sauvegarder_partie($jeu);
    header('Location: ' . $base_url . '?partie=' . $id . '&joueur=1');
    exit;
}

// ---- Joueur 2 rejoint ----
if ($partie && $joueur === 2) {
    $jeu = charger_partie($partie);
    if ($jeu && !$jeu['j2_connecte']) {
        $jeu['j2_connecte'] = true;
        $jeu['message']     = 'Au tour du Joueur 1.';
        sauvegarder_partie($jeu);
    }
}

// ---- Charger l'état courant ----
if ($partie && $joueur) {
    $jeu = charger_partie($partie);
    if (!$jeu) $erreur = "Partie introuvable. Elle a peut-être expiré (24h).";
}

$lien_j1 = $partie ? $base_url . '?partie=' . $partie . '&joueur=1' : '';
$lien_j2 = $partie ? $base_url . '?partie=' . $partie . '&joueur=2' : '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Songho — En ligne</title>
  <link rel="stylesheet" href="style_online.css">
</head>
<body>

<h1>🌰 SONGHO <span style="font-size:0.5em; color:#888;">— en ligne</span></h1>

<?php if ($erreur): ?>

  <div class="msg erreur"><?= htmlspecialchars($erreur) ?></div>
  <div class="accueil">
    <a href="?action=nouvelle" class="btn btn-principal">+ Créer une nouvelle partie</a>
  </div>

<?php elseif (!$partie || !$joueur): ?>

  <!-- PAGE D'ACCUEIL -->
  <div class="accueil">
    <p>Jouez au Songho à distance.<br>Créez une partie, partagez le lien à votre adversaire.</p>
    <a href="?action=nouvelle" class="btn btn-principal">+ Créer une nouvelle partie</a>
  </div>

<?php elseif ($jeu): ?>

  <!-- LIEN DE L'UTILISATEUR COURANT -->
  <div class="lien-box">
    <label>🔗 Votre lien (Joueur <?= $joueur ?>) :</label>
    <input type="text" id="lien_moi"
           value="<?= htmlspecialchars($joueur === 1 ? $lien_j1 : $lien_j2) ?>" readonly>
  </div>

  <!-- LIEN À PARTAGER (Joueur 1 seulement) -->
  <?php if ($joueur === 1): ?>
  <div class="lien-box">
    <label>📤 Lien à envoyer au Joueur 2 :</label>
    <div class="lien-row">
      <input type="text" id="lien_j2" value="<?= htmlspecialchars($lien_j2) ?>" readonly>
      <button class="copier" onclick="copier('lien_j2', this)">Copier</button>
    </div>
  </div>
  <?php endif; ?>

  <!-- EN ATTENTE DU JOUEUR 2 -->
  <?php if (!$jeu['j2_connecte']): ?>
    <div class="msg"><span class="attente">⏳</span> En attente du Joueur 2...</div>

  <?php else: ?>

    <!-- SCORES -->
    <div class="scores">
      <span class="<?= (!$jeu['termine'] && $jeu['joueur'] === 1) ? 'actif' : '' ?>">
        Joueur 1<?= $joueur === 1 ? '<span class="moi-badge">moi</span>' : '' ?>
        : <?= $jeu['scores'][1] ?> pts
      </span>
      <span class="<?= (!$jeu['termine'] && $jeu['joueur'] === 2) ? 'actif' : '' ?>">
        Joueur 2<?= $joueur === 2 ? '<span class="moi-badge">moi</span>' : '' ?>
        : <?= $jeu['scores'][2] ?> pts
      </span>
    </div>

    <div class="msg" id="message"><?= htmlspecialchars($jeu['message']) ?></div>

    <!-- PLATEAU -->
    <div class="plateau" id="plateau">
      <div class="j2label">↑ Joueur 2 (cases 7–13) ↑</div>
      <div class="rangee" id="rangee_j2">
        <?php foreach ([13,12,11,10,9,8,7] as $c):
          $jouable = !$jeu['termine'] && $jeu['joueur'] === 2 && $jeu['cases'][$c] > 0 && $joueur === 2;
        ?>
          <button class="case-btn<?= $jouable ? ' jouable' : '' ?>"
                  <?= $jouable ? "onclick=\"jouerCoup($c)\"" : 'disabled' ?>>
            <span class="nb"><?= $jeu['cases'][$c] ?></span>
            <span class="idx">[<?= $c ?>]</span>
          </button>
        <?php endforeach; ?>
      </div>

      <hr>

      <div class="rangee" id="rangee_j1">
        <?php foreach ([0,1,2,3,4,5,6] as $c):
          $jouable = !$jeu['termine'] && $jeu['joueur'] === 1 && $jeu['cases'][$c] > 0 && $joueur === 1;
        ?>
          <button class="case-btn<?= $jouable ? ' jouable' : '' ?>"
                  <?= $jouable ? "onclick=\"jouerCoup($c)\"" : 'disabled' ?>>
            <span class="nb"><?= $jeu['cases'][$c] ?></span>
            <span class="idx">[<?= $c ?>]</span>
          </button>
        <?php endforeach; ?>
      </div>
      <div class="j1label">↓ Joueur 1 (cases 0–6) ↓</div>
    </div>

    <!-- BOUTON NOUVELLE PARTIE (fin de partie, J1 seulement) -->
    <?php if ($joueur === 1 && $jeu['termine']): ?>
      <div style="text-align:center; margin-top:16px;">
        <a href="?action=nouvelle" class="btn btn-principal">+ Nouvelle partie</a>
      </div>
    <?php endif; ?>

  <?php endif; ?>

<?php endif; ?>

<p class="footer">
  Partie ID: <?= htmlspecialchars($partie ?: '—') ?> &nbsp;|&nbsp;
  Joueur: <?= $joueur ?: '—' ?> &nbsp;|&nbsp;
  Rafraîchissement auto: 3s
</p>

<script src="app.js"></script>
<script>
  initSongho(
    <?= json_encode($partie) ?>,
    <?= json_encode($joueur) ?>,
    <?= json_encode($base_url) ?>,
    <?= json_encode($jeu['updated_at'] ?? 0) ?>
  );
</script>
</body>
</html>
