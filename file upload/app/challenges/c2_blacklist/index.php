<?php
/*
 * Challenge 02 - Blacklist Filter
 * Coded by silvercat
 *
 * THE FLAW (two bugs on purpose):
 *  1. The blacklist comparison is case-sensitive ("php" !== "PHP"), so
 *     shell.PHP sails straight through.
 *  2. The blacklist itself is incomplete — it forgets .phtml, .pht and
 *     .phar, all of which most default Apache/PHP configs still execute
 *     as PHP.
 *
 * WHY IT'S BROKEN:
 * Blacklisting is fundamentally a losing game: you have to enumerate
 * every dangerous extension the server might execute, forever, across
 * every module that might ever get loaded. Whitelisting the handful of
 * extensions you actually want is the only safe pattern (see
 * challenge 05 for why even whitelisting can still go wrong).
 */
require_once __DIR__ . '/../../lab_config.php';
$upload_dir = UPLOAD_ROOT . '/c2/';
ensure_dir($upload_dir);
$msg = '';

$blacklist = ['php', 'php3', 'php4', 'php5', 'cgi', 'pl', 'asp', 'aspx', 'jsp', 'sh', 'exe'];
// ^ note: missing phtml / pht / phar on purpose, and compared without strtolower()

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $f = $_FILES['file'];
    $name = basename($f['name']);
    $ext = pathinfo($name, PATHINFO_EXTENSION); // NOT lowercased

    if (in_array($ext, $blacklist, true)) {
        $msg = "Rejected: '.$ext' is on the blacklist.";
    } else {
        $dest = $upload_dir . $name;
        if (move_uploaded_file($f['tmp_name'], $dest)) {
            $msg = "Uploaded to /uploads/c2/$name\nTry it: <a href=\"/uploads/c2/" . urlencode($name) . "\">open file</a>";
        } else {
            $msg = "Upload failed.";
        }
    }
}
?>
<!DOCTYPE html>
<html><head><title># c2_blacklist</title><link rel="stylesheet" href="/style.css"></head>
<body><div class="wrap">
<header class="hero"><h1>$ challenge 02 &mdash; blacklist filter</h1>
<div class="sub">Server-side check exists this time, but it's the wrong pattern.</div></header>
<?php lab_nav('c2_blacklist'); ?>

<div class="card">
  <h2># upload form</h2>
  <form method="POST" enctype="multipart/form-data">
    <input type="file" name="file">
    <button type="submit">upload</button>
  </form>
  <?php if ($msg): ?><div class="result <?= strpos($msg,'Rejected')!==false?'error':'' ?>"><?= htmlspecialchars($msg, ENT_QUOTES) ?></div><?php endif; ?>
  <?php render_source_toggle(__FILE__); ?>
</div>

<div class="card">
  <h3># fuzzing angle</h3>
  <p>Run Burp Intruder over the filename extension with a payload set like:
  <code>php, PHP, pHp, php3, php4, php5, phtml, pht, phar, PhP</code> and
  diff response lengths — the ones that come back the same size as a
  successful upload got through.</p>
</div>

<footer>coded by silvercat</footer>
</div></body></html>
