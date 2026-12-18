#!/bin/bash
# cPanel "Deploy HEAD Commit" bu betiği depo klasöründe çalıştırır (.cpanel.yml).
#   APPDIR: uygulama (web'e açık değil). Depo klonundan AYRI bir klasördür,
#           çünkü cron ürün verisini (data/) burada günceller.
#   SITES : yayınlanan alan adları. Her birinin belge kökü $HOME/<alanadi> klasörüdür.
#           ASLA public_html değil. Klasör yoksa (alan adı cPanel'e eklenmemişse) site atlanır.
# İlk dağıtımda bir site klasöründe duran eski dosyalar $HOME/yedek/ altına taşınır.
set -euo pipefail
APPDIR="$HOME/licom-app"
SITES="xeroxtoneri.com.tr xerox-servis.com hptoner.net.tr"

mkdir -p "$APPDIR/storage" "$APPDIR/data"

cp -R app config public tools README.md "$APPDIR/"

# Açıklama sürümü değiştiyse (aciklama-surumu.txt) o sitenin üretilmiş açıklamaları yenilenir.
# Panelden elle yazılan açıklamalar storage/ içinde durur, bundan etkilenmez.
for d in data/sites/*/; do
    s=$(basename "$d")
    if [ -f "$d/aciklama-surumu.txt" ] && ! cmp -s "$d/aciklama-surumu.txt" "$APPDIR/data/sites/$s/aciklama-surumu.txt"; then
        mkdir -p "$APPDIR/data/sites/$s"
        cp -f "$d/descriptions.json" "$d/aciklama-surumu.txt" "$APPDIR/data/sites/$s/"
        echo "Açıklamalar yenilendi: $s"
    fi
done
cp -Rn data/. "$APPDIR/data/" 2>/dev/null || true   # mevcut ürün verisini ezme

for SITE in $SITES; do
    WEBDIR="$HOME/$SITE"
    case "$WEBDIR" in "$HOME/public_html"|"$HOME/public_html/"*) echo "WEBDIR public_html olamaz" >&2; exit 1;; esac
    if [ ! -d "$WEBDIR" ]; then
        echo "ATLANDI: $WEBDIR yok (alan adını cPanel > Alan Adları'ndan ekleyin)"
        continue
    fi

    # İlk dağıtım: eski site dosyalarını yedeğe taşı (.well-known ve cgi-bin yerinde kalır)
    if [ ! -f "$WEBDIR/.licom-deploy" ] && [ -n "$(ls -A "$WEBDIR")" ]; then
        BACKUP="$HOME/yedek/$SITE-$(date +%Y%m%d-%H%M%S)"
        mkdir -p "$BACKUP"
        find "$WEBDIR" -mindepth 1 -maxdepth 1 ! -name .well-known ! -name cgi-bin -exec mv -t "$BACKUP" {} +
        echo "Eski dosyalar yedeklendi: $BACKUP"
    fi

    cp -R public/. "$WEBDIR/"
    date > "$WEBDIR/.licom-deploy"
    echo "Dağıtım tamam: $WEBDIR"
done
