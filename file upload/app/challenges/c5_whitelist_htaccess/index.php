<?php
/*
 * Challenge 05 - Whitelist Filter + .htaccess trick
 * Coded by silvercat
 *
 * THE FLAW:
 * The whitelist itself (jpg/jpeg/png/gif) is correctly implemented for
 * normal image extensions — a plain shell.php is properly rejected here.
 * The bug is in how "no extension" is handled:
 *
 *     $ext = pathinfo($name, PATHINFO_EXTENSION);
 *     if ($ext === '' || in_array(strtolower($ext), $whitelist, true)) { allow }
 *
 * A file named ".htaccess" has NO extension component in PATHINFO_EXTENSION
 * (pathinfo treats the leading dot as the whole filename, not a dot-prefix
 * on an extension), so $ext === '' and the "allow empty extension" clause
 * — added by whoever wrote this to let users upload extension-less files
 * — waves it straight through the whitelist.
 *
 * WHY IT'S BROKEN — the actual attack:
 * Apache lets a .htaccess file in a directory override config for that
 * directory (this whole lab runs with AllowOverride All so student labs
 * behave like real shared-hosting misconfigurations). An attacker who can
 * drop a .htaccess into the upload folder can add a directive like:
 *
 *     AddType application/x-httpd-php .jpg
 *
 * which tells Apache "treat .jpg files in this folder as PHP scripts."
 * Now the attacker uploads a perfectly whitelist-legal shell.jpg
 * containing PHP code, and it executes anyway — the filter did its job,
 * the server config just got rewritten out from under it.
 */
require_once __DIR__ . '/../../lab_config.php';
$upload_dir = UPLOAD_ROOT . '/c5/';
ensure_dir($upload_dir);
$msg = '';

$whitelist = ['jpg', 'jpeg', 'png', 'gif'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $f = $_FILES['file'];
    $name = basename($f['name']);
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

    // BUG: the `$ext === ''` clause was meant for edge cases but also
    // waves through dotfiles like ".htaccess".
    if ($ext === '' || in_array($ext, $whitelist, true)) {
        $dest = $upload_dir . $name;
        if (move_uploaded_file($f['tmp_name'], $dest)) {
            $msg = "Uploaded to /uploads/c5/$name\nTry it: <a href=\"/uploads/c5/" . urlencode($name) . "\">open file</a>";
        } else {
            $msg = "Upload failed.";
        }
    } else {
        $msg = "Rejected: '.$ext' is not in the whitelist ({$whitelist[0]},{$whitelist[1]},{$whitelist[2]},{$whitelist[3]}).";
    }
}
?>
<!DOCTYPE html>
<html><head><title># c5_whitelist_htaccess</title><link rel="stylesheet" href="/style.css"></head>
<body><div class="wrap">
<header class="hero"><h1>$ challenge 05 &mdash; whitelist + .htaccess</h1>
<div class="sub">A correct-looking whitelist, undone by an "allow empty extension" edge case.</div></header>
<?php lab_nav('c5_whitelist_htaccess'); ?>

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
  <h3># the two-step attack</h3>
  <p><strong>Step 1</strong> — upload a file literally named
  <code>.htaccess</code> containing:</p>
  <pre>AddType application/x-httpd-php .jpg</pre>
  <p>It should upload successfully (rejected files show the "Rejected"
  message above; this one won't).</p>
  <p><strong>Step 2</strong> — upload a file named <code>shell.jpg</code>
  containing:</p>
  <pre>&lt;?php phpinfo(); ?&gt;</pre>
  <p>It passes the whitelist because .jpg is legitimately allowed. Now
  browse to <code>/uploads/c5/shell.jpg</code> — thanks to the
  .htaccess you planted, Apache hands it to the PHP interpreter instead
  of serving it as an image.</p>
  <p class="tag hint">why AllowOverride matters</p> This attack only
  works because the vhost has <code>AllowOverride All</code> for the
  uploads directory (set up by <code>setup.sh</code> in this lab to
  mirror real-world shared hosting). Locking that down to
  <code>AllowOverride None</code>, or explicitly blocking dotfiles named
  .ht*, closes it. Explain both fixes on camera — they're different
  layers (server config vs. app-level filter).
</div>

<footer>coded by silvercat</footer>
</div></body></html>
