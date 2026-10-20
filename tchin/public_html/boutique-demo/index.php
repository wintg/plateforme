<?php
/*
 * Boutique de démonstration (19 oct. 2026) : un « site de marchand » qui intègre Tchin comme un vrai client.
 * Serveur : le kit PHP crée paiements, abonnements et versements (mode TEST) ; page : js/tchin-pay.js ouvre
 * la feuille (TchinPay.open pour payer, TchinPay.receive pour recevoir). Les webhooks reçus (webhook.php,
 * signature vérifiée) s'affichent dans le journal. Les clés de l'application test « Boutique démo »
 * (compte fredi) sont hors du dossier web.
 */
require __DIR__.'/Tchin.php';
$cles = require '/home/admin/tchin-demo/cles.php';
$tchin = new Tchin\Client($cles['pk'], $cles['sk']);

// Accès privé (19 oct. 2026) : la démo est branchée sur un VRAI compte (samiu) en mode réel ; sans le lien
// d'accès, personne ne peut s'en servir (et surtout pas retirer de l'argent avec « Retirer vos gains »).
if (! empty($cles['acces'])) {
    if (($_GET['acces'] ?? '') === $cles['acces']) {
        setcookie('demo_acces', hash('sha256', $cles['acces']), ['expires' => time() + 30 * 86400, 'path' => '/boutique-demo/', 'secure' => true, 'httponly' => true, 'samesite' => 'Lax']);
        header('Location: /boutique-demo/');
        exit;
    }
    if (! hash_equals(hash('sha256', $cles['acces']), (string) ($_COOKIE['demo_acces'] ?? ''))) {
        http_response_code(403);
        exit('<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Accès réservé</title><meta property="og:type" content="website"><meta property="og:site_name" content="Tchin"><meta property="og:title" content="Boutique démo · intégration Tchin"><meta property="og:description" content="La boutique de démonstration de l’intégration Tchin : paiement, abonnement et versement."><meta property="og:image" content="https://tchin.tech/apercu/tchin_apercu_1200x630.jpg"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta name="twitter:card" content="summary_large_image"><meta name="twitter:image" content="https://tchin.tech/apercu/tchin_apercu_1200x600.jpg"><body style="font-family:system-ui;padding:8%;color:#111827">Accès réservé. Ouvrez le lien d’accès qui vous a été donné.</body>');
    }
}
$webhook = 'https://tchin.tech/boutique-demo/webhook.php';
$journal = '/home/admin/tchin-demo/evenements.json';
// 19 oct. 2026 (demandé) : la démo passe en mode RÉEL (de vrais paiements, de vrais versements).
$mode = 'live';

$produits = [
    'tshirt' => ['T-shirt Tchin', 'Coton, orange, toutes tailles', 5000, '👕'],
    'casquette' => ['Casquette Tchin', 'Brodée, réglable', 3500, '🧢'],
    'gourde' => ['Gourde Tchin', 'Inox, 75 cl', 7500, '🥤'],
];
$offres = [
    'club' => ['Club Tchin', 'Livraison offerte et -10 % sur tout', 2000, 'monthly', '⭐'],
];
// Le solde du client chez le marchand (démo) : il choisit combien retirer, Tchin lui demande où.
$gains = 25000;

// Les appels du navigateur : le serveur crée l'opération et rend le jeton de la feuille.
$repondre = function (callable $f) {
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    try {
        echo json_encode(['ok' => true] + $f());
    } catch (Throwable $e) {
        http_response_code(502);
        echo json_encode(['ok' => false, 'message' => $e->getMessage()]);
    }
    exit;
};
// Le montant que le client tape lui-même sur le site du marchand (19 oct. 2026) : une recharge, un don…
if (($_GET['payer'] ?? '') === 'libre') {
    $montant = (int) ($_GET['montant'] ?? 0);
    if ($montant < 100 || $montant > 1000000) {
        $repondre(fn () => throw new RuntimeException('Montant entre 100 et 1 000 000 F.'));
    }
    $repondre(fn () => ['token' => $tchin->creerPaiement($montant, 'Recharge de compte', $webhook, ['env' => $mode])['token']]);
}
if (isset($_GET['payer'], $produits[$_GET['payer']])) {
    $p = $produits[$_GET['payer']];
    $repondre(fn () => ['token' => $tchin->creerPaiement($p[2], $p[0], $webhook, ['env' => $mode])['token']]);
}
if (isset($_GET['abonner'], $offres[$_GET['abonner']])) {
    $o = $offres[$_GET['abonner']];
    $repondre(fn () => ['token' => $tchin->creerAbonnement($o[2], $o[0], $o[3], $webhook, ['env' => $mode, 'description' => $o[1]])['token']]);
}
if (isset($_GET['recevoir'])) {
    $montant = (int) $_GET['recevoir'];
    if ($montant < 500 || $montant > $gains) {
        $repondre(fn () => throw new RuntimeException('Montant entre 500 et '.number_format($gains, 0, ',', ' ').' F.'));
    }
    $repondre(fn () => ['token' => $tchin->creerVersement($montant, ['env' => $mode, 'message' => 'Retrait de vos gains'], $webhook)['token']]);
}
// Le client résilie son abonnement sur le site du marchand : le serveur appelle l'API (19 oct. 2026).
if (isset($_GET['resilier'])) {
    $repondre(fn () => ['abonnement' => $tchin->resilierAbonnement((string) $_GET['resilier'])['subscription'] ?? null]);
}
if (isset($_GET['abonnements'])) {
    $repondre(function () use ($tchin) {
        $liste = [];
        foreach (['active', 'past_due', 'pending'] as $s) {
            foreach ($tchin->abonnements($s)['data'] ?? [] as $a) {
                $liste[] = ['ref' => $a['reference'], 'plan' => $a['plan_name'], 'statut' => $a['status'], 'montant' => $a['amount'],
                    'moyen' => $a['payment_method'] ?? null, 'prochaine' => $a['next_charge_at'] ?? null];
            }
        }

        return ['abonnements' => $liste];
    });
}
if (isset($_GET['evenements'])) {
    $repondre(fn () => ['evenements' => is_file($journal) ? (json_decode((string) file_get_contents($journal), true) ?: []) : []]);
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Boutique démo · intégration Tchin</title>
  <meta property="og:type" content="website"><meta property="og:site_name" content="Tchin"><meta property="og:title" content="Boutique démo · intégration Tchin"><meta property="og:description" content="La boutique de démonstration de l’intégration Tchin : paiement, abonnement et versement."><meta property="og:image" content="https://tchin.tech/apercu/tchin_apercu_1200x630.jpg"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta name="twitter:card" content="summary_large_image"><meta name="twitter:image" content="https://tchin.tech/apercu/tchin_apercu_1200x600.jpg">
  <style>
    * { box-sizing: border-box; }
    body { margin: 0; font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; background: #F3F4F6; color: #111827; }
    header { padding: 5% 6% 2%; }
    header h1 { margin: 0; font-size: 1.5rem; }
    header p { margin: .4rem 0 0; color: #6B7280; font-size: .9rem; }
    .test { display: inline-block; margin-top: .6rem; padding: .25rem .7rem; border-radius: 999px; background: #FEF3C7; color: #92400E; font-size: .75rem; }
    h2.titre { margin: 0; padding: 4% 6% 2%; font-size: 1.05rem; }
    h2.titre small { display: block; margin-top: .25rem; color: #6B7280; font-weight: 400; font-size: .8rem; }
    .grille { display: grid; gap: 1rem; padding: 0 6%; grid-template-columns: repeat(auto-fill, minmax(15rem, 1fr)); }
    .carte { background: #fff; border-radius: 1.2rem; padding: 1.2rem; box-shadow: 0 1px 3px rgba(0,0,0,.06); }
    .emoji { font-size: 2.4rem; }
    .carte h3 { margin: .6rem 0 0; font-size: 1.05rem; }
    .carte p { margin: .3rem 0 0; color: #6B7280; font-size: .85rem; }
    .prix { margin-top: .8rem; font-size: 1.3rem; font-weight: 600; }
    .prix span { font-size: .85rem; font-weight: 400; color: #6B7280; }
    button { margin-top: 1rem; width: 100%; padding: .85rem; border: 0; border-radius: 999px; background: #2563EB; color: #fff; font-size: 1rem; cursor: pointer; white-space: nowrap; }
    button.vert { background: #059669; }
    button.violet { background: #7C3AED; }
    button:disabled { opacity: .6; }
    .resultat { margin-top: .7rem; font-size: .85rem; min-height: 1.2em; }
    .journal { margin: 0 6%; background: #111827; color: #E5E7EB; border-radius: 1.2rem; padding: 1rem; font-size: .8rem; max-height: 22rem; overflow: auto; }
    .journal .ev { padding: .55rem 0; border-bottom: 1px solid rgba(255,255,255,.08); }
    .journal .ev:last-child { border-bottom: 0; }
    .journal b { color: #fff; }
    .ok { color: #34D399; } .ko { color: #F87171; } .gris { color: #9CA3AF; }
    footer { padding: 5% 6% 6%; color: #9CA3AF; font-size: .8rem; }
  </style>
</head>
<body>
  <header>
    <h1>Boutique démo</h1>
    <p>Un site de marchand qui encaisse, abonne et verse avec Tchin, sans quitter la page.</p>
    <span class="test" style="background:#FEE2E2;color:#991B1B">Mode réel : les paiements débitent vraiment</span>
  </header>

  <h2 class="titre">Acheter<small>Paiement unique : Mobile Money, crypto ou compte Tchin.</small></h2>
  <div class="grille">
    <?php foreach ($produits as $cle => [$nom, $desc, $prix, $emoji]): ?>
      <div class="carte">
        <div class="emoji"><?= $emoji ?></div>
        <h3><?= htmlspecialchars($nom) ?></h3>
        <p><?= htmlspecialchars($desc) ?></p>
        <div class="prix"><?= number_format($prix, 0, ',', ' ') ?> F</div>
        <button data-action="payer" data-cle="<?= $cle ?>">Payer</button>
        <div class="resultat"></div>
      </div>
    <?php endforeach; ?>
  </div>

  <h2 class="titre">Recharger votre compte<small>Le client tape le montant sur le site du marchand ; les frais s’ajoutent ou non selon le réglage de l’application.</small></h2>
  <div class="grille">
    <div class="carte">
      <div class="emoji">💳</div>
      <h3>Recharge</h3>
      <p>Le montant que vous voulez déposer</p>
      <input id="montant-libre" type="number" inputmode="numeric" min="100" placeholder="Montant (F)" style="margin-top:1rem;width:100%;padding:.8rem 1rem;border:1px solid #D1D5DB;border-radius:999px;font-size:1rem">
      <button data-action="payer" data-cle="libre">Payer</button>
      <div class="resultat"></div>
    </div>
  </div>

  <h2 class="titre">S’abonner<small>Le client accepte et choisit son moyen ; avec son compte Tchin, les mois suivants sont prélevés tout seuls (Tchin › Prélèvements).</small></h2>
  <div class="grille">
    <?php foreach ($offres as $cle => [$nom, $desc, $prix, $rythme, $emoji]): ?>
      <div class="carte">
        <div class="emoji"><?= $emoji ?></div>
        <h3><?= htmlspecialchars($nom) ?></h3>
        <p><?= htmlspecialchars($desc) ?></p>
        <div class="prix"><?= number_format($prix, 0, ',', ' ') ?> F <span>/ mois</span></div>
        <button class="violet" data-action="abonner" data-cle="<?= $cle ?>">S’abonner</button>
        <div class="resultat"></div>
      </div>
    <?php endforeach; ?>
  </div>

  <h2 class="titre">Mes abonnements<small>Le client résilie ici, sur le site du marchand : plus aucune demande de paiement ne lui sera envoyée.</small></h2>
  <div class="journal" id="abonnements" style="background:#fff;color:#111827"><span class="gris">Chargement…</span></div>

  <h2 class="titre">Retirer vos gains<small>Le formulaire du marchand : le client tape le montant ; Tchin lui demande où recevoir (Mobile Money ou crypto).</small></h2>
  <div class="grille">
    <div class="carte">
      <div class="emoji">💰</div>
      <h3>Vos gains</h3>
      <p>Solde disponible chez la boutique</p>
      <div class="prix"><?= number_format($gains, 0, ',', ' ') ?> F</div>
      <input id="montant" type="number" inputmode="numeric" min="500" max="<?= $gains ?>" placeholder="Montant à retirer (F)" style="margin-top:1rem;width:100%;padding:.8rem 1rem;border:1px solid #D1D5DB;border-radius:999px;font-size:1rem">
      <button class="vert" data-action="recevoir">Recevoir</button>
      <div class="resultat"></div>
    </div>
  </div>

  <h2 class="titre">Journal du serveur<small>Les webhooks reçus par webhook.php, signature vérifiée avec le kit PHP.</small></h2>
  <div class="journal" id="journal"><span class="gris">Aucun événement pour le moment.</span></div>

  <footer>Démonstration de l’intégration Tchin (kit web + kit PHP). Documentation : doc.wintg.group</footer>

  <script src="https://tchin.tech/js/tchin-pay.js?v=5"></script>
  <script>
    const libelles = { payer: 'Payer', abonner: 'S’abonner', recevoir: 'Recevoir' };
    function dire(res, texte, couleur) { res.textContent = texte; res.style.color = couleur || '#111827' }
    document.querySelectorAll('[data-action]').forEach(function (b) {
      b.addEventListener('click', async function () {
        const res = b.parentNode.querySelector('.resultat');
        const action = b.dataset.action;
        b.disabled = true; b.textContent = 'Un instant…'; dire(res, '');
        try {
          const valeur = action === 'recevoir' ? (document.getElementById('montant').value || '0') : b.dataset.cle;
          const extra = b.dataset.cle === 'libre' ? '&montant=' + encodeURIComponent(document.getElementById('montant-libre').value || '0') : '';
          const r = await fetch('?' + action + '=' + encodeURIComponent(valeur) + extra).then(function (x) { return x.json() });
          if (!r.ok) { throw new Error(r.message || 'Impossible pour le moment') }
          const rappels = {
            token: r.token,
            onSuccess: function () { dire(res, action === 'recevoir' ? '✅ Argent envoyé.' : (action === 'abonner' ? '✅ Abonnement actif.' : '✅ Paiement réussi.'), '#15803D'); setTimeout(lire, 1500) },
            onPending: function () { dire(res, action === 'recevoir' ? '⏳ Envoi en cours…' : '⏳ Validez sur votre téléphone…') },
            onFailed: function () { dire(res, '❌ Échec.', '#B91C1C') },
            onClose: function (x) { if (x.reason !== 'success' && !res.textContent) { dire(res, 'Feuille fermée.', '#6B7280') } }
          };
          action === 'recevoir' ? TchinPay.receive(rappels) : TchinPay.open(rappels);
        } catch (e) {
          dire(res, e.message, '#B91C1C');
        } finally {
          b.disabled = false; b.textContent = libelles[action];
        }
      });
    });

    // Le journal : ce que le serveur a reçu de Tchin.
    const echapper = function (s) { return String(s == null ? '' : s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c] }) };
    async function lire() {
      try {
        const r = await fetch('?evenements=1', { cache: 'no-store' }).then(function (x) { return x.json() });
        const ev = r.evenements || [];
        if (!ev.length) { return }
        document.getElementById('journal').innerHTML = ev.map(function (e) {
          return '<div class="ev"><span class="gris">' + echapper(e.recu) + '</span> · <b>' + echapper(e.quoi) + '</b> · ' + echapper(e.statut)
            + ' · ' + echapper(e.montant) + ' · <span class="' + (e.signature ? 'ok">signature valide' : 'ko">signature invalide') + '</span>'
            + '<br><span class="gris">' + echapper(e.reference) + (e.moyen ? ' · ' + echapper(e.moyen) : '') + '</span></div>';
        }).join('');
      } catch (_) {}
    }
    lire();
    setInterval(lire, 5000);

    // Mes abonnements : la liste vient de l'API (GET /api/v1/subscriptions), Résilier appelle POST …/cancel.
    async function abonnements() {
      const boite = document.getElementById('abonnements');
      try {
        const r = await fetch('?abonnements=1', { cache: 'no-store' }).then(function (x) { return x.json() });
        const l = r.abonnements || [];
        if (!l.length) { boite.innerHTML = '<span class="gris">Aucun abonnement en cours.</span>'; return }
        boite.innerHTML = l.map(function (a) {
          const moyen = ({ tchin: 'Compte Tchin', crypto: 'Crypto', momo: 'Mobile Money', lien: 'Mobile Money' })[a.moyen] || 'pas encore payé';
          return '<div class="ev" style="display:flex;align-items:center;gap:.6rem"><div style="flex:1;min-width:0"><b style="color:#111827">' + echapper(a.plan) + '</b> · ' + echapper(a.montant) + ' F · ' + echapper(moyen)
            + '<br><span class="gris">' + echapper(a.statut) + (a.prochaine ? ' · prochaine échéance ' + echapper(String(a.prochaine).slice(0, 10)) : '') + '</span></div>'
            + '<button data-resilier="' + echapper(a.ref) + '" style="margin:0;width:auto;padding:.5rem .9rem;background:#B91C1C;font-size:.85rem">Résilier</button></div>';
        }).join('');
        boite.querySelectorAll('[data-resilier]').forEach(function (b) {
          b.addEventListener('click', async function () {
            b.disabled = true; b.textContent = '…';
            await fetch('?resilier=' + encodeURIComponent(b.dataset.resilier)).then(function (x) { return x.json() }).catch(function () {});
            abonnements();
          });
        });
      } catch (_) { boite.innerHTML = '<span class="gris">Liste indisponible.</span>' }
    }
    abonnements();
  </script>
</body>
</html>
