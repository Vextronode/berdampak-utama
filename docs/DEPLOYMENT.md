# Deploy Berdampak Utama (staging/produksi)

Target: **`https://berdampak.widyatama.ac.id`**. Stack memakai Docker dan dijalankan lewat skrip di `deploy/scripts/`, mengikuti pola deploy aplikasi MBKM lain (SIDUTama, SIGAP).

## Ringkasan stack

| Service | Isi | Port host |
|---|---|---|
| `berdampak_app` | Laravel 13 + Apache (PHP 8.4), image `berdampak-app:<tag>` dibangun di server dari source | `127.0.0.1:${BERDAMPAK_HTTP_PORT}` (default **8300**) |
| `berdampak_db` | MySQL 8.4 | tidak dipublikasikan (jaringan internal) |

- Env runtime ada di `deploy/berdampak.env` (template `deploy/berdampak.env.example`) dan `deploy/compose.env` (template `deploy/compose.env.example`). Keduanya **wajib `chmod 600`**, dan skrip menolak jalan bila masih ada placeholder `<...>`.
- Deploy selalu dari **git tag** (`vX.Y.Z`); image diberi tag yang sama. Jangan pernah memakai `latest`.
- Migrasi tidak berjalan otomatis saat container menyala; skrip yang menjalankannya (`setup.sh`, `deploy.sh --migrate`).
- Aplikasi tidak memakai queue dan tidak mengirim email, jadi tidak ada worker atau konfigurasi SMTP.
- Upload CMS disimpan di volume `app_storage` (`storage/app`), database di volume `mysql_data`.

### Proxy tim di host

Satu-satunya port host adalah `127.0.0.1:<BERDAMPAK_HTTP_PORT>`. Reverse proxy server (proxy tim) mengakhiri HTTPS dan harus meneruskan header `Host` asli, mengirim `X-Forwarded-Proto: https` dan `X-Forwarded-For`, serta mengizinkan body minimal **64 MB** (sama dengan `post_max_size` PHP; satu simpan proyek bisa memuat 10 foto galeri ditambah thumbnail dan foto tim). Contoh Nginx di host:

```nginx
location / {
    proxy_pass http://127.0.0.1:8300;
    proxy_set_header Host $host;
    proxy_set_header X-Forwarded-Proto https;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_read_timeout 120s;
    client_max_body_size 64m;
}
```

Laravel mempercayai proxy di loopback dan jaringan privat (`trustProxies` di `bootstrap/app.php`), jadi proxy di host yang sama otomatis dikenali: cookie sesi diberi flag `Secure` dan header HSTS dikirim saat diakses lewat HTTPS. Bila proxy berada di IP publik lain, tambahkan IP tersebut ke daftar itu.

DNS: record `A berdampak` di zona `widyatama.ac.id` (Cloudflare) mengarah ke IP server, sebaiknya **DNS only** agar IP pengunjung asli sampai ke aplikasi (rate limit login per IP).

## B1. Env (`deploy/compose.env` dan `deploy/berdampak.env`)

```bash
cp deploy/compose.env.example deploy/compose.env
cp deploy/berdampak.env.example deploy/berdampak.env
chmod 600 deploy/compose.env deploy/berdampak.env
```

**`compose.env`:** `BERDAMPAK_PROJECT=berdampak`, `BERDAMPAK_IMAGE_TAG=<tag rilis>`, `BERDAMPAK_HTTP_PORT=8300` (hindari 8000, 8080, 3307, 6379 milik CiMart, 8100 SID, 8200 SIGAP).

**`berdampak.env`, nilai yang wajib diisi:**

| Variabel | Isi |
|---|---|
| `APP_KEY` | Dibuat **sekali**: `echo "base64:$(openssl rand -base64 32)"`. Jangan diganti setelah dipakai (semua sesi jadi tidak valid). |
| `APP_URL` | `https://berdampak.widyatama.ac.id` (tanpa garis miring akhir) |
| `DB_PASSWORD`, `MYSQL_PASSWORD` | Password acak yang sama untuk keduanya |
| `MYSQL_ROOT_PASSWORD` | Password acak lain |

Simpan salinan nilai rahasia di password manager tim. Jangan menaruhnya di git, chat, atau screenshot.

## B2. Deploy pertama

```bash
git fetch --tags && git checkout <tag>
bash deploy/scripts/setup.sh <tag>
```

`setup.sh` membangun image (beberapa menit pertama kali), menyalakan database, menjalankan migrasi, mengisi katalog tech stack bila masih kosong, menyalakan aplikasi, lalu smoke test. Menjalankannya lagi hanya memastikan stack hidup; data tidak diubah.

## B3. Akun admin

Akun admin **tidak dibuat otomatis**. Buat lewat Tinker setelah `setup.sh` selesai (ganti nama, email, dan password):

```bash
bash deploy/scripts/lib.sh exec berdampak_app php artisan tinker --execute="
App\Models\User::create([
    'name'     => 'Administrator Utama',
    'email'    => 'admin@widyatama.ac.id',
    'password' => Hash::make('<PASSWORD_KUAT>'),
    'role'     => 'superadmin',
]);
"
```

Hanya akun dengan `role` `admin` atau `superadmin` yang bisa membuka `/apanel`. `AdminUserSeeder` hanya untuk dev lokal dan menolak berjalan di production.

## B4. Rilis baru dan operasional

```bash
git fetch --tags && git checkout <tag>
bash deploy/scripts/deploy.sh <tag> --migrate     # --migrate: tampilkan migrasi pending lalu minta ketik ya
bash deploy/scripts/deploy.sh <tag-sebelumnya>    # rollback manual (image lama masih ada; kode juga di-checkout ke tag itu)
```

`deploy.sh` memeriksa konfigurasi, membangun image (gagal = stack berjalan tidak disentuh), menjalankan migrasi bila diminta, mengganti container aplikasi, dan smoke test. Bila smoke gagal, skrip otomatis kembali ke tag sebelumnya. Rollback **tidak** membatalkan migrasi yang sudah jalan. Tag aktif ada di `deploy/.state/current_tag`, sebelumnya di `previous_tag`, riwayat di `deploy/.state/deploy.log`. Skrip tidak pernah menghapus volume (`down -v`). Entrypoint menjalankan `optimize`, jadi perubahan `berdampak.env` baru berlaku setelah deploy ulang tag yang sama.

| Kebutuhan | Perintah |
|---|---|
| Status dan log | `bash deploy/scripts/lib.sh ps`, `bash deploy/scripts/lib.sh logs --tail 100 berdampak_app` |
| Smoke test | `bash deploy/scripts/smoke.sh` (langsung ke container), `bash deploy/scripts/smoke.sh https://berdampak.widyatama.ac.id` (lewat proxy) |
| Lacak pesan gagal `ERR-XXXXXX` dari admin | `bash deploy/scripts/lib.sh logs berdampak_app \| grep -A 20 "ERR-7F3A9C"` |
| Ganti password admin | `bash deploy/scripts/lib.sh exec berdampak_app php artisan tinker --execute="\$u = App\Models\User::where('email', 'admin@widyatama.ac.id')->first(); \$u->password = Hash::make('<PASSWORD_BARU>'); \$u->save();"` |
| Backup database | `bash deploy/scripts/lib.sh exec -T berdampak_db sh -c 'mysqldump -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" "$MYSQL_DATABASE"' > deploy/backups/db_$(date +%F).sql` |
| Backup upload | `bash deploy/scripts/lib.sh cp berdampak_app:/var/www/html/storage/app/public deploy/backups/storage_public_$(date +%F)` |
| Isi ulang katalog tech stack | `bash deploy/scripts/lib.sh exec berdampak_app php artisan db:seed --force` (menimpa ikon bawaan yang sudah diedit admin) |

Simpan backup di luar server juga; volume Docker bukan backup.

## B5. Pemecahan masalah

| Gejala | Kemungkinan penyebab | Tindakan |
|---|---|---|
| `GAGAL: placeholder <...>` / `izin ... harus 600` | Konfigurasi belum lengkap | Perbaiki file yang disebut |
| `kode belum di tag ...` / `ada perubahan lokal` | Repo tidak tepat di tag yang di-deploy | `git status`, lalu `git checkout <tag>` |
| `ada N migrasi pending` | Rilis membawa migrasi baru | Ulangi dengan `--migrate` |
| `operasi lain sedang berjalan (.state/lock ada)` | Skrip sebelumnya terhenti paksa | Pastikan tidak ada skrip berjalan, lalu `rmdir deploy/.state/lock` |
| `port is already allocated` | Bentrok port | `ss -ltnp \| grep 8300`; ganti `BERDAMPAK_HTTP_PORT` dan sesuaikan proxy |
| **502** dari proxy | `berdampak_app` belum sehat atau mati | `lib.sh ps`, `lib.sh logs berdampak_app` |
| Login gagal **419 Page Expired** | `APP_URL` beda dengan domain di browser, atau proxy tidak mengirim `X-Forwarded-Proto: https` | Samakan `APP_URL`, cek proxy, lalu deploy ulang tag yang sama |
| Gagal koneksi DB (`Access denied`) | Password berbeda dari saat volume dibuat | `lib.sh logs berdampak_db`. Mengubah `MYSQL_*` setelah volume dibuat tidak berlaku |
| Gambar upload tampil 404 | Symlink `public/storage` hilang | `bash deploy/scripts/lib.sh exec berdampak_app php artisan storage:link --force` |
| Disk penuh | Image lama menumpuk | `docker system df`; hapus image lama satu per satu: `docker image rm berdampak-app:<tag-lama>`. Jangan `prune` bila server dipakai sistem lain |
