#!/usr/bin/env bash
# DB.1: bundle staging InfinityFree. Jalan di CI/lokal, TIDAK PERNAH di server.
# Pakai `git archive HEAD` (bukan working tree) biar .env, node_modules, vendor
# dev, dan file untracked lain otomatis tidak ikut.
#
# Layout default ("sibling"): isi public/ -> htdocs/, sisanya (app, bootstrap,
# config, database, resources, routes, storage, vendor) ikut di root bundle,
# SATU TINGKAT DI ATAS htdocs/ -- sesuai struktur akun InfinityFree yang
# terkonfirmasi di DB.0 (root akun berisi htdocs/ + item lain, bukan web-served
# langsung). index.php TIDAK perlu diubah: __DIR__.'/../' dari htdocs/ otomatis
# balik ke root bundle, sama seperti public/ -> project root di repo asli.
#
# Fallback ("fallback", lewat STAGING_LAYOUT=fallback): kalau upload di luar
# htdocs/ ternyata tidak memungkinkan, semua kode core ditaruh di
# htdocs/app-core/ dengan .htaccess Require all denied, dan index.php
# disesuaikan path-nya.
#
# PENTING: layout "sibling" BELUM diverifikasi langsung di panel File
# Manager InfinityFree (lihat docs/STAGING-DEPLOY.md) -- cek dulu sebelum
# dipakai, pakai fallback kalau upload di luar htdocs/ ditolak/membingungkan.

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
OUT="${1:-$ROOT/dist/staging}"
LAYOUT="${STAGING_LAYOUT:-sibling}"

echo "==> Bersihkan $OUT"
rm -rf "$OUT"
mkdir -p "$OUT"

echo "==> Export tree bersih dari git HEAD (bukan working tree)"
git -C "$ROOT" archive HEAD | tar -x -C "$OUT"

echo "==> Buang yang tidak boleh ikut ke server"
rm -rf "$OUT/tests" "$OUT/.github" "$OUT/storage"

echo "==> Buang yang tidak dibutuhkan runtime (hemat jumlah file/inode InfinityFree)"
rm -rf "$OUT/whatsapp-service" "$OUT/ct-screenshots" "$OUT/docs" "$OUT/README.md" \
    "$OUT/.claude" "$OUT/.impeccable" "$OUT/AGENTS.md" "$OUT/skills-lock.json"

echo "==> composer install --no-dev (di bundle, bukan repo kerja)"
# Matikan optimized classmap sebelum install supaya tidak dibuat sama sekali:
# classmap ribuan class aws-sdk-php membuat autoload_static.php >1MB.
# Hanya salinan composer.json di bundle yang diubah, repo tidak disentuh.
(cd "$OUT" && composer config optimize-autoloader false \
    && composer install --no-interaction --no-dev)

echo "==> Prune data AWS SDK: SiCasti hanya memakai S3-compatible (R2)"
# league/flysystem-aws-s3-v3 menarik aws-sdk-php utuh. Data model ratusan
# service lain tidak pernah dimuat runtime SiCasti, dan sebagian file PHP-nya
# melewati batas upload InfinityFree 1MB (mis. data ec2 api-2.json.php 1,6MB).
# Yang dipertahankan: data s3 + file manifest/endpoint/partitions di root
# data/ yang dipakai S3Client untuk resolve service. Class AWS tidak dibuang,
# jadi jalur credential/signature/endpoint SDK tetap utuh.
AWS_DATA="$OUT/vendor/aws/aws-sdk-php/src/data"
if [ -d "$AWS_DATA" ]; then
    find "$AWS_DATA" -mindepth 1 -maxdepth 1 -type d ! -name s3 -exec rm -rf {} +
fi

echo "==> Trim vendor/: buang tests/docs/examples/.github & file non-runtime (README/LICENSE/CHANGELOG/phpunit.xml/.gitattributes/.gitignore)"
find "$OUT/vendor" -depth -type d \( -iname tests -o -iname docs -o -iname doc -o -iname examples -o -iname .github \) -exec rm -rf {} +
find "$OUT/vendor" -type f \( -iname '*.md' -o -iname 'phpunit.xml*' -o -iname '.gitattributes' -o -iname '.gitignore' -o -iname 'CHANGELOG*' -o -iname 'LICENSE*' \) -delete

echo "==> Regenerasi autoload setelah prune/trim (tanpa optimized classmap)"
# PSR-4 mapping tetap lengkap tanpa classmap hasil scan vendor.
(cd "$OUT" && composer dump-autoload --no-interaction --no-dev)

echo "==> Smoke S3 client R2 dari bundle hasil prune"
(cd "$OUT" && php <<'PHP'
<?php
require getcwd().'/vendor/autoload.php';
$client = new Aws\S3\S3Client([
    'version' => 'latest',
    'region' => 'auto',
    'endpoint' => 'https://example.r2.cloudflarestorage.com',
    'use_path_style_endpoint' => true,
    'credentials' => ['key' => 'dummy', 'secret' => 'dummy'],
]);
if (! $client instanceof Aws\S3\S3ClientInterface) {
    fwrite(STDERR, "GAGAL: S3Client tidak terbentuk\n");
    exit(1);
}
if (! class_exists(League\Flysystem\AwsS3V3\AwsS3V3Adapter::class)) {
    fwrite(STDERR, "GAGAL: AwsS3V3Adapter tidak ditemukan\n");
    exit(1);
}
echo "S3Client + AwsS3V3Adapter OK\n";
PHP
)

echo "==> storage/ skeleton kosong (staging = data dummy, bukan isi dev lokal)"
mkdir -p "$OUT"/storage/app/public \
    "$OUT"/storage/app/private \
    "$OUT"/storage/framework/cache/data \
    "$OUT"/storage/framework/sessions \
    "$OUT"/storage/framework/testing/disks \
    "$OUT"/storage/framework/views \
    "$OUT"/storage/logs
touch "$OUT"/storage/logs/.gitkeep

echo "==> Susun htdocs/ (isi public/)"
mkdir -p "$OUT/htdocs"
shopt -s dotglob
mv "$OUT"/public/* "$OUT/htdocs/"
shopt -u dotglob
rmdir "$OUT/public"

echo "==> Paksa HTTPS + blokir dotfile/dotfolder publik di htdocs/.htaccess (bundle only, public/.htaccess repo tidak disentuh)"
# HTTPS: redirect paling awal (sebelum rule lain) supaya request http:// lama
# ikut kena blok dotfile/front-controller versi HTTPS-nya setelah redirect.
# %{HTTPS} dicek di koneksi fisik ke Apache; X-Forwarded-Proto dicek buat kasus
# di belakang proxy/edge yang terminate SSL lalu forward plain HTTP ke backend -
# kalau proxy sudah set header itu ke https, jangan redirect lagi (cegah loop).
# InfinityFree men-serve dotfile apa adanya (mis. .ftp-deploy-sync-state.json dari
# FTP-Deploy-Action bisa diunduh publik). Blok semua path yang diawali titik di
# tiap segmen, KECUALI /.well-known/ (ACME dsb). index.php/aset/manifest.webmanifest
# aman karena titiknya di tengah nama file, bukan di awal segmen path.
awk '
/RewriteEngine On/ && !done {
    print
    print ""
    print "    # DB: paksa HTTPS - redirect kalau koneksi fisik bukan HTTPS DAN proxy"
    print "    # belum bilang asalnya https (hindari redirect loop di belakang proxy)."
    print "    RewriteCond %{HTTPS} off"
    print "    RewriteCond %{HTTP:X-Forwarded-Proto} !https"
    print "    RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]"
    print ""
    print "    # DB: blokir akses publik ke dotfile/dotfolder (mis. .ftp-deploy-sync-state.json,"
    print "    # .env, .git) kecuali /.well-known/ (ACME dsb)."
    print "    RewriteCond %{REQUEST_URI} ^/\\.well-known/ [NC]"
    print "    RewriteRule ^ - [S=1]"
    print "    RewriteCond %{REQUEST_URI} (^|/)\\."
    print "    RewriteRule ^ - [F,L]"
    done=1
    next
}
{ print }
' "$OUT/htdocs/.htaccess" > "$OUT/htdocs/.htaccess.tmp"
mv "$OUT/htdocs/.htaccess.tmp" "$OUT/htdocs/.htaccess"
if ! grep -q "paksa HTTPS" "$OUT/htdocs/.htaccess"; then
    echo "GAGAL: aturan paksa HTTPS tidak berhasil disisipkan ke htdocs/.htaccess." >&2
    exit 1
fi
if ! grep -q "blokir akses publik ke dotfile" "$OUT/htdocs/.htaccess"; then
    echo "GAGAL: aturan blokir dotfile tidak berhasil disisipkan ke htdocs/.htaccess." >&2
    exit 1
fi

if [ "$LAYOUT" = "fallback" ]; then
    echo "==> Layout fallback: app core di htdocs/app-core/"
    mkdir -p "$OUT/htdocs/app-core"
    for d in app bootstrap config database resources routes storage vendor artisan composer.json composer.lock; do
        [ -e "$OUT/$d" ] && mv "$OUT/$d" "$OUT/htdocs/app-core/$d"
    done
    cat > "$OUT/htdocs/app-core/.htaccess" <<'EOF'
Require all denied
EOF
    # index.php: __DIR__.'/../xxx' -> __DIR__.'/app-core/xxx'
    sed -i "s#__DIR__\.'/\.\./#__DIR__.'/app-core/#g" "$OUT/htdocs/index.php"
else
    echo "==> Layout sibling: app core tetap di root bundle (sejajar htdocs/)"
fi

echo "==> Pastikan .env TIDAK ikut ke bundle"
if find "$OUT" -maxdepth 3 -name '.env' | grep -q .; then
    echo "GAGAL: ada .env di dalam bundle, batalkan deploy." >&2
    exit 1
fi

echo "==> Cek file PHP >1MB (InfinityFree menolak upload file sebesar ini)"
BIG="$(find "$OUT" -name '*.php' -size +1M)"
if [ -n "$BIG" ]; then
    echo "GAGAL: file PHP >1MB ditemukan:" >&2
    while IFS= read -r f; do
        printf '  %s (%s)\n' "$f" "$(du -h "$f" | cut -f1)" >&2
    done <<< "$BIG"
    exit 1
fi

echo "==> Selesai. Bundle siap di: $OUT"
echo "    - $OUT/htdocs/           -> upload ke htdocs/ InfinityFree"
if [ "$LAYOUT" != "fallback" ]; then
    echo "    - $OUT/{app,bootstrap,...} -> upload ke root akun InfinityFree (SATU TINGKAT DI ATAS htdocs/)"
fi
echo "    - .env staging DIBUAT MANUAL di server (File Manager), TIDAK ada di bundle ini."
