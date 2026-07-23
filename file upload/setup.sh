#!/usr/bin/env bash
#
# file-upload-vuln-lab :: setup.sh
# Coded by silvercat
#
# Spins up an isolated Apache + PHP vhost on its own port and deploys the
# intentionally-vulnerable file-upload lab into it. Designed for
# Debian/Ubuntu/Kali. Run as root (sudo ./setup.sh).
#
# What it does:
#   1. apt-installs apache2 + php (+ needed modules) if missing
#   2. deploys ./app to /var/www/fileupload-lab
#   3. creates a dedicated vhost on LAB_PORT (default 8082) with
#      AllowOverride All (needed for challenge 05's .htaccess trick)
#   4. sets loose permissions on the uploads/ dirs (this is a lab, not prod)
#   5. enables the site and reloads apache
#
# Everything this script touches is tagged with the marker
# "# fileupload-vuln-lab" so uninstall.sh can cleanly remove it and
# nothing else on the host.

set -euo pipefail

MARKER="# fileupload-vuln-lab"
LAB_PORT="${LAB_PORT:-8082}"
LAB_ROOT="/var/www/fileupload-lab"
VHOST_CONF="/etc/apache2/sites-available/fileupload-lab.conf"
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

if [[ $EUID -ne 0 ]]; then
  echo "[-] Run this as root: sudo $0"
  exit 1
fi

echo "[*] file-upload-vuln-lab setup starting (port $LAB_PORT)"

echo "[*] Installing apache2 + php if needed..."
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y apache2 php libapache2-mod-php php-cli >/dev/null

a2enmod rewrite >/dev/null
a2enmod php* >/dev/null 2>&1 || true

echo "[*] Deploying app to $LAB_ROOT ..."
mkdir -p "$LAB_ROOT"
cp -r "$SCRIPT_DIR/app/"* "$LAB_ROOT/"
mkdir -p "$LAB_ROOT/uploads"/{c1,c2,c3,c4,c5,c6}

# Loose perms on purpose: this is a training lab that needs to demonstrate
# upload/overwrite behavior freely. Never do this on a real host.
chown -R www-data:www-data "$LAB_ROOT"
find "$LAB_ROOT/uploads" -type d -exec chmod 777 {} \;

echo "[*] Registering port $LAB_PORT with Apache..."
if ! grep -q "Listen $LAB_PORT" /etc/apache2/ports.conf 2>/dev/null; then
  echo "Listen $LAB_PORT" >> /etc/apache2/ports.conf
fi

echo "[*] Writing vhost $VHOST_CONF ..."
cat > "$VHOST_CONF" <<EOF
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
        # Deliberately permissive for the lab: uploaded files can be
        # executed if a challenge's bug allows it (that's the point).
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog \${APACHE_LOG_DIR}/fileupload-vuln-lab-error.log
    CustomLog \${APACHE_LOG_DIR}/fileupload-vuln-lab-access.log combined
</VirtualHost>
EOF

echo "[*] Enabling site..."
a2ensite fileupload-lab.conf >/dev/null

echo "[*] Restarting apache2..."
systemctl restart apache2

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
