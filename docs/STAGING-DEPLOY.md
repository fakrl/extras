# Staging InfinityFree — Runbook (Bagian DB)

> Staging gratis buat kelompok buka app tanpa ngrok. BUKAN CI/CD penuh, BUKAN produksi. Data dummy saja, selalu.

## 1. Build & deploy

1. Jalankan workflow **Deploy Staging (InfinityFree)** manual (`workflow_dispatch`) dari tab Actions — tidak pernah jalan otomatis.
2. Workflow menjalankan `scripts/build-staging.sh` lalu upload lewat FTP (secret `FTP_HOST`/`FTP_USERNAME`/`FTP_PASSWORD` di GitHub Actions, bukan di repo).
3. Layout bundle (pilih lewat input `layout` saat trigger):
   - **`fallback`** (default, 1 Des 2026 — `sibling` terbukti lokasi yang salah untuk hosting ini, lihat §3.4): semua kode core masuk `htdocs/app-core/` + `.htaccess` (`Require all denied`), `index.php` disesuaikan.
   - **`sibling`**: isi `public/` → `htdocs/`; sisanya (`app`, `bootstrap`, `config`, `database`, `resources`, `routes`, `storage`, `vendor`) → root akun InfinityFree, satu tingkat di atas `htdocs/`. **JANGAN PAKAI** — sudah dikonfirmasi salah lokasi untuk akun InfinityFree ini.
   - Workflow GitHub Actions selalu reset input `layout` ke default tiap kali pop-up "Run workflow" dibuka (perilaku GitHub, bukan bug kita) — makanya default yang aman HARUS `fallback`, supaya trigger ceroboh/lupa isi input tidak berakhir pakai layout yang salah.
4. `.env` staging **dibuat manual di File Manager server**, tidak pernah lewat git/bundle/Action. `APP_KEY` staging **harus beda** dari produksi (`php artisan key:generate --show` lokal, tempel manual).

### 1.1 Trim bundle (29 Nov 2026 — hemat jumlah file/inode InfinityFree)

Selain `tests/`, `.github/`, `storage/` (sudah ada sebelumnya), skrip sekarang juga buang:
- Top-level non-runtime: `whatsapp-service/`, `ct-screenshots/`, `docs/`, `README.md`, `.claude/`, `.impeccable/`, `AGENTS.md`, `skills-lock.json`.
- Di `vendor/`: direktori `tests`/`Tests`/`docs`/`doc`/`examples`/`.github` di tiap paket + file `*.md`/`phpunit.xml*`/`.gitattributes`/`.gitignore`/`CHANGELOG*`/`LICENSE*`. Tidak ada yang dibutuhkan saat runtime (composer autoload tidak pernah load file-file ini).

Hasil lokal (29 Nov 2026): **9.163 → 8.712 file** (−451), **87 MB → 68 MB**. Diverifikasi dari bundle trimmed: `composer dump-autoload`, `php artisan about`, `php artisan route:list` (201 route) jalan bersih tanpa error, pakai `.env` dummy terpisah (SQLite in-memory, `STAGING_NO_SYMLINK=false` — lihat §1.2 soal kenapa bukan `true`).

### 1.2 BUG DITEMUKAN & DIPERBAIKI (29 Nov 2026) — `STAGING_NO_SYMLINK=true` crash total

Saat verifikasi trim di atas, `STAGING_NO_SYMLINK=true` (nilai yang justru direkomendasikan §2 buat staging beneran) bikin **`composer dump-autoload`/setiap request HTTP crash total**:

```
The [public] disk conflicts with the [local] disk at [/storage]. Each served disk must have a unique URL.
```

Penyebab: disk `local` di `config/filesystems.php` sudah `'serve' => true` **tanpa syarat** (tanpa `'url'` eksplisit → default URI `/storage`), sementara disk `public` juga diset `'url' => APP_URL.'/storage'`. Kalau `STAGING_NO_SYMLINK=true` membuat disk `public` ikut `'serve' => true`, dua disk berebut URI `/storage` yang sama → `FilesystemServiceProvider::serveFiles()` lempar exception saat boot (bukan cuma warning, request apa pun langsung 500).

**Fix**: disk `local` sekarang `'serve' => ! env('STAGING_NO_SYMLINK', false)` — mati PERSIS pas disk `public` ikut serve (satu-satunya skenario bentrok), tetap `true` tanpa env (perilaku produksi/dev tidak berubah). Aman dimatikan karena nol kode app yang pernah memanggil `Storage::disk('local')->url()`/`temporaryUrl()` (digrep) — semua akses ke disk `local` lewat controller `->response()`/`->download()` langsung, bukan via route `/storage/{path}` ini.

Dibuktikan (test otomatis `tests/Feature/StagingStorageServeTest.php`, 4 test/11 assertion, semua lulus, plus reproduksi manual lewat `php artisan serve --port=9999`):
- Tanpa env: disk `local` tetap satu-satunya yang serve di `/storage` (`storage.local`), disk `public` tidak — identik perilaku lama.
- `STAGING_NO_SYMLINK=true`: `route:list` nol URI ganda, cuma `storage.public` terdaftar, `storage.local` tidak ada sama sekali.
- File di disk `public` (poster) terlayani 200 lewat `/storage/{path}` persis seperti sebelumnya, `Storage::url($poster_path)` tetap menghasilkan `/storage/{path}` yang benar-benar bisa diakses.
- File di `storage/app/private` (disk `local`) **tidak terjangkau** lewat `/storage/{path}` (bukan 200, bukan bocor isi file) karena rutenya memang tidak terdaftar di skenario ini.

**Jangan deploy ke staging dengan `STAGING_NO_SYMLINK=true` versi config lama** (sebelum commit ini) — situs akan 500 total.

### 1.3 Banner staging dihapus (29 Nov 2026)

Partial `resources/views/partials/staging-banner.blade.php` (DB.3, "STAGING — data dummy") dan ketiga `@include`-nya (`layouts/app.blade.php`, `layouts/auth.blade.php`, `welcome.blade.php`) **dihapus atas permintaan Fakrul**, bukan bug. Env `STAGING_*` lain (photo cap, video disable, WA disable, no-symlink) tetap jalan seperti biasa — ini murni soal elemen UI banner.

**Efek samping positif ditemukan belakangan (1 Des 2026)**: penghapusan ini TERNYATA juga memperbaiki bug "dua kartu muncul berdampingan" di semua halaman error (401/403/404/405/419/429/500/503, semua extend `errors.layout` → `layouts.auth`). Penyebab: `<body style="display:flex">` di `layouts/auth.blade.php` tidak set `flex-direction:column`, jadi default `row` — dulu banner `<div>` (sibling langsung sebelum `<main class="auth-card">`) tampil BERSEBELAHAN dengan kartu, bukan di atasnya. Cuma kelihatan saat `APP_ENV=staging` (banner-nya `@if (app()->environment('staging'))`), makanya lolos dari testing lokal/produksi. Tidak perlu fix kode tambahan — sudah hilang sejak commit `de0323f`. Regresi dijaga `tests/Feature/ErrorPagesIndonesiaTest.php::test_halaman_error_cuma_satu_kartu_saat_staging` (assert `<main class="auth-card">` adalah child pertama `<body>`, dites dengan environment di-set ke staging).

### 1.4 Blokir dotfile publik di `htdocs/` (29 Nov 2026 — insiden nyata)

**Ditemukan live**: `/.ftp-deploy-sync-state.json` (2,3 MB, daftar lengkap semua path hasil deploy FTP-Deploy-Action) bisa diunduh publik HTTP 200 dari situs staging. Ini file state internal action, bukan bikinan kita, tapi ter-upload ke `htdocs/` web root karena FTP-Deploy-Action menaruhnya di direktori yang sama yang di-sync.

**Fix** (`scripts/build-staging.sh`, hanya `.htaccess` DI DALAM BUNDLE — `public/.htaccess` repo tidak disentuh, jadi dev/produksi tidak berubah sama sekali): setelah `htdocs/` disusun, skrip menyisipkan aturan mod_rewrite ke `htdocs/.htaccess` hasil build, tepat setelah `RewriteEngine On`:

```apache
RewriteCond %{REQUEST_URI} ^/\.well-known/ [NC]
RewriteRule ^ - [S=1]
RewriteCond %{REQUEST_URI} (^|/)\.
RewriteRule ^ - [F,L]
```

Logikanya: blokir (403) path mana pun yang segmen awalnya titik (`.ftp-deploy-sync-state.json`, `.env`, `.htaccess`, `.git*`, dll), KECUALI `/.well-known/` (buat ACME/Let's Encrypt). `index.php`, `manifest.webmanifest`, `favicon.ico`, dan aset lain aman karena titiknya ada di TENGAH nama file (ekstensi), bukan di awal segmen path, jadi regex `(^|/)\.` tidak match.

**Dibuktikan nyata** (bukan cuma baca regex) — bundle hasil `build-staging.sh` dijalankan di Apache 2.4.66 lokal (bukan `php artisan serve`, supaya `.htaccess`/`mod_rewrite` beneran diuji seperti di InfinityFree yang juga Apache):
- `/.ftp-deploy-sync-state.json` → **403** ✓
- `/.env` (simulasi) → **403** ✓
- `/.htaccess` sendiri → **403** ✓ (bonus, konsisten)
- `/.well-known/acme-challenge/test-token` → **200**, isi terbaca ✓
- `/index.php` → **200** ✓
- `/manifest.webmanifest` → **200** ✓
- `/favicon.ico` → **200** ✓
- `/robots.txt` → **200** ✓
- `/images/brand/apple-touch-icon-180.png` → **200** ✓

### 1.5 Paksa HTTPS (1 Des 2026)

`http://sicasti.site` kebuka tanpa redirect ke HTTPS. Rule baru di `htdocs/.htaccess` hasil bundle (urutan: paling awal, sebelum rule dotfile-block §1.4):

```apache
RewriteCond %{HTTPS} off
RewriteCond %{HTTP:X-Forwarded-Proto} !https
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

`%{HTTPS}` dicek di koneksi fisik ke Apache (bisa `off` meski klien asalnya HTTPS, kalau SSL di-terminate di layer proxy/edge lalu diteruskan plain HTTP ke backend); `X-Forwarded-Proto` dicek sebagai sinyal kedua dari proxy — kalau proxy sudah bilang asalnya `https`, kondisi kedua gagal dan **tidak redirect lagi** (cegah redirect loop). Dua `RewriteCond` ber-AND (tanpa `[OR]`), jadi redirect cuma terjadi kalau DUA-DUANYA mengindikasikan non-HTTPS.

**Dibuktikan nyata** (Apache 2.4.66 lokal, bundle hasil build):
- HTTP polos → **301** ke `https://...` ✓
- HTTP + header `X-Forwarded-Proto: https` (simulasi di belakang proxy) → **200, tidak redirect** (nol loop) ✓
- Dotfile-block (§1.4) tetap **403** ✓, `.well-known/` tetap **200** ✓, aset/manifest/favicon tetap **200** ✓ — rule baru tidak merusak rule lama.

## 2. Nilai `.env` staging yang dipakai

```
APP_ENV=staging
APP_DEBUG=false
APP_URL=https://ujikom-fakhrul.site.je
APP_KEY=<generate baru, beda dari produksi>

DB_CONNECTION=mysql
DB_HOST=<isi dari panel InfinityFree>
DB_PORT=3306
DB_DATABASE=<isi dari panel>
DB_USERNAME=<isi dari panel>
DB_PASSWORD=<isi dari panel>

QUEUE_CONNECTION=sync
MAIL_MAILER=log
WHATSAPP_ENABLED=false

SESSION_DRIVER=file
CACHE_STORE=file

STAGING_NO_SYMLINK=true
STAGING_PHOTO_MAX_KB=2048
STAGING_VIDEO_UPLOAD_ENABLED=false

GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
```

Alasan keputusan:
- **`SESSION_DRIVER=file` + `CACHE_STORE=file`** (bukan `database`): server tidak menerima koneksi DB dari luar (lihat §3) dan tiap request bikin write sesi/cache — pakai `file` menghindari dependency tabel `sessions`/`cache` yang harus ikut proses dump/impor manual, dan menghindari beban tulis DB tiap request di shared hosting. Tidak butuh kode tambahan, cuma nilai env.
- **`GOOGLE_CLIENT_ID` kosong**: `GoogleController::aktif()` sudah `return filled(config('services.google.client_id'))` — tombol Google otomatis hilang, tidak perlu flag baru.
- **`WHATSAPP_ENABLED=false`**: flag baru (`config('services.whatsapp.enabled')`, default `true` di produksi) — `WhatsAppService::kirim()` log-only, tidak pernah panggil Node service yang memang tidak ada di staging.
- **`STAGING_NO_SYMLINK=true`**: mengaktifkan `'serve' => true` di disk `public` (`config/filesystems.php`) — fitur bawaan Laravel (route `/storage/{path}` baca langsung dari disk), bukan kode custom. `storage:link` TIDAK PERNAH dijalankan di server ini (symlink di-disable InfinityFree).
- **`STAGING_PHOTO_MAX_KB=2048`**: dipakai di `ProfileController` (foto profil + foto tambahan) dan `AttendanceSelfieController` (selfie absensi). Default tanpa env = `5120` (perilaku produksi tidak berubah).
- **`STAGING_VIDEO_UPLOAD_ENABLED=false`**: `ProfileController::uploadVideo()`/`uploadVideoJson()` balas 403 kalau false. Default tanpa env = `true` (fitur tetap ada di produksi). **UI tombol upload video TIDAK disembunyikan** — kalau dicoba di staging, hasilnya 403, cukup buat staging (bukan UX akhir).

## 3. Migrasi DB — WAJIB manual, bukan lewat web

Server InfinityFree **tidak menerima koneksi MySQL dari luar** (tidak bisa `php artisan migrate` dari laptop ke DB server). Alur:

1. Migrasi + seed demo **lokal** ke MySQL lokal: `php artisan migrate:fresh --seed` (pakai seeder demo yang sudah ada, data dummy saja — JANGAN seed data KTP/rekening asli).
2. `mysqldump` hasil lokal itu: `mysqldump -u root -p nama_db_lokal > staging-dump.sql`.
3. Buka phpMyAdmin di panel InfinityFree → buat database → Import → upload `staging-dump.sql`.
4. Tidak ada route/endpoint web yang menjalankan migrate di server mana pun — ini dilarang keras (celah keamanan serius, unauthenticated remote code execution kalau sampai lupa diproteksi).

### 3.1 Dump & impor (dikerjakan 28 Nov 2026, hasil untuk Fakrul)

Dikerjakan di database **lokal terpisah** (`sicasti_staging_dump`, BUKAN DB dev `jbtb` sehari-hari), supaya tidak mencampur data kerja dengan data demo:

1. `CREATE DATABASE sicasti_staging_dump` kosong di MySQL lokal.
2. Migrate + seed dengan **`APP_KEY` dan `NIK_HASH_KEY` yang SAMA PERSIS** dengan yang akan dipakai di `.env` server (override lewat env proses, bukan file — `.env` lokal asli tidak pernah diubah):
   ```
   DB_DATABASE=sicasti_staging_dump APP_KEY=<key staging> NIK_HASH_KEY=<key staging> \
     php artisan migrate --force
   DB_DATABASE=sicasti_staging_dump APP_KEY=<key staging> NIK_HASH_KEY=<key staging> \
     php artisan db:seed --class=DemoLengkapSeeder --force
   ```
   **PENTING — alasan wajib pakai key yang sama:** `ExtrasProfile.nik`/`nama_asli`/`rekening` adalah cast `encrypted` (pakai `APP_KEY`), dan `nik_hash` adalah HMAC pakai `NIK_HASH_KEY` (`config/app.php:123`, lihat `SECURITY-CHECKLIST.md` poin 5). Kalau dump dibuat dengan key lokal lalu diimpor ke server yang `.env`-nya pakai key staging berbeda, ketiga kolom itu **tidak bisa didekripsi** (`DecryptException` saat dibuka di server) dan validasi duplikat NIK (RF-04) ikut rusak karena `nik_hash` dihitung dengan key yang beda. Seeder dummy resmi: `docs/AKUN-DEMO.md` (gitignored).
3. Verifikasi SEBELUM dump final: baca beberapa baris `ExtrasProfile` pakai key staging yang sama, pastikan nol `DecryptException` dan `nik_hash` cocok dengan `hash_hmac('sha256', $nik_digits, $NIK_HASH_KEY)` hasil dekripsi. (Dilakukan 28 Nov 2026: 5 sampel, semua cocok.)
4. Dump kompatibel phpMyAdmin:
   ```
   mysqldump -u root --single-transaction --no-tablespaces --default-character-set=utf8mb4 \
     --skip-add-locks --skip-comments --routines=false --triggers=false --no-create-db \
     sicasti_staging_dump > sicasti-staging-dump.sql
   ```
   Tanpa `CREATE DATABASE`/`USE` (nama DB di server InfinityFree beda, dibuat manual dulu di phpMyAdmin). Hasil: 32 `CREATE TABLE`, ~180 KB — jauh di bawah limit mana pun, tidak perlu dipecah/di-gzip. Tabel `sessions`/`cache`/`cache_locks`/`jobs`/`job_batches`/`failed_jobs` dicek kosong (0 baris) sebelum dump — tidak ada data sesi/cache lokal yang ikut.
5. Database lokal sementara **dihapus** setelah dump diverifikasi ada `CREATE TABLE` utuh untuk semua tabel migrasi + `INSERT` seeder.
6. Impor di server: phpMyAdmin → database staging (dibuat manual sesuai nama di panel) → tab Import → upload file dump.
7. **Lingkup APP_KEY/NIK_HASH_KEY lainnya** (dicek 28 Nov 2026): cuma `ExtrasProfile` yang punya cast `encrypted`/HMAC di seluruh `app/Models/` — tidak ada model lain, tidak ada pemakaian `Crypt::`/`encrypt()`/`decrypt()` manual di `app/`. `Hash::make()` di seeder (password login) pakai bcrypt, independen dari `APP_KEY`, aman dipindah key apa pun.

**Catatan isi data demo** (relevan buat keputusan privasi/identitas sebelum dipakai publik):
- Seeder pakai **nama selebriti asli** sebagai `nama_asli` extras (mis. "Tom Holland", "Zendaya", "Jackie Chan") — ini SENGAJA (lihat `docs/AKUN-DEMO.md`), dipasangkan dengan NIK dummy (`3276...`) dan nomor rekening dummy, BUKAN data orang sungguhan yang di-scrape.
- ~~Tidak ada foto orang sungguhan~~ — **KOREKSI 30 Nov 2026, lihat §3.2**: klaim ini SALAH, sejumlah file di `storage/app/private/demo/foto/` ternyata foto kamera asli (EXIF Canon/Nikon/Adobe Lightroom), bukan `pravatar.cc`. Sudah diganti total jadi avatar netral (inisial+warna, GD), lihat §3.2.
- Akun login demo (password semua **`password`**, lihat `docs/AKUN-DEMO.md` lengkap): `owner_jbtb` (Super Admin), `admin_rina`/`admin_yoga`/`admin_lestari`/`admin_hendra` (Admin, `admin_hendra` nonaktif), `korlap_bambang`/`korlap_dedi` (Korlap), `client_andini`/`client_rudy`/`client_maya` (Client), + 24 akun Extras (username nama karakter, mis. `spiderman`, `goyounjung`).

### 3.2 Perbaikan v2 (30 Nov 2026) — kategori, foto asli, re-dump

Tiga temuan dari verifikasi staging live, diperbaiki sekaligus di dump v2:

**(1) Kategori/tag kosong di server.** Seed awal cuma menjalankan `php artisan db:seed --class=DemoLengkapSeeder`, melewatkan `ExtrasCategorySeeder` yang didaftarkan di `DatabaseSeeder` (`$this->call([ExtrasCategorySeeder::class, DemoLengkapSeeder::class])`). Akibatnya `extras_categories`, `extras_category_extras_profile`, `casting_project_class_extras_category` kosong total — filter kategori publik di landing Extras tidak punya opsi. **Fix: pakai `php artisan db:seed` TANPA `--class`** (jalankan `DatabaseSeeder` penuh), bukan `--class=DemoLengkapSeeder` saja.

Perbandingan jumlah baris SEMUA tabel, seed-lama vs seed-lengkap (diverifikasi 30 Nov 2026, dua DB lokal terpisah, migrasi+key identik):

| Tabel | Seed lama (`--class=DemoLengkapSeeder`) | Seed lengkap (`db:seed`) | Selisih |
|---|---:|---:|---:|
| `extras_categories` | 0 | 28 | +28 |
| `extras_category_extras_profile` | 0 | 72 | +72 |
| `casting_project_class_extras_category` | 0 | 22 | +22 |
| *(29 tabel lain)* | identik | identik | 0 |

28 kategori = 5 grup (`ExtrasCategory::GRUP`): Usia tampilan (6), Tampilan/Look (7, privat), Warna kulit (4, privat), Tipe (6), Kemampuan (5). Grup privat (`GRUP_PRIVAT`: Tampilan/Look, Warna kulit) sengaja tidak tampil di filter publik — publik cuma lihat Usia tampilan/Tipe/Kemampuan, sesuai desain `D22`.

Verifikasi "tiap extras demo punya kategori publik": **23 dari 24 akun Extras punya ≥1 kategori publik** setelah seed lengkap. Satu pengecualian: `ghost01` — SENGAJA kosong (akun "mangkrak" buat tes fitur Prune profil-tidak-lengkap, lihat `docs/AKUN-DEMO.md` baris 22), bukan bug.

**(2) Foto demo diganti total jadi avatar netral.** Ditemukan: banyak file di `demo/foto/*.jpg` ternyata foto kamera asli sungguhan (bukan `pravatar.cc` seperti diklaim sebelumnya) — EXIF mengandung model kamera asli (Canon EOS 40D/5D Mark II/5D Mark IV/RP, Nikon D5/D70/D750) dan software edit foto asli (Adobe Photoshop/Lightroom, digiKam, Picasa, GIMP), plus pasangan file duplikat byte-identik dengan nama Indonesia lama (`pak_harto.jpg`, `sari_mei.jpg`, dst — sisa dari sebelum username di-rebrand ke nama selebriti, masih ada di disk tapi TIDAK dirujuk DB manapun, jadi tidak ikut ter-zip). ~17 file terkonfirmasi via EXIF, ~8 file lagi sangat mungkin (dimensi jauh di atas ukuran avatar wajar, EXIF terhapus).

**Fix**: SEMUA 110 path `demo/foto/*.jpg` yang dirujuk DB (22 foto utama + 88 foto tambahan slot 1-4) ditimpa dengan avatar sintetis buatan sendiri (GD: latar warna solid per-hash-username + siluet kepala gelap + 2 huruf inisial, bukan turunan dari foto apa pun) — nol foto manusia asli. Ukuran tiap file 3-8 KB (jauh di bawah batas 200 KB). File `absensi/{id}/demo-selfie.*` ikut otomatis jadi avatar netral karena `DemoLengkapSeeder::selfie()` menyalin isi `foto_profil_path` SAAT SEED — begitu foto utama diganti lalu di-seed ulang, selfie ikut berubah tanpa perlu disentuh manual.

Total ukuran 186 file yang dirujuk DB: **56,86 MB → 0,65 MB** (foto asli tadi 3-5 MB per file adalah penyumbang ukuran terbesar). Paket baru: `C:\Users\fahru\Downloads\sicasti-staging-foto-v2-01.zip` (satu file saja, 0,38 MB terkompresi — di bawah batas 9 MB, tidak perlu dipecah). **7 zip lama (`sicasti-staging-foto-01..07.zip`) yang berisi foto asli SUDAH DIHAPUS dari Downloads.**

**(3) Dump v2.** `C:\Users\fahru\Downloads\sicasti-staging-dump-v2.sql` — di-generate dari database lokal yang di-seed PENUH (`db:seed`, bukan `--class`) + foto sudah netral, pakai `APP_KEY`/`NIK_HASH_KEY` staging yang sama (dibaca dari `sicasti-staging.env.template` yang sudah Fakrul isi, nilainya tidak pernah ditulis ulang di chat/repo). Tambahan `--add-drop-table` di `mysqldump` → tiap `CREATE TABLE` didahului `DROP TABLE IF EXISTS` (32/32), aman diimpor ulang ke database staging yang sudah pernah diisi tanpa perlu hapus manual dulu. Dekripsi `nik`/`nama_asli`/`rekening` + `nik_hash` diverifikasi ulang (5 sampel, semua cocok). `sessions`/`cache`/`jobs` dkk tetap kosong (nol baris data sesi lokal ikut).

**Dump v1 lama (`sicasti-staging-dump.sql`) TIDAK dihapus** (tidak diminta), tapi sudah **USANG** (tidak ada kategori) — pakai **v2**, bukan v1, untuk impor ke server.

### 3.3 Fix akun demo kena gerbang consent privasi (1 Des 2026)

**Bug ditemukan saat verifikasi perf foto**: `DemoSeederTest` (login 1 akun per role) gagal khusus untuk akun Extras — dapat 302, bukan 200. Penyebab: `DemoLengkapSeeder::akun()` tidak pernah mengisi `privasi_disetujui_at`, jadi middleware `CekPersetujuanPrivasi` (DA.2) men-redirect SEMUA 23 akun Extras demo ke halaman `/privasi/consent` setiap login — termasuk saat smoke test DB.4 ("login 5 role") di situs live.

**Fix**: `akun()` sekarang mengisi `privasi_disetujui_at` untuk role `extras` (bisa dioverride via parameter `$extra` kalau sengaja mau tes gerbang consent). Alur registrasi mandiri/Google/manual-admin **tidak disentuh** — tetap ter-gate normal (`PrivasiConsentTest` 9/9 tetap pass).

**Dump v2 di-regenerate ulang** (`sicasti-staging-dump-v2.sql`, overwrite file sebelumnya) supaya 23 akun Extras di dalamnya sudah pra-setuju privasi — kalau pakai dump v2 yang lama (sebelum fix ini), smoke test login Extras akan tetap nyangkut di halaman consent. Dekripsi `nik`/`nama_asli`/`rekening` diverifikasi ulang, tetap cocok.

### 3.4 Default layout workflow diganti ke `fallback` (1 Des 2026)

`sibling` **dikonfirmasi lokasi yang salah** untuk akun InfinityFree ini (sebelumnya ditandai "belum diverifikasi" di §1 — sekarang sudah dicek dan hasilnya negatif). Pop-up "Run workflow" GitHub Actions **selalu reset input ke nilai default** tiap kali dibuka, jadi kalau default tetap `sibling`, orang yang trigger tanpa sadar ganti input bisa deploy ke lokasi yang salah tanpa sadar.

**Fix**: `.github/workflows/deploy-staging.yml` input `layout` default diganti `sibling` → `fallback`. `scripts/build-staging.sh` sendiri (`STAGING_LAYOUT:-sibling`) **belum ikut diubah** — kalau skrip dijalankan manual/lokal tanpa `STAGING_LAYOUT` di-set, defaultnya masih `sibling`, beda dari workflow. Perlu diselaraskan juga kalau mau konsisten (belum diminta, catat di sini biar tidak kelewat).

## 4. Yang diterima apa adanya (batasan hosting, bukan bug)

- **Tidak ada cron**: 5 jadwal di `routes/console.php` tidak pernah jalan di InfinityFree. Tidak dibuatkan endpoint web pemicu (itu sendiri celah keamanan).
- **`queue:work`/`schedule:run`/`schedule:work` JANGAN PERNAH dijalankan di server ini** — `sleep()` ada di `disable_functions`, worker/scheduler akan fatal. `QUEUE_CONNECTION=sync` sudah cukup (job jalan inline).
- **Challenge bot InfinityFree** (`?i=1` redirect + cookie JS di kunjungan pertama): browser normal lolos otomatis. `curl`/health-check HTTP polos dan Playwright headless yang tidak jalankan JS **tidak bisa dipakai** buat verifikasi otomatis di domain ini — jangan bikin step CI yang mengandalkan itu.
- **Service worker (`public/sw.js`)**: precache path semua relatif (`/manifest.webmanifest`, `/favicon.ico`, ikon) — tidak ada asumsi protokol/host, harusnya aman di subdomain HTTPS InfinityFree. **Belum diverifikasi langsung**: apakah challenge bot `?i=1` ikut mencegat fetch `cache.addAll()` saat install SW pertama kali (kemungkinan tidak, karena SW register terjadi setelah halaman utama sudah lolos challenge dan cookie-nya ke-set, tapi ini DUGAAN, bukan hasil tes langsung di domain staging). Catat kalau manual smoke test DB.4 nemu SW gagal install.
- **Disk `local`** (foto absensi, slip gaji, foto profil via `response()`): sudah lewat controller (`Storage::disk('local')->response()`), tidak pernah bergantung symlink — tidak perlu perubahan, tinggal dites manual.

## 5. Utang teknis (dicatat, bukan dibereskan di sini)

- `vite.config.js` + `resources/css/app.css` + `resources/js/app.js` ada, tapi **tidak ada satu pun `@vite(...)` di Blade manapun** (grep seluruh `resources/views`: 0 hit) — `public/build` tidak pernah dipakai runtime sama sekali. **28 Nov 2026**: langkah `npm ci && npm run build` di `scripts/build-staging.sh` DIHAPUS (bukan cuma dicatat) — selain hasilnya mubazir, repo ini tidak punya `package-lock.json` jadi `npm ci` gagal keras dan bikin run deploy pertama gagal total. Build sekarang cuma `composer install --no-dev`. Kalau nanti ada yang benar-benar pasang `@vite` di Blade, tambahkan lagi langkah npm build di skrip — jangan lupa commit `package-lock.json` juga.

## 6. Checklist smoke test manual (DB.4 — dijalankan Antigravity di situs live, bukan di sini)

- [ ] Login sebagai tiap 5 role: Super Admin, Admin, Korlap, Client, Extras.
- [ ] Ganti password paksa (akun baru / `must_change_password`).
- [ ] Extras: upload foto profil (cek batas 2MB benar-benar ditolak di atas itu, diterima di bawah).
- [ ] Extras: coba upload video perkenalan → harus 403 (dimatikan di staging).
- [ ] Extras: upload selfie absensi on-set.
- [ ] Admin: buka lowongan, lihat pendaftar, grade + nego fee.
- [ ] Admin: generate & export PDF (kontrak/slip/invoice — pilih satu yang paling gampang diuji).
- [ ] Admin/Super Admin: export Excel (rekap extras).
- [ ] Halaman landing publik (`/`) + halaman roster/event publik.
- [ ] Akun Extras manual dibuat Admin/Super Admin (Bagian DA) kalau sudah selesai saat smoke test ini jalan.
- [ ] Tombol "Lanjut dengan Google" TIDAK muncul (karena `GOOGLE_CLIENT_ID` kosong).
- [ ] Foto/poster yang pernah diupload tampil normal tanpa symlink (`STAGING_NO_SYMLINK=true`).
- [ ] Catat tiap kegagalan yang disebabkan batasan hosting (bukan bug asli) ke `docs/DEV-NOTES.md`, bukan dibuka sebagai bug ticket.

## 7. Keamanan staging

- Seed demo saja, tanpa KTP/rekening asli — kalau seeder demo pernah diisi data mirip asli, cek ulang sebelum dipakai di sini.
- Repo ini public — sudah di-grep ulang (27 Nov 2026) untuk kredensial FTP/API key/`.env` ter-commit: bersih, tidak ada temuan baru dari pekerjaan Bagian DB ini.
- Beri tahu kelompok: situs ini staging/uji coba, bukan sistem final buat data produksi.
