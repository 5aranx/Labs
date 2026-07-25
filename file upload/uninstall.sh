#!/usr/bin/env bash
#
# file-upload-vuln-lab :: uninstall.sh
# Coded by silvercat · dual-platform (Debian/Kali/Ubuntu + Arch Linux)
#
# Reverses everything setup.sh did. By default it only removes what THIS
# lab added (vhost, port entry, deployed files) and leaves apache/php
# installed. Pass --purge to also remove apache and php packages entirely.

set -euo pipefail

PURGE=false
for arg in "$@"; do
  [[ "$arg" == "--purge" ]] && PURGE=true
done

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

MARKER="# fileupload-vuln-lab"
LAB_ROOT="/var/www/fileupload-lab"

echo "[*] Tearing down file-upload-vuln-lab..."

case "$DISTRO" in
  arch)
    HTTPD_CONF="/etc/httpd/conf/httpd.conf"
    VHOST_CONF="/etc/httpd/conf/extra/fileupload-lab.conf"

    # Remove vhost include
    if grep -q 'fileupload-lab.conf' "$HTTPD_CONF" 2>/dev/null; then
      sed -i '/fileupload-lab.conf/d' "$HTTPD_CONF"
    fi

    # Remove lab port from httpd.conf (find it near other Listen lines)
    if [[ -f "$VHOST_CONF" ]]; then
      LAB_PORT="$(grep -oP '(?<=:\*)\d+' "$VHOST_CONF" 2>/dev/null || echo "8082")"
      sed -i "/^Listen $LAB_PORT$/d" "$HTTPD_CONF" 2>/dev/null || true
    fi

    [[ -f "$VHOST_CONF" ]] && rm -f "$VHOST_CONF" && echo "[*] Removed vhost config"
    SVCS="httpd"
    ;;
  debian)
    VHOST_CONF="/etc/apache2/sites-available/fileupload-lab.conf"

    if [[ -f "$VHOST_CONF" ]]; then
      a2dissite fileupload-lab.conf >/dev/null 2>&1 || true
      rm -f "$VHOST_CONF"
      echo "[*] Removed vhost config"
    fi

    # Remove lab port entry from ports.conf
    if [[ -f /etc/apache2/ports.conf ]]; then
      LAB_PORT="$(grep -oP '(?<=:\*)\d+' "$VHOST_CONF" 2>/dev/null || echo "8082")"
      sed -i "/^Listen $LAB_PORT$/d" /etc/apache2/ports.conf 2>/dev/null || true
    fi

    SVCS="apache2"
    ;;
esac

# Remove deployed app
if [[ -d "$LAB_ROOT" ]]; then
  rm -rf "$LAB_ROOT"
  echo "[*] Removed $LAB_ROOT"
fi

echo "[*] Restarting $SVCS..."
systemctl restart "$SVCS" 2>/dev/null || true

if $PURGE; then
  echo "[*] --purge given: removing apache + php packages..."
  if [[ "$DISTRO" == "arch" ]]; then
    pacman -Rns --noconfirm apache php php-apache 2>/dev/null || true
  else
    export DEBIAN_FRONTEND=noninteractive
    apt-get purge -y apache2 apache2-utils apache2-bin libapache2-mod-php php php-cli php-common >/dev/null || true
    apt-get autoremove -y >/dev/null || true
  fi
  echo "[*] Packages purged."
fi

echo
echo "=================================================================="
echo " file-upload-vuln-lab has been removed."
if ! $PURGE; then
  echo " apache/php were left installed. Re-run with --purge to remove"
  echo " them too."
fi
echo "=================================================================="
