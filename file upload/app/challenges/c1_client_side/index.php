<?php
/*
 * Challenge 01 - Client-Side Validation Only
 * Coded by silvercat
 *
 * THE FLAW:
 * The <input> tag and a JS onsubmit handler check the filename extension
 * in the browser. The server-side handler below trusts that check
 * completely and does ZERO validation of its own — it just moves
 * whatever arrives in $_FILES straight into the uploads folder.
 *
 * WHY IT'S BROKEN:
 * Client-side checks run in a browser you control. Nothing stops an
 * attacker from disabling JS, editing the DOM, or — far easier — just
 * sending the multipart/form-data request directly with curl/Burp
 * Repeater and skipping the browser (and its JS) entirely.
 */
require_once __DIR__ . '/../../lab_config.php';
$upload_dir = UPLOAD_ROOT . '/c1/';
ensure_dir($upload_dir);
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $f = $_FILES['file'];
    $dest = $upload_dir . basename($f['name']);
    // <-- no server-side check at all. Whatever the client claims, goes.
    if (move_uploaded_file($f['tmp_name'], $dest)) {
        $msg = "Uploaded to /uploads/c1/" . basename($f['name']) .
               "\nTry it: <a href=\"/uploads/c1/" . urlencode(basename($f['name'])) . "\">open file</a>";
    } else {
        $msg = "Upload failed.";
    }
}
?>
<!DOCTYPE html>
<html><head><title># c1_client_side</title><link rel="stylesheet" href="/style.css"></head>
<body><div class="wrap">
<header class="hero"><h1>$ challenge 01 &mdash; client-side validation only</h1>
<div class="sub">Extension is checked in JavaScript before submit. Server does nothing.</div></header>
<?php lab_nav('c1_client_side'); ?>

<div class="card">
  <h2># upload form</h2>
  <p>The form below refuses to submit anything that isn't .jpg/.png/.gif — but
  only in JS. Try uploading a .php file two ways: (1) through this form, (2)
  by replaying the exact same request in Burp Repeater with the filename
  changed. Compare the results.</p>

  <form method="POST" enctype="multipart/form-data" onsubmit="return checkExt(this)">
    <input type="file" name="file" id="fileInput">
    <button type="submit">upload</button>
  </form>

  <script>
  function checkExt(form) {
    var name = form.fileInput.value.toLowerCase();
    var ok = name.endsWith('.jpg') || name.endsWith('.jpeg') ||
             name.endsWith('.png') || name.endsWith('.gif');
    if (!ok) {
      alert('Only image files are allowed (client-side check).');
      return false;
    }
    return true;
  }
  </script>

  <?php if ($msg): ?><div class="result"><?= htmlspecialchars($msg, ENT_QUOTES) ?></div><?php endif; ?>
  <?php render_source_toggle(__FILE__); ?>
</div>

<div class="card">
  <h3># burp workflow</h3>
  <p>Intercept the request from this form once (any file works), send to
  Repeater, then change the filename in the multipart body to
  <code>shell.php</code> and resend. No JS runs server-side, so the check
  simply never happens again.</p>
</div>

<footer>coded by silvercat</footer>
</div></body></html>
