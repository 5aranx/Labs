<?php require_once __DIR__ . '/lab_config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title># file-upload-vuln-lab</title>
<link rel="stylesheet" href="/style.css">
</head>
<body>
<div class="wrap">
  <header class="hero">
    <h1>$ file-upload-vuln-lab</h1>
    <div class="sub">Six intentionally-vulnerable upload endpoints, one filter class each. Coded by silvercat.</div>
  </header>

  <?php lab_nav(); ?>

  <div class="card">
    <h2># how to use this lab</h2>
    <p>Each challenge below is a self-contained, deliberately broken file-upload
    endpoint. The goal is always the same: get a PHP file (or a file that gets
    <em>treated</em> as PHP) into the uploads folder and prove code execution
    by hitting it and seeing <code>phpinfo()</code> render.</p>
    <p>Workflow per challenge:</p>
    <ol>
      <li>Try the upload form normally, watch it get rejected (or accepted).</li>
      <li>Open Burp, send the request to <strong>Repeater</strong>, and read
      the "view source" panel on the challenge page to understand exactly
      what check you're up against.</li>
      <li>Use <strong>Intruder</strong> to fuzz extensions / headers / magic
      bytes against a wordlist (a starter list is in
      <code>hints/extensions.txt</code> after setup).</li>
      <li>Once a file lands, browse to it under
      <code>/uploads/&lt;challenge&gt;/&lt;filename&gt;</code> and confirm execution.</li>
    </ol>
    <p class="tag hint">tip</p> Turn off "view source" until you've fuzzed it
    blind at least once &mdash; it's a much better demo when the audience sees
    you find the bypass before you explain why it worked.
  </div>

  <div class="card">
    <h2># challenges</h2>
    <ul class="filelist">
      <li><a href="/challenges/c1_client_side/">01 - Client-Side Validation Only</a> <span class="tag vuln">JS bypass</span></li>
      <li><a href="/challenges/c2_blacklist/">02 - Blacklist Filter</a> <span class="tag vuln">case / incomplete list</span></li>
      <li><a href="/challenges/c3_content_type/">03 - Content-Type Header Filter</a> <span class="tag vuln">header spoof</span></li>
      <li><a href="/challenges/c4_mime_magic/">04 - MIME / Magic-Byte Filter</a> <span class="tag vuln">polyglot</span></li>
      <li><a href="/challenges/c5_whitelist_htaccess/">05 - Whitelist + .htaccess</a> <span class="tag vuln">handler abuse</span></li>
      <li><a href="/challenges/c6_overwrite_errors/">06 - Overwrite + Verbose Errors</a> <span class="tag vuln">disclosure</span></li>
    </ul>
  </div>

  <footer>file-upload-vuln-lab // local training use only // coded by silvercat</footer>
</div>
</body>
</html>
