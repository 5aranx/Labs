<div align="center">

# 🧪 Labs
### Hands-On Cybersecurity Labs for Offensive-Security Training, CTF Practice & Filmed Classroom Demos

[![PHP](https://img.shields.io/badge/PHP-Vulnerable_by_Design-777BB4?style=flat&logo=php&logoColor=white)](https://www.php.net/)
[![Apache](https://img.shields.io/badge/Apache-httpd_%2B_mod__php-D22128?style=flat&logo=apache&logoColor=white)](https://httpd.apache.org/)
[![Bash](https://img.shields.io/badge/Bash-Setup_%2F_Teardown-4EAA25?style=flat&logo=gnubash&logoColor=white)](https://www.gnu.org/software/bash/)
[![Debian](https://img.shields.io/badge/Debian_%7C_Kali_%7C_Ubuntu-apt-A81D33?style=flat&logo=debian&logoColor=white)](https://www.debian.org/)
[![Arch Linux](https://img.shields.io/badge/Arch_Linux-pacman-1793D1?style=flat&logo=archlinux&logoColor=white)](https://archlinux.org/)
[![License](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)

<br/>

<p align="center">
  <b>A collection of hands-on cybersecurity labs built for offensive security training, CTF practice, and classroom demos.</b><br/>
  Each lab is self-contained, throws away cleanly, and is designed to be filmed or presented — every challenge page includes a <b>view source</b> toggle so you can walk through the vulnerable code live.
</p>

</div>

---

## 📌 Executive Summary

The repository holds the labs used for recorded YouTube classes. It currently ships one lab, the **File Upload Vulnerability Lab** (`file upload/`): a deliberately vulnerable Apache + PHP application with **six upload endpoints**, one flawed filter class each. One script installs Apache and PHP if needed, deploys the app to `/var/www/fileupload-lab` behind its own virtual host on port **8082**, and a second script tears everything down again. Both scripts auto-detect the distribution and run on **Debian / Kali / Ubuntu** (`apt`) and **Arch Linux** (`pacman`).

---

## 📂 Labs

### 1. File Upload Vulnerability Lab

A deliberately vulnerable file-upload application with **6 challenges**, each demonstrating a different filter type and its corresponding bypass technique. The goal is always the same: get a PHP file — or a file that gets *treated* as PHP — into the uploads folder and prove execution by seeing `phpinfo()` render.

| # | Name | Filter Type | Bypass Technique | Uploads land in |
|---|---|---|---|---|
| 01 | Client-Side | JS-only extension check | Replay in Burp, skip the browser | `/uploads/c1/` |
| 02 | Blacklist | Server extension blacklist (case-sensitive, incomplete) | Case variation (`.PHP`), missing entries (`.phtml`) | `/uploads/c2/` |
| 03 | Content-Type | Trusts client `Content-Type` header | Spoof header in Repeater | `/uploads/c3/` |
| 04 | MIME / Magic-Byte | Real `finfo` / magic-byte check | Polyglot file (valid magic bytes + PHP payload) | `/uploads/c4/` |
| 05 | Whitelist + .htaccess | Whitelist extension check | Empty-extension edge case lets `.htaccess` through, remaps `.jpg` as PHP | `/uploads/c5/` |
| 06 | Overwrite + Errors | No filename uniqueness + `display_errors` on | Silent overwrite + full path disclosure on I/O failure | `/uploads/c6/` |

Each challenge lives at `/challenges/<name>/` (e.g. `/challenges/c1_client_side/`); adding `?source=1` — the **view source** link — renders the page's own PHP with syntax highlighting.

#### How to use this lab

1. Pick a challenge from the index page.
2. Try uploading a PHP file normally — watch the filter reject (or accept) it.
3. Open **Burp Suite**, send the request to **Repeater**, and study the source code.
4. Fuzz extensions / headers / magic bytes with the included wordlist (`hints_extensions.txt`, 30 extension variants) in **Intruder**.
5. Once you land a file, browse to `/uploads/<challenge>/<filename>` and confirm code execution.

The lab's own `file upload/README.md` adds a suggested filming flow per challenge: try the form, fuzz in Burp, prove execution, then open **view source** and walk through *why* the check failed.

---

## 🛠️ Setup Details

`setup.sh` (run as root):

1. Installs Apache + PHP if missing.
2. Applies distro-specific Apache config (MPM prefork, mod_rewrite, mod_php).
3. Deploys `app/` to `/var/www/fileupload-lab` and creates `uploads/c1` … `uploads/c6` with loose permissions (`777`).
4. Creates an isolated vhost on a dedicated port (`LAB_PORT`, default `8082`) with `AllowOverride All` — required for challenge 05's `.htaccess` trick.
5. Enables and starts the web server, then prints the local and LAN URLs.

| | Debian / Kali / Ubuntu | Arch Linux |
|---|---|---|
| **Detected when** | `/etc/os-release` does not mention "arch" | `/etc/os-release` mentions "arch" |
| **Packages** | `apt`: `apache2`, `php`, `libapache2-mod-php`, `php-cli` | `pacman`: `apache`, `php`, `php-apache` |
| **Apache config** | `/etc/apache2/` — `a2enmod rewrite`, `a2enmod php*`, `Listen` added to `ports.conf`, `a2ensite fileupload-lab.conf` | `/etc/httpd/` — `httpd.conf` switched to `mpm_prefork`, `mod_rewrite` + `php_module` loaded, vhost included from `conf/extra/fileupload-lab.conf` |
| **Web user / service** | `www-data` / `apache2` | `http` / `httpd` |
| **Logs** | `${APACHE_LOG_DIR}/fileupload-vuln-lab-{error,access}.log` | `/var/log/httpd/fileupload-vuln-lab-{error,access}.log` |
| **Extra** | — | If port 80 is already in use, httpd's default `Listen 80` moves to `8080` |

`uninstall.sh` removes the vhost, the default-port `Listen` entry and `/var/www/fileupload-lab`, then restarts the web server; `--purge` also removes the Apache and PHP packages.

---

## ⚠️ Legal & Responsible Use

> ⚠️ **Safety** — This app has zero auth, intentionally weak permissions, and executes uploaded PHP by design. Only run it on an isolated lab VM or local network. Never expose it to the internet.

- The vhost listens on **all interfaces** (`*:8082`) with directory listing on, so anyone who can reach the machine can upload and execute PHP — the setup script even prints its LAN URL.
- `setup.sh` enables the web server at boot, so the lab stays live across reboots until `uninstall.sh` runs.
- The only payload the lab ships is `<?php phpinfo(); ?>`: a proof of execution, not a backdoor.
- Use these techniques only against this lab or systems you own or are explicitly authorised to test.

---

## 🗂️ Repository Structure

```
Labs/
├── file upload/                          # Lab 1 — File Upload Vulnerability Lab
│   ├── README.md                         # Lab notes: requirements, challenges, filming flow, safety notes
│   ├── setup.sh                          # Distro-aware installer: Apache + PHP, deploy, vhost on LAB_PORT (8082)
│   ├── uninstall.sh                      # Teardown; --purge also removes apache/php packages
│   ├── hints_extensions.txt              # 30-entry extension wordlist for Burp Intruder
│   └── app/                              # The PHP application (becomes the vhost DocumentRoot)
│       ├── index.php                     # Landing page: how-to and challenge list
│       ├── lab_config.php                # Paths, challenge registry, nav bar, ?source=1 view-source toggle
│       ├── style.css                     # Dark terminal-style theme
│       ├── uploads/.gitkeep              # Upload root (setup creates c1–c6)
│       └── challenges/
│           ├── c1_client_side/           # 01 — JavaScript-only extension check
│           ├── c2_blacklist/             # 02 — case-sensitive, incomplete blacklist
│           ├── c3_content_type/          # 03 — trusts the client Content-Type
│           ├── c4_mime_magic/            # 04 — finfo magic-byte check, client extension kept
│           ├── c5_whitelist_htaccess/    # 05 — whitelist with an empty-extension hole
│           └── c6_overwrite_errors/      # 06 — no uniqueness check + display_errors on
├── .gitattributes                        # LF line-ending normalisation
└── LICENSE                               # MIT
```

---

## 🚀 Quick Start Guide

### 1. Clone the Repository

Requires a Debian/Kali/Ubuntu or Arch Linux machine — ideally a throwaway VM — with root/sudo.

```bash
git clone https://github.com/5aranx/Labs.git
cd "Labs/file upload"
chmod +x setup.sh uninstall.sh
```

### 2. Deploy the Lab

```bash
sudo ./setup.sh                   # deploys on port 8082
sudo LAB_PORT=9090 ./setup.sh     # custom port
```

Then browse to **`http://127.0.0.1:8082/`** (or your custom port) and start at the index page.

### 3. Tear It Down

```bash
sudo ./uninstall.sh               # removes lab, leaves apache/php
sudo ./uninstall.sh --purge       # also removes apache + php packages
```

`uninstall.sh` only removes a `Listen 8082` line. After a custom-port deploy, delete the `Listen <port>` line yourself from `/etc/apache2/ports.conf` (Debian family) or `/etc/httpd/conf/httpd.conf` (Arch).

---

## 🙏 Acknowledgements

- **silvercat** — author of the File Upload Vulnerability Lab (`file upload/`): the PHP application and the setup/uninstall scripts carry "Coded by silvercat" headers, and the [LICENSE](LICENSE) names "Silver" as copyright holder.

---

## 📄 License

MIT — Copyright (c) 2026 Silver. See [LICENSE](LICENSE).

---

<div align="center">
  <sub>Deliberately vulnerable by design — run it only on isolated lab machines.</sub><br/>
  <b>Maintained by Saransh Singh</b>
</div>
