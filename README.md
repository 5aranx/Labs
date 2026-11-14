# 🧪 Labs

A collection of hands-on cybersecurity labs built for offensive security training, CTF practice, and classroom demos.

Each lab is self-contained, throws away cleanly, and is designed to be filmed or presented — every challenge page includes a **view source** toggle so you can walk through the vulnerable code live.

---

## 📂 Labs

### 1. File Upload Vulnerability Lab

A deliberately vulnerable file-upload application with **6 challenges**, each demonstrating a different filter type and its corresponding bypass technique.

Built for Apache + PHP. Auto-detects your distro — works on both **Debian/Kali/Ubuntu** and **Arch Linux**.

#### Challenges

| # | Name | Filter Type | Bypass Technique |
|---|------|-------------|------------------|
| 01 | Client-Side | JS-only extension check | Replay in Burp, skip the browser |
| 02 | Blacklist | Server extension blacklist (case-sensitive, incomplete) | Case variation (`.PHP`), missing entries (`.phtml`) |
| 03 | Content-Type | Trusts client `Content-Type` header | Spoof header in Repeater |
| 04 | MIME / Magic-Byte | Real `finfo` / magic-byte check | Polyglot file (valid magic bytes + PHP payload) |
| 05 | Whitelist + .htaccess | Whitelist extension check | Empty-extension edge case lets `.htaccess` through, remaps `.jpg` as PHP |
| 06 | Overwrite + Errors | No filename uniqueness + `display_errors` on | Silent overwrite + full path disclosure on I/O failure |

#### Quick start

```bash
cd "file upload"
chmod +x setup.sh uninstall.sh
sudo ./setup.sh              # deploys on port 8082
```

```bash
LAB_PORT=9090 sudo ./setup.sh   # custom port
sudo ./uninstall.sh             # teardown
sudo ./uninstall.sh --purge     # teardown + remove apache/php
```

Then browse to `http://127.0.0.1:8082/`.

#### How to use this lab

1. Pick a challenge from the index page
2. Try uploading a PHP file normally — watch the filter reject (or accept) it
3. Open **Burp Suite**, send the request to **Repeater**, and study the source code
4. Fuzz extensions / headers / magic bytes with the included wordlist (`hints_extensions.txt`)
5. Once you land a file, browse to `/uploads/<challenge>/<filename>` and confirm code execution

> ⚠️ **Safety** — This app has zero auth, intentionally weak permissions, and executes uploaded PHP by design. Only run it on an isolated lab VM or local network. Never expose it to the internet.

#### Uninstall

```bash
sudo ./uninstall.sh              # removes lab, leaves apache/php
sudo ./uninstall.sh --purge      # also removes apache + php packages
```

---

## 🛠️ Setup Details

Each `setup.sh` script:
1. Installs Apache + PHP if missing
2. Applies distro-specific config (MPM prefork, mod_rewrite, mod_php)
3. Deploys the lab to `/var/www/<lab-name>`
4. Creates an isolated vhost on a dedicated port
5. Starts the web server

**Arch Linux:** Uses `pacman`, configures `/etc/httpd/`, user `http`, service `httpd`
**Debian/Kali:** Uses `apt`, configures `/etc/apache2/`, user `www-data`, service `apache2`

---

## 📝 License

MIT — see [LICENSE](./LICENSE).

---

<div align="center">
  <sub>Engineered with precision for secure, scalable systems.</sub><br/>
  <b>Made by Saransh Singh</b>
</div>
