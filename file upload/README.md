# file-upload-vuln-lab

Coded by **silvercat**.

A self-contained, throwaway Apache + PHP environment for demonstrating
file-upload filter bypasses on camera: client-side validation, blacklists,
Content-Type header checks, MIME/magic-byte checks, whitelist filters with
the classic `.htaccess` handler-abuse trick, and the overwrite /
verbose-error disclosure pattern.

Every challenge page has a **view source** link so you can show viewers the
exact vulnerable PHP alongside the exploit.

## Requirements

- A Debian/Ubuntu/Kali box (uses `apt`) **or** Arch Linux (uses `pacman`)
- Root/sudo

## Setup

```bash
chmod +x setup.sh uninstall.sh
sudo ./setup.sh
```

The script auto-detects your distro — no flags needed.

By default this stands the lab up on **port 8082** on its own vhost, so it
won't collide with anything else on the box. Override the port if you like:

```bash
LAB_PORT=9090 sudo ./setup.sh
```

Then browse to `http://127.0.0.1:8082/`.

## Uninstall

```bash
sudo ./uninstall.sh          # removes the lab, leaves apache2/php installed
sudo ./uninstall.sh --purge  # also removes apache2/php packages entirely
```

## Challenges

| # | Name | Filter type | Bypass technique |
|---|------|-------------|-------------------|
| 01 | client_side | JS-only extension check | Replay request in Burp, skip the browser entirely |
| 02 | blacklist | Server blacklist, case-sensitive & incomplete | Case variation (`.PHP`), missing entries (`.phtml`) |
| 03 | content_type | Trusts client `Content-Type` header | Spoof header in Burp Repeater |
| 04 | mime_magic | Real `finfo`/magic-byte check | Polyglot file (valid magic bytes + PHP payload, extension untouched) |
| 05 | whitelist_htaccess | Whitelist extension check | Empty-extension edge case lets `.htaccess` through, which remaps `.jpg` to execute as PHP |
| 06 | overwrite_errors | No filename uniqueness + `display_errors` on | Silent overwrite demo + full path disclosure on I/O failure |

## Suggested filming flow per challenge

1. Try the form normally — show the filter doing its job (or failing to).
2. Open Burp, send to Repeater/Intruder, fuzz using `hints_extensions.txt`.
3. Once bypassed, browse to the uploaded file and show `phpinfo()` executing
   as proof of code execution.
4. Click "view source" and walk through *why* the check failed — that's the
   actual lesson, not just the bypass string.

## Safety notes

- This app has zero authentication, intentionally weak permissions, and
  executes uploaded PHP by design. Only run it on an isolated lab VM /
  local network you control, never on anything internet-facing.
- `uninstall.sh` removes the vhost, port binding, and deployed files. If you
  want the host completely clean afterward, use `--purge`.
- The lab's only "webshell" payload is `<?php phpinfo(); ?>` — a proof of
  execution, not a functional backdoor. If you want to demo command
  execution for viewers, that's an easy, well-documented extension to add
  live during filming.
