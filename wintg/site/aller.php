<?php
// Liens courts des messages WhatsApp (Meta refuse les liens WhatsApp directs dans les boutons) :
//   /chaine   → la chaîne WhatsApp de Wintg
//   /partager → WhatsApp s'ouvre avec un message prêt à envoyer à ses amis
$chaine = 'https://whatsapp.com/channel/0029Vb8EophD38CJXvb6Un45';
$liens = [
    'chaine' => $chaine,
    'partager' => 'https://wa.me/?text='.rawurlencode("Rejoins la chaîne WhatsApp de Wintg (Tchin, Letou…) : de très grandes choses arrivent très bientôt 🚀\n".$chaine),
];
header('Cache-Control: no-store');
header('Location: '.($liens[$_GET['vers'] ?? ''] ?? 'https://wintg.group/'), true, 302);
