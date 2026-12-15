# AGENTS.md — SIM Casting JBTB (Root)

> Konteks bisnis & requirement lengkap ada di `docs/AGENTS.md`. File ini berisi konvensi kerja yang selalu berlaku di sesi coding.

## Cara Kerja Coding

Setiap sesi coding **wajib** pakai dua skill ini:

- **`/ponytail`** — enforces the laziest solution that works: stdlib first, native platform features over deps, shortest diff. Hapus sebelum tambah.
- **`/caveman`** — terse prose. Jawaban pendek, no essays.

Keduanya aktif otomatis lewat hook `SessionStart` & `UserPromptSubmit`. Kalau belum aktif, panggil manual di awal sesi.

## Konvensi Singkat

- Dev server: **wajib port 9999** (`php artisan serve --port=9999`), dilarang pakai port 8000 (dicadangkan untuk project lain).
- Update `docs/DEV-NOTES.md` tiap sesi kerja modul (bukan hanya task besar).
- Perubahan scope/requirement → eskalasi ke Fakrul dulu, jangan langsung koding.
- Subagent WAJIB untuk modul auth/RBAC, pembayaran/honor, kontrak/TTD, atau lintas >3 file. Langsung untuk view/Blade/CSS/bug kecil 1-2 file.
- Hati-hati `<x-component>` di dalam komentar CSS/Blade — Blade ikut parse-nya dan bisa bikin unclosed `if`.

## Dokumen Kunci

| File | Isi |
|---|---|
| `docs/SYSTEM-ARCHITECTURE.md` | Master Arsitektur resmi: HLD, LLD, 5-Role RBAC, 11 Core Tables, Scope Boundary |
| `docs/AGENTS.md` | Konteks bisnis penuh, aktor, alur, backlog |
| `docs/PRD-LITE.md` | MVP distilasi — cek ini sebelum tambah fitur |
| `docs/DATABASE-SCHEMA.md` | Blueprint 17 tabel |
| `docs/DEV-NOTES.md` | Log sesi dev (update tiap sesi) |
| `docs/SPEC.md` | Template spec per modul aktif |
| `docs/UI-GUIDELINES.md` | Design system, warna, behavior rules |
| `docs/SECURITY-CHECKLIST.md` | Checklist keamanan — cek tiap sprint |
| `docs/BIMBINGAN-2026-09-19.md` | Catatan mentah revisi bimbingan dospem 19 Sept — belum jadi task SPEC, masih dikumpulkan |


## Aturan Copy UI

- Dilarang memakai em dash di semua teks UI. Pakai koma atau titik.
- Bahasa santai dan umum, jangan kaku, jangan terlalu spesifik.
- Istilah yang dipakai: extras, figuran, talent. Boleh campur.
- Statistik yang tampil ke publik wajib dari query database, dilarang hardcode.
- Pesan error validasi wajib Bahasa Indonesia yang manusiawi, jangan tampilkan key mentah seperti validation.required.

## Aturan Motion UI

- Sebut nama gerakannya di prompt dan kode, jangan cuma "animate it".
- Stagger: jeda 30-50ms antar item daftar (lowongan, akun) supaya mengalir.
- Morph: satu elemen berubah jadi state berikutnya (tombol submit ke loading ke sukses).
- Rolling numbers: digit statistik bergulir ke nilai baru, bukan langsung ganti.
- Layout animation: item geser ke posisi baru, jangan loncat.
- Exit animation: elemen keluar juga dianimasi, lebih cepat dari masuk.
- Shared element dan spring: hanya kalau ringan di web, jangan sampai jank di HP kelas bawah.
- Durasi 150-250ms untuk kebanyakan UI, ease-out untuk elemen masuk.
- Reduced motion wajib dihormati: gerakan besar diganti fade kalau setting itu aktif.
- Jangan tambah library animasi baru tanpa persetujuan, pakai CSS dan JS yang sudah ada.

## graphify

This project has a knowledge graph at graphify-out/ with god nodes, community structure, and cross-file relationships.

When the user types `/graphify`, use the installed graphify skill or instructions before doing anything else.

Rules:
- When graphify-out/graph.json exists, use the graph before your first grep, search or source-file read for a codebase question, and put this rule in every subagent prompt that explores code. For a precise structural lookup, run a terse `file:line` command — `graphify def NAME`, `graphify callers NAME` / `graphify callees NAME` (add `--depth 3` for callers of callers), `graphify chain FROM TO`, `graphify importers FILE`, `graphify tests NAME`, or `graphify outline FILE`; `callers` already cross-checks with rg, so do not grep again to confirm. Use `graphify query "<question>"` for a broad question about how a feature spans files. Read raw files only for the lines these commands point to. Use `graphify path "<A>" "<B>"` for relationships and `graphify explain "<concept>"` for focused concepts. When the answer is under a Markdown heading, `graphify section "<heading>"` prints that section's text, so the .md need not be opened. These return a scoped subgraph, usually much smaller than GRAPH_REPORT.md or raw grep output.
- Dirty graphify-out/ files are expected after hooks or incremental updates; dirty graph files are not a reason to skip graphify. Only skip graphify if the task is about stale or incorrect graph output, or the user explicitly says not to use it.
- If graphify-out/wiki/index.md exists, use it for broad navigation instead of raw source browsing.
- Read graphify-out/GRAPH_REPORT.md only for broad architecture review or when query/path/explain do not surface enough context.
- After modifying code, run `graphify update .` to keep the graph current (AST-only, no API cost).
- A committed graphify-out/graph.json is rewritten whole on every build, so a large diff to it in a pull request is expected. Do not flag it as churn or suggest skipping the graph rebuild or its hooks.
