<?php
// Envoi des formulaires du site : destinataires fixes, jamais choisis par le visiteur.
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');
function fin($ok, $m, $code = 200, $motif = '') { http_response_code($code); echo json_encode(array('ok' => $ok, 'message' => $m, 'motif' => $motif), JSON_UNESCAPED_UNICODE); exit; }
function ligne($k, $max = 150) { $v = isset($_POST[$k]) && is_string($_POST[$k]) ? $_POST[$k] : ''; return mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $v)), 0, $max); }
function texte($k, $max = 4000) { $v = isset($_POST[$k]) && is_string($_POST[$k]) ? $_POST[$k] : ''; return mb_substr(trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', ' ', $v)), 0, $max); }

// --- Protection contre les robots et les fichiers piégés ---
// Dossier hors du site publié : ni la clé ni les compteurs ne sont accessibles depuis le web ou GitHub.
function dossier() {
  foreach (array(dirname(__DIR__) . '/.formulaires', sys_get_temp_dir() . '/reflex-formulaires') as $d) {
    if ((is_dir($d) || @mkdir($d, 0700, true)) && is_writable($d)) return $d;
  }
  return null;
}
function cle() {
  $d = dossier(); if (!$d) return null;
  $f = $d . '/cle.php';
  if (!is_file($f)) { $h = @fopen($f, 'x'); if ($h) { fwrite($h, '<?php exit; ?>' . bin2hex(random_bytes(32))); fclose($h); @chmod($f, 0600); } }
  $k = @file_get_contents($f);
  return $k && strlen($k) > 60 ? $k : null;
}
function signe($t) { return hash_hmac('sha256', 'formulaire|' . $t, (string) cle()); }
// Nombre d'envois récents pour une même connexion (adresse IP jamais gardée en clair, effacée après une heure).
function trop($max) {
  $d = dossier(); if (!$d) return false;
  $h = @fopen($d . '/envois.json', 'c+'); if (!$h) return false;
  flock($h, LOCK_EX);
  $l = json_decode(stream_get_contents($h), true); if (!is_array($l)) $l = array();
  $now = time(); $l = array_values(array_filter($l, function ($x) use ($now) { return $x[0] > $now - 3600; }));
  $ip = substr(hash_hmac('sha256', isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '', (string) cle()), 0, 24);
  $n = 0; foreach ($l as $x) if ($x[1] === $ip) $n++;
  $refus = $n >= $max || count($l) >= 60;
  if (!$refus) $l[] = array($now, $ip);
  ftruncate($h, 0); rewind($h); fwrite($h, json_encode($l)); flock($h, LOCK_UN); fclose($h);
  return $refus;
}
function tel_ok($t) {
  if (!preg_match('/^[0-9+().\s\/-]+$/', $t)) return false;
  $n = preg_replace('/\D/', '', $t);
  if (strlen($n) < 8 || strlen($n) > 15) return false;
  if (count(array_unique(str_split($n))) < 3 || preg_match('/(\d)\1{5}/', $n)) return false;
  if (strpos('01234567890123456789', $n) !== false) return false;
  if ($n[0] === '0' && substr($n, 0, 2) !== '00' && (strlen($n) < 10 || strlen($n) > 12)) return false;
  return true;
}
// Les liens sont rendus non cliquables dans le mail reçu.
function sans_lien($v) {
  $v = preg_replace('~(?:https?|ftp)://|www\.~i', '[lien désactivé] ', $v);
  return preg_replace('~(?<![@\w.-])((?:[a-z0-9-]+\.)+)([a-z]{2,12})(?=[/?:\s]|$)~i', '$1 $2', $v);
}
if (isset($_GET['jeton'])) { header('Cache-Control: no-store'); if (!cle()) fin(false, '', 500); $t = time(); fin(true, $t . '.' . signe($t)); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fin(false, 'Formulaire uniquement.', 405);
if (!$_POST) fin(false, 'Le message est trop lourd.', 413);
if (ligne('site_web') !== '') fin(true, 'Merci, votre message est parti.');
$o = isset($_SERVER['HTTP_ORIGIN']) ? parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST) : '';
if ($o && preg_replace('/^www\./', '', $o) !== preg_replace('/^www\.|:\d+$/', '', $_SERVER['HTTP_HOST'])) fin(false, 'Envoi refusé.', 403);
$j = explode('.', ligne('jeton', 100)); $age = time() - (int) $j[0];
if (cle() && (count($j) !== 2 || !hash_equals(signe($j[0]), $j[1]) || $age < 3 || $age > 43200)) fin(false, 'La page est restée ouverte trop longtemps ou l’envoi a été trop rapide. Rechargez la page et recommencez.', 400, 'jeton');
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
  $types = array('pdf' => array('%PDF', 'application/pdf'), 'docx' => array("PK\x03\x04", 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'));
  $data = file_get_contents($f['tmp_name']);
  if (!isset($types[$ext]) || strpos(substr($data, 0, 1024), $types[$ext][0]) === false) fin(false, 'Le CV doit être en PDF ou en Word récent (.docx).', 400);
  $piege = false;
  if ($ext === 'pdf') $piege = (bool) preg_match('~/(?:JavaScript|JS|Launch|EmbeddedFiles?|RichMedia)\b~', $data);
  else {
    $piege = (bool) preg_match('~vbaProject|vbaData|activeX|oleObject~i', $data);
    if (strpos($data, 'word/document.xml') === false) $piege = true;
    if (!$piege && class_exists('ZipArchive')) {
      $z = new ZipArchive();
      if ($z->open($f['tmp_name']) !== true) $piege = true;
      else {
        $x = (string) $z->getFromName('[Content_Types].xml', 200000) . (string) $z->getFromName('word/_rels/settings.xml.rels', 200000) . (string) $z->getFromName('word/_rels/document.xml.rels', 2000000);
        $z->close();
        if (preg_match('~macroEnabled|attachedTemplate[^>]*https?:|(?:oleObject|frame|subDocument)"[^>]*TargetMode="External"~i', $x)) $piege = true;
      }
    }
  }
  if ($piege) fin(false, 'Ce fichier contient des éléments que nous n’acceptons pas. Enregistrez votre CV en PDF simple et recommencez.', 400, 'fichier');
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
if ($champs['Téléphone'] !== '' && !tel_ok($champs['Téléphone'])) fin(false, 'Le numéro de téléphone ne semble pas correct.', 400, 'tel');
$court = ''; $long = '';
foreach ($champs as $k => $v) { if ($k === 'Projet' || $k === 'Présentation') $long .= $v; elseif ($k !== 'E-mail') $court .= ' ' . $v; }
if (preg_match('~https?://|www\.|<[a-z/]|\[url~i', $court) || preg_match('~<a\s|\[url~i', $long)) fin(false, 'Retirez les liens des champs et recommencez.', 400, 'lien');
if (trop(5)) fin(false, 'Trop d’envois depuis votre connexion. Réessayez dans une heure ou écrivez-nous à ' . $a . '.', 429, 'trop');
// Doutes : le message arrive quand même, mais marqué « À VÉRIFIER » pour ne jamais perdre un vrai client.
$doute = array();
if (preg_match('~https?://|www\.~i', $long)) $doute[] = 'le message contient un lien';
$dom = substr(strrchr($champs['E-mail'], '@'), 1);
if (function_exists('checkdnsrr') && @checkdnsrr('gmail.com.', 'MX') && !@checkdnsrr($dom . '.', 'MX') && !@checkdnsrr($dom . '.', 'A')) $doute[] = 'l’adresse e-mail n’existe peut-être pas';
if (preg_match('~\b(?:seo|backlinks?|crypto|bitcoin|casino|viagra|forex|guest post|web ?design services?|first page of google|loan offer|investment opportunity)\b~iu', $long . $court)) $doute[] = 'il ressemble à de la publicité';
if (preg_match('~\p{Cyrillic}{4}~u', $long . $court)) $doute[] = 'il est écrit en cyrillique';
if ($doute) $sujet = '[À VÉRIFIER] ' . $sujet;
$corps = ($doute ? "ATTENTION, message douteux : " . implode(', ', $doute) . ".\nNe cliquez sur rien et ne rappelez pas avant d'avoir vérifié.\n\n" : '');
foreach ($champs as $k => $v) if ($v !== '') $corps .= $k . ' : ' . (strpos($v, "\n") !== false ? "\n" : '') . ($k === 'E-mail' ? $v : sans_lien($v)) . "\n";
$corps .= "\nEnvoyé depuis le site reflex-energie.com" . ($cv ? "\nLe CV vient d'une personne inconnue. Si Word ou Acrobat demande d'activer du contenu, refusez." : '') . "\n";
$h = "From: Site Reflex Energie <contact@reflex-energie.fr>\r\nReply-To: " . $champs['E-mail'] . "\r\nMIME-Version: 1.0\r\n";
$txt = "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n";
if ($cv) {
  $s = 're' . bin2hex(random_bytes(12));
  $h .= "Content-Type: multipart/mixed; boundary=\"$s\"";
  $m = "--$s\r\n$txt\r\n" . chunk_split(base64_encode($corps)) . "--$s\r\nContent-Type: {$cv[1]}; name=\"{$cv[0]}\"\r\nContent-Transfer-Encoding: base64\r\nContent-Disposition: attachment; filename=\"{$cv[0]}\"\r\n\r\n" . chunk_split(base64_encode($cv[2])) . "--$s--";
} else { $h .= rtrim($txt); $m = chunk_split(base64_encode($corps)); }
if (!mail($a, '=?UTF-8?B?' . base64_encode(mb_substr($sujet, 0, 120)) . '?=', $m, $h)) fin(false, 'L’envoi n’est pas parti. Écrivez-nous à ' . $a . '.', 500);
fin(true, $merci);
