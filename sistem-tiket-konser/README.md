# Sistem Manajemen Event & Ticketing Konser

Laravel 13 · PHP 8.3+ · Blade + Bootstrap 5 · SQLite atau MySQL.
Tidak butuh paket Composer tambahan dan tidak perlu `npm build`.

> **Status pengujian:** kode ini sudah lolos cek sintaks PHP, cek sintaks template Blade
> (lewat penerjemah sederhana, bukan compiler Blade asli), dan cek silang route/view/method/class.
> Kode ini **belum pernah dijalankan di Laravel**, karena server paket Composer tidak bisa
> diakses dari lingkungan pembuatnya. Jalankan 22 test (lihat di bawah) setelah instalasi.

## 1. Instalasi

Siapkan PHP 8.3+ (ekstensi `pdo_sqlite` atau `pdo_mysql`, `mbstring`, `fileinfo`) dan Composer.

```bash
composer create-project laravel/laravel:^13.0 tiket-konser
cd tiket-konser
```

Salin folder `app`, `config`, `database`, `lang`, `resources`, `routes`, dan `tests`
dari paket ini ke dalam folder `tiket-konser`. Pilih **gabungkan dan timpa**.

```bash
# Linux / macOS (ganti /lokasi/ dengan tempat Anda mengekstrak ZIP)
cp -R /lokasi/sistem-tiket-konser/{app,config,database,lang,resources,routes,tests} .
```

File bawaan Laravel yang tertimpa: `app/Models/User.php`, `app/Providers/AppServiceProvider.php`,
`database/seeders/DatabaseSeeder.php`, `routes/web.php`, `routes/console.php`.
Pasang di **proyek baru**. Untuk proyek yang sudah berisi kode, gabungkan file-file tersebut secara manual.

```bash
php artisan migrate:fresh --seed   # PERINGATAN: menghapus seluruh isi database
php artisan storage:link           # agar poster tampil
php artisan serve                  # buka http://localhost:8000
```

Di terminal kedua, jalankan penjadwal untuk pesanan kedaluwarsa:

```bash
php artisan schedule:work
```

Browser perlu koneksi internet karena Bootstrap, pembuat QR, dan pemindai kamera dimuat dari CDN.

### Memakai MySQL (opsional)

Buat database `tiket_konser`, ubah `.env`, lalu jalankan migrate lagi.

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tiket_konser
DB_USERNAME=root
DB_PASSWORD=
```

### Pengaturan di `.env`

```env
TICKETING_TIMEZONE=Asia/Jakarta
TICKETING_PAYMENT_WINDOW=60
TICKETING_BANK_NAME="Nama Bank Anda"
TICKETING_BANK_ACCOUNT=0000000000
TICKETING_BANK_HOLDER="Nama Pemilik Rekening"
```

## 2. Akun Demo

| Peran   | Email                 | Password   |
|---------|-----------------------|------------|
| Admin   | admin@konser.test     | `password` |
| Petugas | petugas@konser.test   | `password` |
| Pembeli | pembeli@konser.test   | `password` |

Seeder tidak berjalan jika `APP_ENV=production`.

## 3. Fitur

| Peran | Fitur |
|---|---|
| Publik | Daftar konser, pencarian judul/artis/kota, detail event, sisa kuota |
| Pembeli | Registrasi, pesan beberapa kategori sekaligus, unggah bukti transfer, batalkan pesanan, riwayat, e-ticket QR, cetak/PDF |
| Admin | Dashboard penjualan, CRUD event + poster, kategori tiket (harga, kuota, periode jual), verifikasi/tolak pembayaran, laporan CSV |
| Petugas | Check-in lewat kamera, scanner USB, atau ketik kode; statistik dan riwayat masuk |

## 4. Alur Kerja

```
Pembeli pesan ──► PENDING (kuota ditahan 60 menit)
                    ├─ batal ──────────────► CANCELLED (kuota kembali)
                    ├─ lewat batas waktu ──► EXPIRED   (kuota kembali)
                    └─ unggah bukti ───────► WAITING_VERIFICATION
                                               ├─ ditolak ─► PENDING (batas waktu baru)
                                               └─ disetujui ► PAID ─► e-ticket terbit ─► check-in 1x
```

Coba alurnya: masuk sebagai pembeli → pesan → unggah bukti → masuk sebagai admin →
**Kelola Pesanan** → setujui → masuk lagi sebagai pembeli untuk membuka QR →
masuk sebagai petugas → **Gate Check-in** → pindai.

Pakai jendela incognito agar bisa login dengan dua akun sekaligus.

## 5. Struktur Database

| Tabel | Isi utama |
|---|---|
| `users` | + `role` (admin, petugas, pembeli), `phone` |
| `events` | judul, artis, venue, kota, jadwal, poster, status, batas tiket per akun |
| `ticket_categories` | event, nama, harga, `quota`, `booked`, periode penjualan |
| `orders` | kode, pembeli, event, status, total, batas bayar, bukti, verifikator |
| `order_items` | pesanan, kategori, jumlah, harga saat dipesan |
| `tickets` | kode unik, pesanan, event, kategori, pemegang, waktu dan petugas check-in |

Relasi: `events` 1—N `ticket_categories`, `orders` 1—N `order_items` dan `tickets`,
`users` 1—N `orders`.

## 6. Letak Kode Penting

| File | Tanggung jawab |
|---|---|
| `app/Services/OrderService.php` | pesan, tahan kuota, verifikasi, batal, kedaluwarsa |
| `app/Services/CheckInService.php` | validasi tiket di gate |
| `app/Http/Middleware/EnsureRole.php` | pembatasan akses per peran |
| `routes/web.php` | seluruh URL |
| `tests/Feature/TicketingTest.php` | 22 test otomatis |

## 7. Pengamanan di Kode

- **Anti oversell:** kuota ditambah dengan satu `UPDATE ... WHERE booked + qty <= quota`.
- **Anti proses ganda:** status pesanan dan check-in hanya berubah jika kondisi awalnya masih cocok.
- **Batas per akun:** baris user dikunci saat memesan (berlaku di MySQL/PostgreSQL).
- Harga dan total dihitung di server.
- Bukti transfer disimpan privat; hanya pemilik dan admin yang bisa membukanya.
- Peran tidak bisa diisi lewat registrasi; login dan registrasi dibatasi jumlah percobaannya.
- Ekspor CSV dilindungi dari formula injection.

## 8. Testing

```bash
php artisan test --filter=TicketingTest
```

Gunakan filter tersebut. `ExampleTest` bawaan Laravel membuka halaman depan tanpa menyiapkan
database, jadi bisa gagal setelah paket ini dipasang (boleh dihapus).

Test berjalan di SQLite dan satu proses, jadi **belum menguji request bersamaan**.
Sebelum penjualan sungguhan, lakukan uji beban di MySQL/PostgreSQL.

## 9. Sebelum Dipakai Produksi

- Set `APP_ENV=production`, `APP_DEBUG=false`, dan gunakan HTTPS (wajib untuk kamera di HP).
- Gunakan MySQL atau PostgreSQL.
- Ganti data rekening. Buat akun admin sendiri lewat `php artisan tinker`:

  ```php
  $u = new App\Models\User;
  $u->forceFill([
      'name' => 'Admin', 'email' => 'email@anda.com',
      'password' => 'ganti-dengan-password-kuat', 'role' => 'admin',
  ])->save();
  ```

  Untuk petugas, gunakan cara yang sama dengan `'role' => 'petugas'`.
- Pasang cron: `* * * * * cd /path/proyek && php artisan schedule:run >> /dev/null 2>&1`

## 10. Belum Termasuk (Pengembangan Lanjutan)

Payment gateway (Midtrans/Xendit), kirim e-ticket lewat email, verifikasi email dan reset
password, kode promo, pemilihan kursi, refund, kelola pengguna dari panel admin,
antrean virtual untuk penjualan dengan trafik tinggi.
