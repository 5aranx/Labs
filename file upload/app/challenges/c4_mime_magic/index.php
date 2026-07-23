<?php
/*
 * Challenge 04 - MIME / Magic-Byte Filter
 * Coded by silvercat
 *
 * THE FLAW:
 * This one is actually harder than 01-03 — it uses finfo (libmagic) to
 * read the real byte signature of the file instead of trusting a client
 * header. That defeats plain Content-Type spoofing. BUT it only ever
 * looks at the first few bytes, and it keeps whatever extension the
 * client sent as long as the magic bytes check out.
 *
 * WHY IT'S BROKEN:
 * A file is allowed to have valid magic bytes AND a PHP payload later in
 * the same file (a "polyglot"). PHP doesn't care what comes before a
 * <?php tag — it just starts interpreting at the tag. So:
 *
 *   GIF89a;
 *   <?php phpinfo(); ?>
 *
 * ...passes as a legitimate GIF to finfo (first bytes = valid GIF magic
 * number) AND executes as PHP if the server ever runs it as a script.
 * The missing piece the server *should* have enforced — and doesn't — is
 * the extension the file gets saved with.
 */
require_once __DIR__ . '/../../lab_config.php';
$upload_dir = UPLOAD_ROOT . '/c4/';
ensure_dir($upload_dir);
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $f = $_FILES['file'];
    $name = basename($f['name']);

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $real_mime = finfo_file($finfo, $f['tmp_name']);
    finfo_close($finfo);

    $allowed_mimes = ['image/jpeg', 'image/png', 'image/gif'];

    if (!in_array($real_mime, $allowed_mimes, true)) {
        $msg = "Rejected: detected MIME '$real_mime' is not an allowed image type.";
    } else {
        // BUG: extension is never checked/forced here — whatever the
        // client named the file is what gets saved, even "shell.php".
        $dest = $upload_dir . $name;
        if (move_uploaded_file($f['tmp_name'], $dest)) {
            $msg = "Detected MIME: $real_mime (accepted)\nUploaded to /uploads/c4/$name\nTry it: <a href=\"/uploads/c4/" . urlencode($name) . "\">open file</a>";
        } else {
            $msg = "Upload failed.";
        }
    }
}
?>
<!DOCTYPE html>
<html><head><title># c4_mime_magic</title><link rel="stylesheet" href="/style.css"></head>
<body><div class="wrap">
<header class="hero"><h1>$ challenge 04 &mdash; MIME / magic-byte filter</h1>
<div class="sub">Real byte-level check via finfo — but extension is never re-validated.</div></header>
<?php lab_nav('c4_mime_magic'); ?>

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
  <h3># building the polyglot payload</h3>
  <p>Create a text file named <code>shell.php</code> with this content
  (GIF magic bytes on line one, PHP on line two):</p>
  <pre>GIF89a;
&lt;?php phpinfo(); ?&gt;</pre>
  <p>Upload it here as-is. finfo reads "GIF89a" up front and calls it
  <code>image/gif</code>, so it passes the MIME check. It still gets
  saved as <code>shell.php</code> because the filename was never touched.
  Then open <code>/uploads/c4/shell.php</code> directly.</p>
  <p class="tag hint">why this matters</p> This is the classic lesson:
  content inspection and filename/extension control are two <em>separate</em>
  problems. Fixing one without the other still leaves you exploitable.
</div>

<footer>coded by silvercat</footer>
</div></body></html>
