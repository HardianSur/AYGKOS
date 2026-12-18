# brand-identity Specification

## Purpose

Menetapkan identitas visual AYGKOS pada ikon tab peramban, judul cadangan dokumen HTML, dan header email agar tidak lagi memakai branding bawaan framework.

## Requirements

### Requirement: Ikon tab publik memakai logo rumah AYGKOS

Halaman publik SHALL memuat ikon tab `/favicon.svg`, `/favicon.ico`, dan `/apple-touch-icon.png` yang menampilkan logo rumah AYGKOS yang sama dengan logo aplikasi. Ketiga berkas SHALL semua tersedia dan tidak memakai logo bawaan framework.

#### Scenario: Ikon tab SVG menampilkan logo rumah

- **WHEN** peramban diminta memuat `/favicon.svg`
- **THEN** berkas SVG tersedia dengan status 200 dan menampilkan logo rumah AYGKOS

#### Scenario: Ikon tab ICO dan Apple Touch tersedia

- **WHEN** peramban atau perangkat Apple meminta `/favicon.ico` dan `/apple-touch-icon.png`
- **THEN** kedua berkas tersedia dengan status 200 dan menampilkan logo rumah AYGKOS

#### Scenario: Halaman memuat tautan ikon

- **WHEN** halaman publik dirender
- **THEN** HTML memuat tautan ke `/favicon.ico`, `/favicon.svg`, dan `/apple-touch-icon.png`

### Requirement: Header email memakai logo rumah AYGKOS

Setiap email yang dikirim aplikasi SHALL menampilkan logo rumah AYGKOS pada header email, bukan logo Laravel, dengan nama aplikasi AYGKOS sebagai identitas.

#### Scenario: Email memuat logo rumah AYGKOS

- **WHEN** aplikasi mengirim email kepada pengguna
- **THEN** HTML email memuat gambar logo rumah AYGKOS pada header dan tidak memuat logo Laravel

#### Scenario: Email tetap terbaca di klien yang memblokir gambar

- **WHEN** klien email tidak memuat gambar
- **THEN** teks alternatif pada logo menyebut AYGKOS

### Requirement: Judul cadangan dokumen HTML memakai AYGKOS

Nilai cadangan judul aplikasi yang dipakai halaman HTML SHALL bernilai AYGKOS, bukan nama bawaan framework.

#### Scenario: Judul cadangan aplikasi

- **WHEN** halaman HTML dirender tanpa judul khusus halaman
- **THEN** judul dokumen memakai AYGKOS
