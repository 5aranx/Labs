#!/usr/bin/env bash
#
# file-upload-vuln-lab :: uninstall.sh
# Coded by silvercat
#
# Reverses everything setup.sh did. By default it only removes what THIS
# lab added (vhost, port entry, deployed files) and leaves apache2/php
# installed, in case you use them for other things. Pass --purge to also
# remove apache2 and php packages entirely.
#
# Usage:
#   sudo ./uninstall.sh            # remove the lab only
#   sudo ./uninstall.sh --purge    # also apt-get purge apache2/php

set -euo pipefail

MARKER="fileupload-vuln-lab"
LAB_ROOT="/var/www/fileupload-lab"
VHOST_CONF="/etc/apache2/sites-available/fileupload-lab.conf"
PURGE=false

for arg in "$@"; do
  [[ "$arg" == "--purge" ]] && PURGE=true
done

if [[ $EUID -ne 0 ]]; then
  echo "[-] Run this as root: sudo $0"
  exit 1
fi

echo "[*] Tearing down file-upload-vuln-lab..."

if [[ -f "$VHOST_CONF" ]]; then
  echo "[*] Disabling site..."
  a2dissite fileupload-lab.conf >/dev/null 2>&1 || true
  rm -f "$VHOST_CONF"
fi

if [[ -f /etc/apache2/ports.conf ]]; then
  echo "[*] Removing lab port entry from ports.conf..."
  sed -i "/# $MARKER/d" /etc/apache2/ports.conf
fi

if [[ -d "$LAB_ROOT" ]]; then
  echo "[*] Removing deployed app at $LAB_ROOT ..."
  rm -rf "$LAB_ROOT"
fi

echo "[*] Reloading apache2 (if running)..."
systemctl restart apache2 2>/dev/null || true

if $PURGE; then
  echo "[*] --purge given: removing apache2 + php packages entirely..."
  export DEBIAN_FRONTEND=noninteractive
  apt-get purge -y apache2 apache2-utils apache2-bin libapache2-mod-php php php-cli php-common >/dev/null || true
  apt-get autoremove -y >/dev/null || true
  echo "[*] apache2/php purged."
fi

echo
echo "=================================================================="
echo " file-upload-vuln-lab has been removed."
if ! $PURGE; then
  echo " apache2/php were left installed. Re-run with --purge to remove"
  echo " them too."
fi
echo "=================================================================="
