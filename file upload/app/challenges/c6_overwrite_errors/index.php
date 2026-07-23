<?php
/*
 * Challenge 06 - Overwrite + Verbose Errors
 * Coded by silvercat
 *
 * TWO SEPARATE FLAWS bundled here since they're commonly seen together:
 *
 * (1) SILENT OVERWRITE
 *     $dest is built purely from the client-supplied filename with no
 *     uniqueness check (no uniqid(), no hash, no "does this already
 *     exist?" guard). Upload report.pdf twice and the second upload
 *     silently replaces the first — no warning, no versioning. In a
 *     real app this is a low-key but nasty bug: two students named
 *     "essay.pdf" clobber each other, or worse, an attacker overwrites
 *     a file they know another user relies on (e.g. re-uploading a
 *     shared config/export the app trusts).
 *
 * (2) VERBOSE ERROR / PATH DISCLOSURE
 *     display_errors is left ON for this file (common in dev configs
 *     that get pushed to prod by mistake) and the code makes an unchecked
 *     assumption that fopen() succeeds. Upload the same filename with
 *     read-only permissions forced (or trigger any I/O failure) and PHP
 *     prints a warning containing the FULL SERVER FILESYSTEM PATH —
 *     which an attacker can use to fingerprint the OS, web root layout,
 *     and PHP version for follow-up exploitation.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1'); // <-- intentionally bad: real apps should log, not display

require_once __DIR__ . '/../../lab_config.php';
$upload_dir = UPLOAD_ROOT . '/c6/';
ensure_dir($upload_dir);
$msg = '';
$was_overwrite = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $f = $_FILES['file'];
    $name = basename($f['name']);
    $dest = $upload_dir . $name; // <-- no uniqueness check, ever

    $was_overwrite = file_exists($dest);

    if (move_uploaded_file($f['tmp_name'], $dest)) {
        $msg = ($was_overwrite ? "OVERWRITTEN (silently): " : "Uploaded: ") .
               "/uploads/c6/$name\nTry it: <a href=\"/uploads/c6/" . urlencode($name) . "\">open file</a>";

        // Deliberately naive follow-up write with no error suppression —
        // this is what leaks the full path when it fails (e.g. if you
        // chmod the uploads dir read-only before demoing this part).
        $log = fopen($upload_dir . 'last_upload.log', 'a');
        fwrite($log, date('c') . " uploaded $name\n");
        fclose($log);
    } else {
        $msg = "Upload failed.";
    }
}
?>
<!DOCTYPE html>
<html><head><title># c6_overwrite_errors</title><link rel="stylesheet" href="/style.css"></head>
<body><div class="wrap">
<header class="hero"><h1>$ challenge 06 &mdash; overwrite + verbose errors</h1>
<div class="sub">No filename uniqueness check, plus display_errors left on.</div></header>
<?php lab_nav('c6_overwrite_errors'); ?>

<div class="card">
  <h2># upload form</h2>
  <form method="POST" enctype="multipart/form-data">
    <input type="file" name="file">
    <button type="submit">upload</button>
  </form>
  <?php if ($msg): ?><div class="result"><?= htmlspecialchars($msg, ENT_QUOTES) ?></div><?php endif; ?>
  <?php render_source_toggle(__FILE__); ?>
</div>

<div class="card">
  <h3># demo script</h3>
  <p><strong>Overwrite:</strong> upload any file named <code>test.txt</code>
  with content "AAAA", confirm it, then upload another <code>test.txt</code>
  with content "BBBB" and open the file again — it's silently replaced,
  no confirmation prompt, no version kept.</p>
  <p><strong>Path disclosure:</strong> from a shell on the lab host, run
  <code>chmod 000 app/uploads/c6</code>, then upload again from the
  browser. The fwrite()/fopen() failure will render a full PHP warning
  containing the absolute filesystem path
  (e.g. <code>/var/www/html/app/uploads/c6/last_upload.log</code>) right
  in the page — that's the exact detail a real attacker fingerprints off
  of. Run <code>chmod 755 app/uploads/c6</code> after to reset it.</p>
</div>

<footer>coded by silvercat</footer>
</div></body></html>
