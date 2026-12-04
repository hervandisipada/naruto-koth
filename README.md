# Naruto Storm Connections - King of the Hill

Aplikasi pendaftaran viewer, panel admin, dan live overlay untuk Naruto x Boruto Ultimate Ninja Storm Connections. Halaman publik dibangun menjadi HTML statis; Netlify Functions menangani request dan autentikasi, sementara Netlify Blobs menyimpan state bersama.

## Langkah deploy ke Netlify melalui GitHub

### 1. Pastikan perubahan ada di GitHub

Pastikan versi terbaru repository sudah di-push ke GitHub. Sebelum commit, periksa `git status` dan jangan commit PIN, secret, `api/config.local.php`, `.netlify/`, atau data pemain. Folder `dist/` adalah hasil build dan memang tidak perlu di-commit.

`state.json` lokal diabaikan dan tidak diterbitkan karena Netlify hanya mem-publish `dist/`. Namun, jika file itu masih tracked oleh Git, file tetap ada di repository dan ikut di-checkout oleh Netlify. Untuk berhenti melacaknya tanpa menghapus salinan lokal, jalankan `git rm --cached state.json`, lalu commit perubahan tersebut.

### 2. Hubungkan repository ke Netlify

1. Masuk atau buat akun di [Netlify](https://app.netlify.com/).
2. Pilih **Add new project / Add new site**, lalu pilih opsi untuk mengimpor project dari Git.
3. Hubungkan akun GitHub jika diminta, lalu pilih repository `hervandisipada/naruto-koth`.
4. Pilih branch yang akan dipakai untuk production (biasanya `main`).
5. Biarkan Netlify membaca `netlify.toml`. Konfigurasi repository ini menggunakan:
   - Build command: `npm run build`
   - Publish directory: `dist`
   - Functions directory: `netlify/functions`
   - Node.js: versi 22
6. Jika Netlify meminta konfirmasi build settings, isi nilai di atas, lalu lanjutkan membuat project.

Netlify akan meng-install dependency dari `package.json`, membangun halaman HTML, lalu menerbitkan Functions. Tidak perlu mengunggah folder `dist/` secara manual.

### 3. Atur PIN dan secret admin

Sebelum atau sesudah deploy pertama, buka pengaturan project/site di Netlify, cari **Environment variables**, lalu tambahkan:

| Nama | Nilai |
| --- | --- |
| `KOTH_ADMIN_PIN` | PIN awal berupa tepat 4 digit angka, misalnya PIN pilihan Anda |
| `KOTH_ADMIN_SESSION_SECRET` | Secret acak minimal 32 karakter |

Untuk membuat secret di PowerShell, jalankan di komputer sendiri:

```powershell
python -c "import secrets; print(secrets.token_urlsafe(32))"
```

Salin hasilnya langsung ke environment variable Netlify. Jangan kirim PIN/secret lewat chat atau commit ke GitHub. Pilih semua deploy context yang akan digunakan (Production dan Deploy Previews bila diperlukan), simpan perubahan, lalu jalankan deploy ulang jika deploy sudah pernah dimulai. PIN juga bisa diganti setelah login lewat tombol **Ubah PIN** di panel admin.

### 4. Jalankan dan pantau deploy

1. Buka tab **Deploys** di Netlify dan tunggu status deploy menjadi **Published**.
2. Jika gagal, buka deploy tersebut dan periksa **Deploy log**. Pastikan build menggunakan Node 22, Python 3 tersedia, dan `npm run build` selesai.
3. URL awal biasanya berbentuk `https://nama-project-anda.netlify.app/`. URL ini menjadi alamat aplikasi.
4. Untuk perubahan selanjutnya, push commit ke branch production yang terhubung; Netlify akan membangun dan deploy otomatis.

Workflow FTP lama sudah dihapus. Tidak perlu membuat GitHub Actions deploy tambahan.

### 5. Verifikasi halaman dan API

Ganti `nama-project-anda` dengan nama situs Netlify Anda, lalu cek:

- `https://nama-project-anda.netlify.app/` — formulir pendaftaran FREE
- `https://nama-project-anda.netlify.app/vip.html` — pendaftaran VIP/SROBOT
- `https://nama-project-anda.netlify.app/admin.html` — panel admin; masuk dengan `KOTH_ADMIN_PIN`
- `https://nama-project-anda.netlify.app/overlay.html` — overlay portrait untuk OBS/TikTok Live Studio
- `https://nama-project-anda.netlify.app/overlay-landscape.html` — overlay landscape; atur Browser Source ke 1280×536
- `https://nama-project-anda.netlify.app/.netlify/functions/state?room=hervandisipada` — harus menampilkan JSON state awal

Untuk XAMPP lokal, gunakan `overlay.php` untuk portrait dan `overlay-landscape.php` untuk landscape.

Setelah itu, lakukan satu pendaftaran uji dengan nama sementara. Pastikan data terlihat di admin dan overlay, lalu hapus data uji dari panel admin. Uji jalur VIP tanpa mengirim pembayaran sungguhan; pendaftaran VIP/SROBOT hanya masuk daftar persetujuan.

### 6. Mulai live

Gunakan URL `/overlay.html` sebagai Browser Source di OBS atau TikTok Live Studio. Bagikan URL root `/` untuk pendaftaran FREE dan `/vip.html` untuk VIP/SROBOT. State tersimpan di Netlify Blobs dan digunakan bersama oleh halaman viewer, admin, dan overlay.

## Data dan batasan

- Penyimpanan Netlify dimulai dengan state kosong. File lokal `state.json` tidak disalin ke deploy.
- Netlify Blobs menggunakan kebijakan *last write wins* untuk beberapa penulisan bersamaan pada key yang sama. Implementasi ini cocok untuk penggunaan live dengan volume rendah; jika banyak viewer/admin melakukan perubahan secara serentak dan kehilangan update tidak dapat diterima, gunakan database transaksional.
- `https://hervandisipada.github.io/naruto-koth/` adalah URL GitHub Pages dan tidak dapat dipakai sebagai alamat Netlify. Netlify memberi URL `*.netlify.app`; domain sendiri dapat dipasang bila Anda memilikinya.
- GitHub Pages hanya dapat menyajikan file statis dan tidak menjalankan Functions atau menyimpan state bersama.

## Memulihkan snapshot database JSON

Panel **Backup & Restore** dapat memulihkan snapshot state JSON ke database yang sedang dipakai. Restore mengganti seluruh state untuk room tersebut, jadi buat backup terlebih dahulu dan pastikan memilih file yang benar. File lama dengan data `solo`/`tim` bersarang akan dinormalisasi saat restore.

Untuk memakai snapshot yang sama di dua tempat:

1. Perbarui kode lokal dan deploy versi terbaru ke Netlify.
2. Di panel lokal (`http://localhost/naruto-koth/admin.php`), login, pilih **Restore Backup**, lalu pilih file JSON.
3. Di panel Netlify (`https://nama-project-anda.netlify.app/admin.html`), login dengan PIN admin yang sudah berlaku, lalu restore file JSON yang sama.
4. Pastikan data pendaftar, arena, dan daftar simpan tampil benar di masing-masing panel. Restore lokal menulis ke MySQL lokal; restore Netlify menulis ke Netlify Blobs.

## Menjalankan lokal (opsional)

Gunakan Node.js, npm, dan Python 3:

```text
npm install
npm run build
npx netlify dev
```

Buka URL lokal yang ditampilkan Netlify CLI. Netlify Dev menyediakan routing Functions dan Blobs untuk pengujian lokal.
