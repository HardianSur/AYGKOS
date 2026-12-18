# app-navigation Specification

## Purpose

Mengatur susunan navigasi aplikasi per peran agar menu Admin, Super Admin, dan Pemilik Kost terkelompok dan bebas tautan eksternal bawaan starter.

## Requirements

### Requirement: Sidebar Admin dan Super Admin dikelompokkan per fungsi

Sidebar Admin dan Super Admin SHALL menampilkan menu Dashboard di luar grup, lalu dua grup berlabel: **Operasional** berisi Verifikasi Kost dan Aduan, serta **Manajemen** berisi Pengguna, Fasilitas, dan Peraturan. Urutan menu di dalam tiap grup SHALL tetap konsisten dengan urutan sebelumnya.

#### Scenario: Admin melihat dua grup menu

- **WHEN** akun Admin membuka halaman aplikasi
- **THEN** sidebar menampilkan Dashboard, grup Operasional berisi Verifikasi Kost dan Aduan, serta grup Manajemen berisi Pengguna, Fasilitas, dan Peraturan

#### Scenario: Super Admin melihat susunan yang sama

- **WHEN** akun Super Admin membuka halaman aplikasi
- **THEN** sidebar menampilkan susunan grup yang sama dengan Admin

#### Scenario: Pemilik Kost tidak melihat grup Admin

- **WHEN** akun Pemilik Kost membuka halaman aplikasi
- **THEN** sidebar tidak menampilkan grup Operasional maupun Manajemen

### Requirement: Navigasi tidak memuat menu Repository dan Documentation

Sidebar dan navigasi atas SHALL NOT menampilkan menu **Repository** maupun **Documentation** untuk peran mana pun (Admin, Super Admin, Pemilik Kost, maupun Customer).

#### Scenario: Menu eksternal tidak tampil di sidebar

- **WHEN** pengguna dengan peran apa pun yang memakai aplikasi membuka halaman aplikasi
- **THEN** sidebar tidak memuat tautan Repository atau Documentation

#### Scenario: Menu eksternal tidak tampil di navigasi atas

- **WHEN** pengguna membuka halaman aplikasi pada lebar layar yang menampilkan navigasi atas
- **THEN** navigasi atas tidak memuat tautan Repository atau Documentation

#### Scenario: Menu peran tetap lengkap

- **WHEN** Pemilik Kost membuka halaman aplikasi setelah menu eksternal dihapus
- **THEN** sidebar tetap memuat menu Dashboard, Kost Saya, dan Aduan Saya
