#!/bin/bash
# cPanel "Deploy HEAD Commit" bu betiği depo klasöründe çalıştırır (.cpanel.yml).
#   APPDIR: uygulama (web'e açık değil). Depo klonundan AYRI bir klasördür,
#           çünkü cron ürün verisini (data/) burada günceller.
#   WEBDIR: xeroxtoneri.com.tr alan adının belge kökü. ASLA public_html değil.
# İlk dağıtımda WEBDIR'de duran eski dosyalar $HOME/yedek/ altına taşınır.
set -euo pipefail
APPDIR="$HOME/licom-app"
WEBDIR="$HOME/xeroxtoneri.com.tr"

case "$WEBDIR" in "$HOME/public_html"|"$HOME/public_html/"*) echo "WEBDIR public_html olamaz" >&2; exit 1;; esac

mkdir -p "$APPDIR/storage" "$APPDIR/data" "$WEBDIR"

# İlk dağıtım: eski site dosyalarını yedeğe taşı (.well-known ve cgi-bin yerinde kalır)
if [ ! -f "$WEBDIR/.licom-deploy" ] && [ -n "$(ls -A "$WEBDIR")" ]; then
    BACKUP="$HOME/yedek/xeroxtoneri.com.tr-$(date +%Y%m%d-%H%M%S)"
    mkdir -p "$BACKUP"
    find "$WEBDIR" -mindepth 1 -maxdepth 1 ! -name .well-known ! -name cgi-bin -exec mv -t "$BACKUP" {} +
    echo "Eski dosyalar yedeklendi: $BACKUP"
fi

cp -R app config public tools README.md "$APPDIR/"
cp -Rn data/. "$APPDIR/data/" 2>/dev/null || true   # mevcut ürün verisini ezme
cp -R public/. "$WEBDIR/"
date > "$WEBDIR/.licom-deploy"
echo "Dağıtım tamam: $WEBDIR"
