<?php
/*
 * Challenge 03 - Content-Type Header Filter
 * Coded by silvercat
 *
 * THE FLAW:
 * The check trusts $_FILES['file']['type'], which PHP populates directly
 * from the Content-Type field the CLIENT sent in the multipart body. It's
 * just a string the browser (or attacker) chose to send — PHP never
 * inspects the actual bytes to verify it.
 *
 * WHY IT'S BROKEN:
 * Every part of a multipart/form-data request is attacker-controlled.
 * "Validating" a value that the client fully owns validates nothing.
 */
require_once __DIR__ . '/../../lab_config.php';
$upload_dir = UPLOAD_ROOT . '/c3/';
ensure_dir($upload_dir);
$msg = '';

$allowed_types = ['image/jpeg', 'image/png', 'image/gif'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $f = $_FILES['file'];
    $name = basename($f['name']);

    if (!in_array($f['type'], $allowed_types, true)) {
        $msg = "Rejected: Content-Type '{$f['type']}' not allowed.";
    } else {
        $dest = $upload_dir . $name;
        if (move_uploaded_file($f['tmp_name'], $dest)) {
            $msg = "Uploaded to /uploads/c3/$name\nTry it: <a href=\"/uploads/c3/" . urlencode($name) . "\">open file</a>";
        } else {
            $msg = "Upload failed.";
        }
    }
}
?>
<!DOCTYPE html>
<html><head><title># c3_content_type</title><link rel="stylesheet" href="/style.css"></head>
<body><div class="wrap">
<header class="hero"><h1>$ challenge 03 &mdash; content-type header filter</h1>
<div class="sub">Checks a header the client sent about itself.</div></header>
<?php lab_nav('c3_content_type'); ?>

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
  <h3># burp workflow</h3>
  <p>Upload a .php file, watch it get rejected. Send the same request to
  Repeater, and in the multipart body find the part header:</p>
  <pre>Content-Disposition: form-data; name="file"; filename="shell.php"
Content-Type: application/octet-stream</pre>
  <p>Change that line to <code>Content-Type: image/jpeg</code> and resend.
  Nothing else about the request needs to change — the actual file bytes
  are still whatever PHP payload you uploaded.</p>
</div>

<footer>coded by silvercat</footer>
</div></body></html>
