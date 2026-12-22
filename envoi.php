<?php
// Envoi des formulaires du site : destinataires fixes, jamais choisis par le visiteur.
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');
function fin($ok, $m, $code = 200) { http_response_code($code); echo json_encode(array('ok' => $ok, 'message' => $m), JSON_UNESCAPED_UNICODE); exit; }
function ligne($k, $max = 150) { $v = isset($_POST[$k]) && is_string($_POST[$k]) ? $_POST[$k] : ''; return mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v)), 0, $max); }
function texte($k, $max = 4000) { $v = isset($_POST[$k]) && is_string($_POST[$k]) ? $_POST[$k] : ''; return mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', ' ', $v)), 0, $max); }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') fin(false, 'Formulaire uniquement.', 405);
if (!$_POST) fin(false, 'Le message est trop lourd.', 413);
if (ligne('site_web') !== '') fin(true, 'Merci, votre message est parti.');
$cv = null;
if (ligne('formulaire') === 'cv') {
  $a = 'secretariat@reflex-energie.fr';
  $champs = array('Nom' => ligne('nom'), 'Prénom' => ligne('prenom'), 'E-mail' => ligne('email'), 'Téléphone' => ligne('tel', 40), 'Présentation' => texte('presentation'));
  $oblig = array('Nom', 'Prénom', 'E-mail', 'Présentation');
  $sujet = 'Candidature : ' . $champs['Prénom'] . ' ' . $champs['Nom'];
  $f = isset($_FILES['cv']) ? $_FILES['cv'] : null;
  if (!$f || is_array($f['error']) || $f['error'] !== UPLOAD_ERR_OK) fin(false, 'Le CV n’est pas arrivé. Choisissez un fichier de 5 Mo maximum.', 400);
  if ($f['size'] > 5000000) fin(false, 'Le CV dépasse 5 Mo.', 400);
  $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
  $types = array('pdf' => array('%PDF', 'application/pdf'), 'docx' => array("PK\x03\x04", 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'), 'doc' => array("\xD0\xCF\x11\xE0", 'application/msword'));
  $data = file_get_contents($f['tmp_name']);
  if (!isset($types[$ext]) || strpos(substr($data, 0, 1024), $types[$ext][0]) === false) fin(false, 'Le CV doit être en PDF ou en Word.', 400);
  $net = preg_replace('/[^A-Za-z0-9]+/', '-', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $champs['Prénom'] . ' ' . $champs['Nom']));
  $cv = array('CV-' . trim($net, '-') . '.' . $ext, $types[$ext][1], $data);
  $merci = 'Merci, votre candidature est partie.';
} else {
  $a = 'contact@reflex-energie.fr';
  $champs = array('Nom ou société' => ligne('nom'), 'E-mail' => ligne('email'), 'Téléphone' => ligne('tel', 40), 'Lieu' => ligne('lieu'), 'Travaux' => ligne('travaux'), 'Ville' => ligne('ville'), 'Démarrage souhaité' => ligne('demarrage'), 'Projet' => texte('projet'));
  $oblig = array('Nom ou société', 'E-mail', 'Téléphone', 'Ville');
  $sujet = 'Demande de devis : ' . $champs['Nom ou société'] . ', ' . $champs['Ville'];
  $merci = 'Merci, votre demande est partie. Nous revenons vers vous.';
}
foreach ($oblig as $k) if ($champs[$k] === '') fin(false, 'Il manque : ' . $k . '.', 400);
if (!filter_var($champs['E-mail'], FILTER_VALIDATE_EMAIL)) fin(false, 'L’adresse e-mail ne semble pas correcte.', 400);
$corps = '';
foreach ($champs as $k => $v) if ($v !== '') $corps .= $k . ' : ' . (strpos($v, "\n") !== false ? "\n" : '') . $v . "\n";
$corps .= "\nEnvoyé depuis le site reflex-energie.com\n";
$h = "From: Site Reflex Energie <contact@reflex-energie.fr>\r\nReply-To: " . $champs['E-mail'] . "\r\nMIME-Version: 1.0\r\n";
$txt = "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n";
if ($cv) {
  $s = 're' . bin2hex(random_bytes(12));
  $h .= "Content-Type: multipart/mixed; boundary=\"$s\"";
  $m = "--$s\r\n$txt\r\n" . chunk_split(base64_encode($corps)) . "--$s\r\nContent-Type: {$cv[1]}; name=\"{$cv[0]}\"\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"{$cv[0]}\"\r\n\r\n" . chunk_split(base64_encode($cv[2])) . "--$s--";
} else { $h .= rtrim($txt); $m = chunk_split(base64_encode($corps)); }
if (!mail($a, '=?UTF-8?B?' . base64_encode(mb_substr($sujet, 0, 120)) . '?=', $m, $h)) fin(false, 'L’envoi n’est pas parti. Écrivez-nous à ' . $a . '.', 500);
fin(true, $merci);
