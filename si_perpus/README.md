# Si Perpus - SMKN 21 Jakarta
## Sistem Penyewaan Buku Online

---

## CARA INSTALASI DI XAMPP

### 1. Letakkan folder di htdocs
Salin folder `si_perpus` ke:
```
C:\xampp\htdocs\si_perpus
```

### 2. Jalankan XAMPP
- Start **Apache**
- Start **MySQL**

### 3. Import Database
- Buka browser → http://localhost/phpmyadmin
- Klik **New** → buat database `si_perpus`
- Klik database `si_perpus` → tab **Import**
- Pilih file `si_perpus/database.sql` → klik **Go**

### 4. Akses Aplikasi
Buka browser: **http://localhost/si_perpus**

---

## AKUN LOGIN

| Role  | Username | Password  |
|-------|----------|-----------|
| Admin | admin    | admin123  |
| User  | rena     | user123   |
| User  | pia      | user123   |
| User  | mipan    | user123   |

---

## FITUR

### Admin:
- ✅ Dashboard statistik (total buku, member, pinjaman, denda)
- ✅ Manajemen Buku (CRUD + stok + status aktif/nonaktif)
- ✅ Manajemen Member (CRUD + status)
- ✅ Manajemen Peminjaman (input, filter, konfirmasi kembali)
- ✅ Denda Keterlambatan (otomatis terhitung, tandai lunas)

### User:
- ✅ Dashboard pribadi (statistik pinjam, denda aktif)
- ✅ Peminjaman Ku (riwayat, filter, pinjam buku baru)
- ✅ Denda (total denda, detail per buku, history)

### Sistem:
- ✅ Auto-update status "terlambat" setiap akses
- ✅ Auto-generate denda (Rp 2.000/hari, max Rp 100.000)
- ✅ Stok buku berkurang otomatis saat dipinjam
- ✅ Stok buku bertambah otomatis saat dikembalikan

---

## STRUKTUR FOLDER

```
si_perpus/
├── index.php          ← Halaman Login
├── register.php       ← Halaman Daftar
├── logout.php         ← Logout
├── database.sql       ← Script database
├── assets/
│   └── css/
│       └── style.css  ← CSS utama
├── includes/
│   ├── config.php     ← Koneksi DB + helper
│   ├── auth.php       ← Auth helper
│   ├── sidebar_admin.php
│   └── sidebar_user.php
├── admin/
│   ├── dashboard.php
│   ├── buku.php
│   ├── member.php
│   ├── peminjaman.php
│   └── denda.php
└── user/
    ├── dashboard.php
    ├── peminjaman.php
    └── denda.php
```
