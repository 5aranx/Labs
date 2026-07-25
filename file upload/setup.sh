#!/usr/bin/env bash
#
# file-upload-vuln-lab :: setup.sh
# Coded by silvercat · dual-platform (Debian/Kali/Ubuntu + Arch Linux)
#
# Spins up an isolated Apache + PHP vhost on its own port and deploys the
# intentionally-vulnerable file-upload lab. Auto-detects your distro.
# Run as root (sudo ./setup.sh).
#
# What it does:
#   1. Installs apache + php (+ needed modules) if missing
#   2. Applies distro-specific config (MPM prefork, mod_rewrite, mod_php)
#   3. Deploys ./app to /var/www/fileupload-lab
#   4. Creates a dedicated vhost on LAB_PORT (default 8082) with
#      AllowOverride All (needed for challenge 05's .htaccess trick)
#   5. Sets loose permissions on the uploads/ dirs (this is a lab, not prod)
#   6. Enables the site and reloads apache/httpd

set -euo pipefail

MARKER="# fileupload-vuln-lab"
LAB_PORT="${LAB_PORT:-8082}"
LAB_ROOT="/var/www/fileupload-lab"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

if [[ $EUID -ne 0 ]]; then
  echo "[-] Run this as root: sudo $0"
  exit 1
fi

# ── Distro detection ─────────────────────────────────────────────────
if grep -qi 'arch' /etc/os-release 2>/dev/null; then
  DISTRO="arch"
else
  DISTRO="debian"
fi
echo "[*] Detected $DISTRO-based system"
echo "[*] file-upload-vuln-lab setup starting (port $LAB_PORT)"

# ── 1. Install packages ──────────────────────────────────────────────
install_pkg() {
  local pkg="$1"
  if [[ "$DISTRO" == "arch" ]]; then
    pacman -Qi "$pkg" &>/dev/null && return 0
    pacman -S --noconfirm "$pkg"
  else
    dpkg -s "$pkg" &>/dev/null 2>&1 && return 0
    DEBIAN_FRONTEND=noninteractive apt-get install -y "$pkg" >/dev/null
  fi
}

if [[ "$DISTRO" == "arch" ]]; then
  install_pkg apache
  install_pkg php
  install_pkg php-apache
else
  export DEBIAN_FRONTEND=noninteractive
  apt-get update -qq
  install_pkg apache2
  install_pkg php
  install_pkg libapache2-mod-php
  install_pkg php-cli
fi

# ── 2. Distro-specific Apache config ─────────────────────────────────
if [[ "$DISTRO" == "arch" ]]; then
  HTTPD_CONF="/etc/httpd/conf/httpd.conf"

  # Switch to mpm_prefork (mod_php needs it)
  if grep -q '^LoadModule mpm_event_module' "$HTTPD_CONF"; then
    sed -i 's/^LoadModule mpm_event_module/#LoadModule mpm_event_module/' "$HTTPD_CONF"
    sed -i 's/^#LoadModule mpm_prefork_module modules\/mod_mpm_prefork.so/LoadModule mpm_prefork_module modules\/mod_mpm_prefork.so/' "$HTTPD_CONF"
    echo "[*] Switched Apache to mpm_prefork"
  fi

  # Enable mod_rewrite
  if grep -q '^#LoadModule rewrite_module' "$HTTPD_CONF"; then
    sed -i 's/^#LoadModule rewrite_module modules\/mod_rewrite.so/LoadModule rewrite_module modules\/mod_rewrite.so/' "$HTTPD_CONF"
    echo "[*] Enabled mod_rewrite"
  fi

  # Add php LoadModule if missing
  grep -q 'LoadModule php_module' "$HTTPD_CONF" ||
    sed -i '/^LoadModule rewrite_module/a LoadModule php_module modules/libphp.so' "$HTTPD_CONF"

  # Include php_module.conf if missing
  grep -q 'php_module.conf' "$HTTPD_CONF" ||
    sed -i '/Include conf\/extra\/httpd-default.conf/a Include conf/extra/php_module.conf' "$HTTPD_CONF"
  echo "[*] PHP module configured"

  # Avoid port-80 clash
  if ss -tlnp 2>/dev/null | grep -q ':80 '; then
    if grep -q '^Listen 80$' "$HTTPD_CONF"; then
      sed -i 's/^Listen 80$/Listen 8080/' "$HTTPD_CONF"
      echo "[*] Port 80 in use — moved httpd default to 8080"
    fi
  fi
else
  a2enmod rewrite >/dev/null
  a2enmod php* >/dev/null 2>&1 || true
fi

# ── 3. Deploy the app ───────────────────────────────────────────────
echo "[*] Deploying app to $LAB_ROOT ..."
mkdir -p "$LAB_ROOT"
cp -r "$SCRIPT_DIR/app/"* "$LAB_ROOT/"
mkdir -p "$LAB_ROOT/uploads"/{c1,c2,c3,c4,c5,c6}

# Loose perms on purpose: this is a training lab
if [[ "$DISTRO" == "arch" ]]; then
  chown -R http:http "$LAB_ROOT"
else
  chown -R www-data:www-data "$LAB_ROOT"
fi
find "$LAB_ROOT/uploads" -type d -exec chmod 777 {} \;

# ── 4. Vhost config ─────────────────────────────────────────────────
echo "[*] Writing vhost ..."
case "$DISTRO" in
  arch)
    VHOST_CONF="/etc/httpd/conf/extra/fileupload-lab.conf"
    cat > "$VHOST_CONF" <<VHOSTEOF
$MARKER
<VirtualHost *:$LAB_PORT>
    ServerName fileupload-vuln-lab.local
    DocumentRoot $LAB_ROOT

    <Directory $LAB_ROOT>
        Options +Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    <Directory $LAB_ROOT/uploads>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog /var/log/httpd/fileupload-vuln-lab-error.log
    CustomLog /var/log/httpd/fileupload-vuln-lab-access.log combined
</VirtualHost>
VHOSTEOF
    grep -q 'fileupload-lab.conf' "$HTTPD_CONF" ||
      sed -i '/#Include conf\/extra\/httpd-vhosts.conf/a Include conf/extra/fileupload-lab.conf' "$HTTPD_CONF"
    grep -q "Listen $LAB_PORT" "$HTTPD_CONF" ||
      sed -i "/^Listen /a Listen $LAB_PORT" "$HTTPD_CONF"
    SVCS="httpd"
    ;;
  debian)
    VHOST_CONF="/etc/apache2/sites-available/fileupload-lab.conf"
    if ! grep -q "Listen $LAB_PORT" /etc/apache2/ports.conf 2>/dev/null; then
      echo "Listen $LAB_PORT" >> /etc/apache2/ports.conf
    fi
    cat > "$VHOST_CONF" <<VHOSTEOF
$MARKER
<VirtualHost *:$LAB_PORT>
    ServerName fileupload-vuln-lab.local
    DocumentRoot $LAB_ROOT

    <Directory $LAB_ROOT>
        Options +Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>

    <Directory $LAB_ROOT/uploads>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog \${APACHE_LOG_DIR}/fileupload-vuln-lab-error.log
    CustomLog \${APACHE_LOG_DIR}/fileupload-vuln-lab-access.log combined
</VirtualHost>
VHOSTEOF
    a2ensite fileupload-lab.conf >/dev/null
    SVCS="apache2"
    ;;
esac

# ── 5. Start / restart ──────────────────────────────────────────────
echo "[*] Starting $SVCS..."
systemctl enable --now "$SVCS" 2>/dev/null || systemctl restart "$SVCS"

IP="$(hostname -I 2>/dev/null | awk '{print $1}')"
[[ -z "$IP" ]] && IP="127.0.0.1"

echo
echo "=================================================================="
echo " file-upload-vuln-lab is up."
echo "   Local:   http://127.0.0.1:$LAB_PORT/"
echo "   LAN:     http://$IP:$LAB_PORT/"
echo
echo " Six challenges live under /challenges/<name>/ — start at the"
echo " index page above. Fuzz wordlist for Burp Intruder:"
echo "   $SCRIPT_DIR/hints_extensions.txt"
echo
echo " When you're done, tear it all down with:"
echo "   sudo ./uninstall.sh"
echo "=================================================================="
