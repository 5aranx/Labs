<?php
/*
 * File Upload Vulnerability Lab
 * Shared config / helpers
 * Coded by silvercat
 *
 * This file wires up paths and a couple of small helpers used by every
 * challenge page: the "view source" toggle (so viewers can read the exact
 * vulnerable code) and the challenge nav bar.
 */

define('LAB_ROOT', __DIR__);
define('UPLOAD_ROOT', __DIR__ . '/uploads');

$CHALLENGES = [
    'c1_client_side'        => '01 - Client-Side Validation Only',
    'c2_blacklist'          => '02 - Blacklist Filter (extension)',
    'c3_content_type'       => '03 - Content-Type Header Filter',
    'c4_mime_magic'         => '04 - MIME / Magic-Byte Filter',
    'c5_whitelist_htaccess' => '05 - Whitelist Filter + .htaccess trick',
    'c6_overwrite_errors'   => '06 - Overwrite + Verbose Errors',
];

function lab_nav($current = null) {
    global $CHALLENGES;
    echo '<nav class="labnav"><a href="/index.php" class="home">&#35; home</a>';
    foreach ($CHALLENGES as $slug => $title) {
        $active = ($slug === $current) ? ' class="active"' : '';
        echo "<a href=\"/challenges/$slug/\"$active>$title</a>";
    }
    echo '</nav>';
}

/*
 * render_source_toggle()
 * Prints a "View Source" link. When ?source=1 is present, dumps the
 * current challenge file with syntax highlighting so you can walk through
 * the vulnerable logic live instead of switching to an editor.
 */
function render_source_toggle($file) {
    if (isset($_GET['source'])) {
        echo '<div class="src-panel">';
        echo '<a href="?" class="src-close">&larr; back to challenge</a>';
        highlight_file($file);
        echo '</div>';
    } else {
        echo '<a href="?source=1" class="src-toggle">&#47;&#47; view source</a>';
    }
}

function ensure_dir($dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
}
