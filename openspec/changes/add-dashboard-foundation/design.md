# Design

## Context

`/dashboard` sekarang satu closure: Customer dialihkan ke `home`, selain itu merender `resources/js/pages/dashboard.tsx`. Route `admin.dashboard` sudah ada di grup `auth`, `verified`, `role:admin`, tetapi `Admin\DashboardController` hanya merender halaman placeholder yang sama. Belum ada route owner, belum ada `recharts`, dan sidebar memakai satu tautan `dashboard()` untuk semua peran.

Change `add-owner-dashboard` dan `add-admin-dashboard` akan dikerjakan dua orang berbeda tanpa urutan yang pasti. Karena itu semua berkas bersama dipindahkan ke change ini, dan kedua change fitur hanya menyentuh controller, halaman, komponen chart khusus, serta test masing-masing.

## Goals / Non-Goals

**Goals:**

- Menyediakan rute dan pengalihan per peran yang final.
- Menyediakan `recharts` dan satu komponen bingkai chart dengan kontrak props yang stabil.
- Menyediakan kerangka halaman owner dan admin yang bisa dirender tanpa data.
- Menetapkan spec `dashboard/role-home` final.

**Non-Goals:**

- Query agregat, chart berisi data, KPI, tabel, dan keadaan kosong fitur.
- Perluasan `FR-DSH-02`.
- Halaman penanganan aduan.

## Decisions

### Rute dan pengalihan

`/dashboard` menjadi pengalih:

```text
customer       -> home
pemilik_kost   -> owner.dashboard
admin          -> admin.dashboard
lainnya        -> abort(403)
```

`GET /owner/dashboard` ditambahkan di grup `auth`, `verified`, `role:pemilik_kost` dengan `Owner\DashboardController`. `Admin\DashboardController` tetap merender `dashboard` sebagai kerangka Admin. Setiap controller mengotorisasi `Gate::authorize('viewAny', Kost::class)` untuk owner, dan Admin memakai middleware peran yang sudah ada.

Tujuan pengarahan login tetap `/dashboard` (`config/fortify.php`), sehingga tidak perlu `LoginResponse` khusus. Ini selaras dengan spec `dashboard/role-home` yang menetapkan tujuan awal yang sama untuk semua peran.

### Kontrak `ChartCard`

`resources/js/components/charts/chart-card.tsx` menjadi satu-satunya berkas chart yang dipakai bersama:

```ts
type ChartCardProps = {
  title: string;
  description: string;      // ringkasan teks untuk pembaca layar
  empty?: React.ReactNode;  // ditampilkan menggantikan children bila diisi
  action?: React.ReactNode; // tautan opsional di kepala kartu
  children: React.ReactNode;
};
```

`ChartCard` merender `figure` dengan `figcaption` tersembunyi berisi `description`, tinggi isi responsif (`h-56 sm:h-64 lg:h-72`), dan bingkai mengikuti token kartu yang ada. Komponen ini tidak tahu data maupun chart; kedua change fitur membangun chart di atasnya tanpa menyentuh berkas ini.

Alternatif yang ditolak: menaruh `ChartCard` di salah satu change fitur dan mengimpornya dari sana. Itu membuat satu change menunggu yang lain dan membuat kedua cabang menyentuh `package.json` dan `package-lock.json`.

### `recharts` dipasang sekali

`npm install recharts` dilakukan di change ini. Import dilakukan per komponen di change fitur. Risiko `react-redux`, `@reduxjs/toolkit`, `immer`, dan `victory-vendor` dicatat di proposal; ukuran bundle diukur di change fitur saat chart pertama masuk.

### Kerangka halaman

`resources/js/pages/owner/dashboard.tsx` dan `resources/js/pages/dashboard.tsx` dirender dengan judul dan satu area kosong. Change fitur mengganti isinya; nama komponen halaman tidak berubah, sehingga route dan test routing tidak ikut berubah.

### Sidebar

Menu Dashboard dihitung dari peran: owner → `owner.dashboard`, admin → `admin.dashboard`, selain itu `dashboard()`. Tautan logo di kepala sidebar tetap menuju `dashboard()` agar pengalihan peran tetap berlaku. Menu peran lain tidak berubah.

## Risks / Trade-offs

- [Dua change fitur menyentuh nama komponen chart yang sama] → nama komponen chart dipisah per fitur; hanya `ChartCard` yang dipakai bersama.
- [Fondasi menjadi gate bagi kedua change] → fondasi kecil dan tidak berisi data; setelah diarsipkan, kedua change berjalan bebas.
- [Pengalihan `/dashboard` mengubah test lama] → test `DashboardTest.php` diperbarui di change ini, bukan di change fitur.
- [Kerangka halaman nanti ditimpa] → itu tujuan; perubahan hanya di berkas halaman yang sudah dimiliki change fitur.

## Migration Plan

Tidak ada migrasi data. Urutan: pasang `recharts`, tambah `ChartCard`, tambah route/controller/halaman kerangka, ubah `/dashboard`, ubah sidebar, perbarui test, arsipkan change. Rollback: kembalikan closure `/dashboard`, hapus route owner, hapus `ChartCard`, hapus dependensi.

## Open Questions

Tidak ada.
