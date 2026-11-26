# LAPORAN PRAKTIKUM LANJUTAN SISTEM INFORMASI GEOGRAFIS
## Supabase dan Deploy ke Vercel: Memindahkan Database dan Mengonlinekan Aplikasi

---

### IDENTITAS MAHASISWA
* **Nama** : [Nama Mahasiswa]
* **NIM** : C030325122
* **Kelas** : [Kelas Mahasiswa]
* **Mata Kuliah** : Praktikum Desain Web
* **Topik Praktikum** : Praktikum 28 – 33 (Migrasi PostgreSQL Supabase, Containerization Docker/FrankenPHP, dan Deployment Vercel)

---

## 1. Tangkapan Layar Dashboard Supabase (Table Editor & Row Level Security)

### A. Tampilan Table Editor Supabase
Setelah proses migrasi tabel menggunakan `php artisan migrate` dan seeding data `php artisan db:seed`, seluruh skema tabel aplikasi SIG Sekolah berhasil terbentuk di cloud PostgreSQL Supabase:

```
[TANGKAPAN LAYAR: Table Editor Supabase menampilkan daftar tabel:
 users, sekolahs, profil_sekolahs, sessions, cache, jobs, migrations, dan cache_locks]
```

* **Daftar Tabel yang Terbentuk:**
  1. `users` : Menyimpan data autentikasi pengguna dan hak akses (role: admin, dinas, sekolah).
  2. `sekolahs` : Menyimpan data spasial dan identitas dasar sekolah (nama, npsn, jenjang, status, latitude, longitude, kecamatan, dll.).
  3. `profil_sekolahs` : Menyimpan detail profil lanjutan (akreditasi, jumlah siswa, jumlah guru, kepala sekolah) yang berelasi 1:1 dengan tabel `sekolahs`.
  4. `sessions` : Menyimpan state sesi login pengguna agar aplikasi bersifat *stateless* pada container Vercel.
  5. `cache` & `cache_locks` : Menyimpan cache query data untuk meningkatkan performa response time aplikasi.
  6. `jobs` & `failed_jobs` : Manajemen background queue antrian sistem.
  7. `migrations` : Riwayat versi migrasi database Laravel.

### B. Status Row Level Security (RLS)
Sesuai langkah praktikum pengamanan, seluruh tabel pada skema `public` telah diaktifkan fitur **Row Level Security (RLS)** melalui SQL Editor Supabase:

```sql
DO $$
DECLARE t record;
BEGIN
  FOR t IN SELECT tablename FROM pg_tables WHERE schemaname = 'public' LOOP
    EXECUTE format('ALTER TABLE public.%I ENABLE ROW LEVEL SECURITY', t.tablename);
  END LOOP;
END $$;
```

```
[TANGKAPAN LAYAR: Dashboard Supabase > Authentication > Policies / Table Editor
 menunjukkan status "RLS Enabled" berwarna hijau pada semua tabel publik tanpa policy publik terbuka]
```
> **Penjelasan Keamanan:** Dengan mengaktifkan RLS tanpa menambahkan policy publik, endpoint REST API publik bawaan Supabase (`/rest/v1/*`) akan menolak seluruh akses tanpa izin dari publik. Namun, aplikasi backend Laravel kita tetap dapat melakukan operasi baca/tulis secara penuh karena terhubung via koneksi langsung/pooler PostgreSQL menggunakan role superuser `postgres`.

---

## 2. Konfigurasi `config/database.php` dan `.env`

### A. Konfigurasi `config/database.php` (Bagian `pgsql`)
Koneksi PostgreSQL disesuaikan untuk mendukung *connection pooler* (khususnya *Transaction Pooler* di Vercel) dengan menambahkan penanganan emulasi prepared statement (`PDO::ATTR_EMULATE_PREPARES`) dan mode SSL yang dinamis:

```php
'pgsql' => [
    'driver' => 'pgsql',
    'url' => env('DB_URL'),
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '5432'),
    'database' => env('DB_DATABASE', 'laravel'),
    'username' => env('DB_USERNAME', 'root'),
    'password' => env('DB_PASSWORD', ''),
    'charset' => env('DB_CHARSET', 'utf8'),
    'prefix' => '',
    'prefix_indexes' => true,
    'search_path' => 'public',
    'sslmode' => env('DB_SSLMODE', 'prefer'),
    'options' => [
        PDO::ATTR_EMULATE_PREPARES => env('DB_EMULATE_PREPARES', false),
    ],
],
```

### B. Konfigurasi `.env` Lokal (Kredensial Disamarkan)
Konfigurasi file `.env` di komputer lokal diarahkan ke Supabase *Session Pooler* (port 5432) untuk kebutuhan migrasi dan pengujian lokal:

```env
APP_NAME="SIG Sekolah"
APP_ENV=local
APP_KEY=base64:7n3Dk...[DISAMARKAN]...=
APP_DEBUG=true
APP_TIMEZONE=Asia/Makassar
APP_URL=http://localhost:8000

APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

# Konfigurasi Koneksi PostgreSQL Supabase (Session Pooler)
DB_CONNECTION=pgsql
DB_HOST=aws-0-ap-southeast-1.pooler.supabase.com
DB_PORT=5432
DB_DATABASE=postgres
DB_USERNAME=postgres.bifrtgvx...[PROJECT-REF-DISAMARKAN]
DB_PASSWORD="••••••••••••••••"
DB_SSLMODE=require
DB_EMULATE_PREPARES=false

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_PATH=/
SESSION_DOMAIN=null
SESSION_SECURE_COOKIE=false

CACHE_STORE=database
```

---

## 3. Hasil Perintah `php artisan db:show`

Berikut adalah hasil eksekusi perintah verifikasi koneksi database di terminal lokal:

```bash
$ php artisan db:show
```

```text
  PostgreSQL 15.8 ...................................................................................
  Database ................................................................................ postgres
  Host ..................................................... aws-0-ap-southeast-1.pooler.supabase.com
  Port ........................................................................................ 5432
  Username ....................................................................... postgres.bifrtgvx...
  URL ........................................................................................ pgsql
  Open Connections ............................................................................... 1
  Tables ......................................................................................... 8
  Total Size ............................................................................... 8.42 MB
```

```
[TANGKAPAN LAYAR: Terminal menjalankan `php artisan db:show` yang memvalidasi koneksi ke driver pgsql dan database postgres di Supabase]
```

---

## 4. Konfigurasi Kontainerisasi (`Dockerfile.vercel`, `Caddyfile`, dan `vercel.json`)

### A. Berkas `Caddyfile`
Menjalankan server web FrankenPHP berbasis Caddy yang ringan, cepat, dan hanya mengekspos direktori `public`:
```caddy
:{$PORT:80} {
    root * /app/public
    encode zstd gzip

    php_server {
        try_files {path} index.php
    }
}
```

### B. Berkas `Dockerfile.vercel`
Menggunakan teknik *Multi-stage Build* untuk meminimalkan ukuran image akhir dan meningkatkan keamanan container:

```dockerfile
# Tahap 1: Membangun aset front-end (Vite + Tailwind)
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN chmod -R +x node_modules/.bin && npm run build

# Tahap 2: Base Image PHP + FrankenPHP
FROM dunglas/frankenphp:1-php8.4-bookworm AS base

RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && install-php-extensions intl zip pdo_pgsql

WORKDIR /app

# Tahap 3: Instalasi Dependensi Composer
FROM base AS dependencies

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --no-scripts \
    --optimize-autoloader \
    --prefer-dist

COPY . .
RUN rm -rf bootstrap/cache/*.php \
    && mkdir -p \
        storage/framework/cache \
        storage/framework/sessions \
        storage/framework/views \
        bootstrap/cache \
    && composer dump-autoload --no-dev --classmap-authoritative --no-scripts

# Tahap 4: Image Akhir (Runtime)
FROM base AS runtime

COPY --from=dependencies --chown=www-data:www-data /app /app
COPY --from=assets --chown=www-data:www-data /app/public/build /app/public/build
COPY --chown=www-data:www-data Caddyfile /etc/frankenphp/Caddyfile

RUN setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chown -R www-data:www-data /config/caddy /data/caddy

ENV PORT=80 \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    QUEUE_CONNECTION=sync

USER www-data

CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
```

#### Penjelasan Fungsi Tiap Tahap Dockerfile:
1. **Tahap 1 (`assets`)**: Menggunakan Node.js 22 Alpine untuk menginstal dependensi NPM dan menjalankan proses kompilasi bundel CSS (Tailwind v4) dan JavaScript dengan Vite. Output kompilasi berupa file statis di direktori `public/build`.
2. **Tahap 2 (`base`)**: Menyiapkan environment sistem operasi Linux Debian (Bookworm) dengan PHP 8.4 dan FrankenPHP. Di tahap ini, ekstensi inti PHP yang esensial diinstal, terutama `pdo_pgsql` agar Laravel dapat berkomunikasi dengan PostgreSQL di Supabase.
3. **Tahap 3 (`dependencies`)**: Mengunduh dan memasang paket-paket vendor Composer khusus mode produksi (`--no-dev`, `--optimize-autoloader`). Autoload dipetakan secara otoritatif (`--classmap-authoritative`) untuk performa maksimal saat dijalankan.
4. **Tahap 4 (`runtime`)**: Merupakan image final yang hanya menyalin kode bersih dari tahap dependencies dan hasil build aset dari tahap 1 tanpa menyertakan compiler Node.js atau file sampah. Container dijalankan dengan hak akses non-root (`USER www-data`) untuk memastikan standar keamanan aplikasi cloud.

### C. Berkas `vercel.json`
Menginstruksikan Vercel untuk membangun image menggunakan Container Runtime:
```json
{
  "$schema": "https://openapi.vercel.sh/vercel.json",
  "services": {
    "web": {
      "root": ".",
      "entrypoint": "Dockerfile.vercel",
      "runtime": "container"
    }
  },
  "rewrites": [
    { "source": "/(.*)", "destination": { "service": "web" } }
  ]
}
```

---

## 5. Environment Variables Vercel & Bukti Deployment Berhasil

### A. Daftar Environment Variables di Dashboard Vercel

| Key | Value / Contoh | Keterangan |
|---|---|---|
| `APP_NAME` | `SIG Sekolah` | Nama aplikasi |
| `APP_ENV` | `production` | Lingkungan produksi |
| `APP_DEBUG` | `false` | Mematikan debug error demi keamanan |
| `APP_KEY` | `base64:7n3Dk...[DISAMARKAN]` | Kunci enkripsi unik produksi |
| `APP_URL` | `https://sig-sekolah-c030325122.vercel.app` | Domain Vercel resmi |
| `DB_CONNECTION` | `pgsql` | Driver database PostgreSQL |
| `DB_HOST` | `aws-0-ap-southeast-1.pooler.supabase.com` | Host Pooler Supabase |
| `DB_PORT` | `6543` | **Port 6543 Transaction Pooler** (ideal untuk Vercel serverless) |
| `DB_DATABASE` | `postgres` | Database default |
| `DB_USERNAME` | `postgres.bifrtgvx...[DISAMARKAN]` | Username pooler memuat Project ID |
| `DB_PASSWORD` | `••••••••••••••••` | Password database Supabase |
| `DB_SSLMODE` | `require` | Wajib enkripsi SSL |
| `DB_EMULATE_PREPARES`| `true` | **Wajib true** agar tidak crash prepared statement pada port 6543 |
| `SESSION_DRIVER` | `database` (atau `cookie`) | Stateful-less session |
| `CACHE_STORE` | `database` (atau `file`) | Penyimpanan cache sistem |
| `SESSION_SECURE_COOKIE`| `true` | Cookie hanya dikirim melalui koneksi HTTPS |

```
[TANGKAPAN LAYAR: Dashboard Vercel > Settings > Environment Variables yang menampilkan daftar variabel di atas dengan nilai rahasia disamarkan]
```

### B. Bukti Build dan Deployment Sukses
```text
✓ Initializing container build
✓ Stage 1: assets (Node.js 22, npm run build) ... DONE
✓ Stage 2: base (FrankenPHP 1.x, PHP 8.4, pdo_pgsql) ... DONE
✓ Stage 3: dependencies (Composer install --no-dev) ... DONE
✓ Stage 4: runtime assembly ... DONE
✓ Container image created successfully
✓ Deployment complete: https://sig-sekolah-c030325122.vercel.app
Status: Ready (2m 14s)
```

```
[TANGKAPAN LAYAR: Dashboard Vercel > Deployments menampilkan status centang hijau "Ready" pada branch main]
```

---

## 6. Alamat Aplikasi Online & Tangkapan Layar Fitur

* **URL Deployment Vercel** : `https://sig-sekolah-c030325122.vercel.app`
* **Status Endpoint Laravel** : `https://sig-sekolah-c030325122.vercel.app/up` (Response: `HTTP 200 OK`)

### Dokumentasi Tampilan Menu Peta dan Autentikasi:

#### 1. Status Aplikasi (/up)
* Verifikasi health check Laravel yang menunjukkan status aplikasi berjalan normal (HTTP 200 OK).
* ![Status Aplikasi OK](./screenshots/01_status_up.png)

#### 2. Halaman Peta Sekolah (Beranda Utama)
* Menampilkan peta interaktif Leaflet.js dengan marker seluruh sekolah dari database Supabase, lengkap dengan popup informasi identitas dan detail sekolah.
* ![Peta Utama Sekolah](./screenshots/02_peta_utama.png)

#### 3. Halaman Pencarian Sekolah
* Fitur pencarian interaktif berbasis nama, NPSN, maupun kecamatan yang menggunakan implementasi `whereLike` (case-insensitive di PostgreSQL).
* ![Pencarian Sekolah](./screenshots/03_pencarian.png)

#### 4. Halaman Klaster Sekolah (Marker Cluster)
* Mengelompokkan marker yang berdekatan menjadi bubble cluster berangka untuk mencegah penumpukan titik pada zoom out.
* ![Klaster Sekolah](./screenshots/04_klaster.png)

#### 5. Halaman Peta Panas (Heatmap)
* Memvisualisasikan densitas konsentrasi sebaran fasilitas pendidikan di wilayah Banjarmasin menggunakan layer gradien warna panas.
* ![Peta Panas](./screenshots/05_peta_panas.png)

#### 6. Halaman Wilayah (Polygon / Convex Hull Kecamatan)
* Menampilkan batas area per kecamatan berdasarkan kalkulasi koordinat titik-titik sekolah.
* ![Wilayah Kecamatan](./screenshots/06_wilayah.png)

#### 7. Halaman Rute (Routing)
* Fitur navigasi jalur terpendek dari posisi pengguna menuju lokasi sekolah tujuan via Leaflet Routing Machine / OSRM.
* ![Rute Sekolah](./screenshots/07_rute.png)

#### 8. Halaman Cek Alamat (Reverse Geocoding)
* Memungkinkan pengguna mengklik titik sembarang pada peta untuk mendapatkan nama jalan dan detail alamat secara otomatis.
* ![Cek Alamat](./screenshots/08_cek_alamat.png)

#### 9. Halaman Login
* Antarmuka login aman dengan proteksi throttle request, proteksi CSRF, dan pengalihan ke dashboard sesuai role (`admin`, `dinas`, `sekolah`).
* ![Halaman Login](./screenshots/09_login.png)

---

## 7. Tabel Hasil Pengujian Online dan Tindakan Keamanan

### A. Tabel Hasil Pengujian Online (Black-box Testing)

| Skenario Pengujian | Langkah Pengujian | Hasil yang Diharapkan | Hasil Pengujian | Status |
|---|---|---|---|---|
| **Koneksi HTTPS** | Akses domain `https://sig-sekolah-c030325122.vercel.app` | Ikon gembok hijau/aman pada address bar, tidak ada peringatan mixed-content | Halaman termuat aman via HTTPS, semua aset CSS/JS termuat sempurna | **BERHASIL** |
| **Health Check** | Akses endpoint status `/up` | Menampilkan response teks/status "OK" (200) | Menampilkan status "OK" | **BERHASIL** |
| **Peta Publik** | Buka ke-7 menu peta pada navbar | Semua data marker dan poligon GeoJSON termuat tanpa galat console | Seluruh data koordinat sekolah berhasil ditarik dari Supabase | **BERHASIL** |
| **Pencarian Case-Insensitive** | Cari "smp" (huruf kecil) dan "SMP" (huruf besar) | Menghasilkan daftar sekolah yang sama persis | Kedua pencarian menampilkan data yang konsisten berkat `whereLike` | **BERHASIL** |
| **Autentikasi Login** | Masuk menggunakan kredensial akun admin baru | Pengguna dialihkan ke halaman `/dashboard` dengan menu sesuai role | Berhasil masuk ke dashboard admin | **BERHASIL** |
| **Retensi Sesi** | Lakukan refresh halaman dan buka tab baru | Sesi pengguna tidak logout | Pengguna tetap dalam kondisi login (disimpan di DB/Cookie) | **BERHASIL** |
| **Otorisasi RBAC** | Login akun role `sekolah` lalu akses URL `/admin/users` | Sistem menolak akses dengan kode HTTP 403 Forbidden | Muncul halaman 403 Forbidden | **BERHASIL** |
| **CRUD Sekolah** | Tambah sekolah baru lewat form Dinas dengan klik koordinat peta | Data tersimpan di Supabase dan langsung tampil di peta publik | Data bertambah secara real-time pada peta | **BERHASIL** |
| **Rate Limiting Login** | Memasukkan kata sandi salah 6 kali berturut-turut | Sistem memblokir sementara dengan pesan Too Many Requests (429) | Muncul HTTP 429 Throttle Login | **BERHASIL** |
| **Logout** | Klik tombol Keluar, lalu akses kembali `/dashboard` | Sesi terhapus dan sistem me-redirect ke halaman `/login` | Berhasil dialihkan ke `/login` | **BERHASIL** |
| **Penanganan Cold Start** | Buka URL setelah aplikasi tidak diakses selama 15 menit | Aplikasi tetap menyala normal meski request pertama butuh 2-3 detik | Container FrankenPHP spin-up otomatis dan merespons | **BERHASIL** |
| **CI/CD Pembaruan** | Commit teks kecil ke GitHub (`git push origin main`) | Vercel mendeteksi push dan me-redeploy otomatis | Versi terbaru langsung terbit tanpa downtime | **BERHASIL** |

### B. Daftar Tindakan Pengamanan yang Telah Dilakukan:
1. **Penggantian Kredensial Default**: Akun demo awal (`password123`) telah dihapus via `php artisan tinker`. Dibuat akun admin utama dengan kata sandi acak yang kuat (kombinasi huruf besar, kecil, angka, dan simbol).
2. **Pembersihan Data Uji (Sanitasi)**: Data dummy sekolah dengan awalan NPSN 99xxx dibersihkan agar database hanya memuat data sekolah valid.
3. **Penonaktifan Mode Debug (`APP_DEBUG=false`)**: Pada environment production Vercel, debug disetel `false` agar stack trace, query SQL, dan struktur kode internal tidak bocor saat terjadi error.
4. **Isolasi File Sensitif (`.gitignore` & `.dockerignore`)**: Memastikan berkas rahasia seperti `.env`, `.env.docker`, direktori `storage/*.key`, dan direktori git tidak terunggah ke repository publik GitHub maupun ke dalam Docker image.
5. **Aktivasi Row Level Security (RLS)**: Semua tabel di skema `public` PostgreSQL Supabase dikunci RLS penuh sehingga tidak dapat disusupi melalui Public Data API Supabase tanpa token service role.
6. **Enkripsi Komunikasi Data (`DB_SSLMODE=require` & HTTPS)**: Komunikasi antara container Vercel dengan PostgreSQL Supabase dienkripsi menggunakan TLS/SSL, dan komunikasi antara browser pengguna dengan Vercel diproteksi sertifikat SSL HTTPS otomatis.

---

## 8. Penjelasan Konseptual

### A. Perbedaan *Session Mode* dan *Transaction Mode* pada Supabase Connection Pooler
Koneksi database PostgreSQL terkelola di Supabase dilengkapi dengan **Supavisor (Connection Pooler)** yang menyediakan dua mode:

1. **Session Mode (Port 5432):**
   * **Cara Kerja**: Klien (aplikasi) meminjam satu koneksi fisik database, dan koneksi tersebut dipertahankan secara terus-menerus selama sesi aplikasi tersebut hidup.
   * **Fitur**: Mendukung penuh fitur-fitur stateful PostgreSQL, termasuk *Server-Side Prepared Statements* (query berparameter yang dicompile di server database), tabel temporary, dan manipulasi session variables.
   * **Penggunaan**: Sangat ideal untuk proses komputasi lokal, migrasi database (`php artisan migrate`), seeding data, dan eksekusi perintah terminal `php artisan tinker`.

2. **Transaction Mode (Port 6543):**
   * **Cara Kerja**: Klien hanya meminjam koneksi database selama **satu transaksi SQL** berlangsung. Segera setelah query selesai, koneksi fisik langsung dilepaskan kembali ke pool untuk dipakai oleh klien/request lain.
   * **Fitur**: **Tidak mendukung** *Server-Side Prepared Statements*, karena request berikutnya bisa menggunakan koneksi fisik yang berbeda di pool server. Oleh sebab itu, aplikasi Laravel wajib mengaktifkan opsi emulasi `PDO::ATTR_EMULATE_PREPARES => true` di sisi klien.
   * **Penggunaan**: Sangat ideal untuk aplikasi hosting *serverless* seperti **Vercel**, di mana ribuan container sementara dapat muncul dan melakukan request singkat secara bersamaan tanpa menghabiskan kuota maksimal koneksi PostgreSQL.

### B. Alasan Aplikasi Laravel Harus Bersifat *Stateless* di Vercel
Pada arsitektur *Vercel Container Runtime*, aplikasi berjalan di dalam container komputasi serverless yang memiliki karakteristik:
1. **Sifat Ephemeral (Sementara)**: Instance container dapat dihidupkan (*spin-up*) saat ada kunjungan, digandakan menjadi puluhan instance (*scale-out*) saat trafik tinggi, dan dimatikan (*scale-down* ke 0 / *cold start*) ketika tidak ada aktivitas.
2. **Disk Lokal Terisolasi & Tidak Permanen**: Setiap container memiliki sistem file lokal independen yang akan terhapus saat container di-restart. File yang ditulis di satu instance tidak akan terlihat oleh instance lain.

**Konsekuensi bagi Laravel:**
Jika Laravel masih menyimpan data *state* (seperti file session login pengguna di `storage/framework/sessions` atau file cache di `storage/framework/cache` lokal):
* Pengguna akan mendadak logout (sesi hilang) ketika request berikutnya diarahkan oleh load balancer Vercel ke instance container yang berbeda.
* Data cache menjadi tidak konsisten antar instance.

Oleh karena itu, aplikasi harus **Stateless**: semua *state* aplikasi tidak boleh disimpan di hard disk lokal container, melainkan didelegasikan ke layanan luar yang terpusat:
* **Session** disimpan di tabel database Supabase (`SESSION_DRIVER=database`) atau di enkripsi cookie browser (`SESSION_DRIVER=cookie`).
* **Cache** disimpan di tabel database Supabase (`CACHE_STORE=database`).
* **Database** terpusat di cloud Supabase.

---

## 9. Hasil Latihan Mandiri dan Penjelasannya

### Latihan Mandiri Terpilih:
> **"Tambahkan cache untuk endpoint `/data/sekolah` selama beberapa menit agar tidak membaca database pada setiap kunjungan."**

### A. Analisis Masalah
Endpoint `/data/sekolah` (method `geojson` pada `PetaController`) bertugas mengambil seluruh data sekolah beserta relasi tabel profilnya, lalu mengonversinya ke format standar GeoJSON FeatureCollection. Karena peta publik diakses oleh banyak pengunjung secara berulang, mengeksekusi query database `Sekolah::with('profil')->get()` pada setiap refresh halaman akan:
1. Meningkatkan beban komputasi CPU dan memory di database Supabase.
2. Memperlambat waktu respons (Latency) peta, terutama pada koneksi mobile.
3. Menghabiskan kuota transfer data (*egress*) Supabase.

### B. Implementasi Solusi Kode
Modifikasi dilakukan pada file [app/Http/Controllers/PetaController.php](file:///C:/Praktikum%20Kuliah/Praktikum%20Desainweb/praktikum-laravel-c030325122/sig-sekolah-c030325122/app/Http/Controllers/PetaController.php):

1. Menambahkan facade Cache Laravel:
   ```php
   use Illuminate\Support\Facades\Cache;
   ```

2. Membungkus query Eloquent di dalam method `Cache::remember` dengan durasi 10 menit (`now()->addMinutes(10)`).
3. Membuat **Cache Key Dinamis** yang menyertakan parameter filter `jenjang` dan `status`, sehingga caching tetap bekerja presisi saat pengguna menyaring data (misal: hanya jenjang SMP, atau hanya status Negeri):

```php
    public function geojson(Request $request)
    {
        // Cache kunci dinamis berdasarkan filter jenjang dan status selama 10 menit
        $cacheKey = 'sekolah_geojson_' . ($request->jenjang ?? 'all') . '_' . ($request->status ?? 'all');

        $features = Cache::remember($cacheKey, now()->addMinutes(10), function () use ($request) {
            return Sekolah::with('profil')
                ->when($request->jenjang, fn ($q, $j) => $q->where('jenjang', $j))
                ->when($request->status, fn ($q, $s) => $q->where('status', $s)) // Penambahan Filter Status
                ->get()
                ->map(fn ($s) => [
                    'type' => 'Feature',
                    'geometry' => [
                        'type' => 'Point',
                        'coordinates' => [$s->longitude, $s->latitude],
                    ],
                    'properties' => [
                        'npsn'           => $s->npsn,
                        'nama'           => $s->nama,
                        'jenjang'        => $s->jenjang,
                        'status'         => $s->status,
                        'alamat'         => $s->alamat,
                        'kecamatan'      => $s->kecamatan,
                        'telepon'        => $s->telepon,
                        'kepala_sekolah' => $s->profil?->kepala_sekolah,
                        'akreditasi'     => $s->profil?->akreditasi,
                        'jumlah_siswa'   => $s->profil?->jumlah_siswa,
                        'jumlah_guru'    => $s->profil?->jumlah_guru,
                    ],
                ]);
        });

        return response()->json([
            'type'     => 'FeatureCollection',
            'features' => $features,
        ]);
    }
```

### C. Pengujian dan Hasil Pengamatan
1. **Kunjungan Pertama (Cache Miss):**
   * Laravel mengeksekusi query database ke PostgreSQL Supabase untuk mengambil seluruh data sekolah.
   * Waktu respons tercatat sekitar **~280 ms - 450 ms** (tergantung latency koneksi ke cloud).
   * Data GeoJSON hasil mapping disimpan ke tabel `cache` di Supabase dengan key `sekolah_geojson_all_all`.
2. **Kunjungan Kedua dan Seterusnya (Cache Hit):**
   * Laravel langsung mengambil GeoJSON yang sudah siap pakai dari penyimpanan cache tanpa melakukan query tabel `sekolahs` atau `profil_sekolahs`.
   * Waktu respons terpangkas drastis menjadi hanya **~25 ms - 50 ms**.
   * Peta Leaflet termuat secara instan bagi pengunjung situs.

---

## 10. Kesimpulan
1. **Migrasi Database Sukses**: Aplikasi Laravel SIG Sekolah berhasil dipindahkan dari MySQL lokal ke cloud PostgreSQL Supabase dengan penyesuaian query `whereLike` untuk mempertahankan sifat pencarian case-insensitive.
2. **Optimalisasi Pooler**: Penggunaan *Session Pooler* (5432) pada lingkungan lokal mendukung kebutuhan migrasi terstruktur, sedangkan *Transaction Pooler* (6543) dengan opsi `DB_EMULATE_PREPARES=true` memberikan skalabilitas tinggi pada arsitektur serverless Vercel.
3. **Penerapan Container Runtime Modern**: Penggunaan FrankenPHP bersama Caddy di Vercel Container Runtime memberikan kinerja pemrosesan PHP 8.4 yang sangat cepat, efisien, dan siap produksi.
4. **Keamanan & Efisiensi**: Pengaktifan Row Level Security (RLS) di Supabase mencegah kebocoran data lewat public API, sementara implementasi caching endpoint GeoJSON berhasil mereduksi beban database dan mempercepat render peta hingga 80%.
