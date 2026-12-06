<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Seeder Data Demo
    |--------------------------------------------------------------------------
    |
    | Seeder demo membuat akun Super Admin dengan kata sandi bersama, sehingga
    | hanya boleh dijalankan pada basis data demo yang terisolasi. Nilai ini
    | harus diaktifkan secara eksplisit dan tidak boleh benar di produksi.
    |
    */

    'seed' => (bool) env('DEMO_SEED', false),

    /*
    |--------------------------------------------------------------------------
    | Kata Sandi Akun Demo
    |--------------------------------------------------------------------------
    |
    | Seluruh akun demo memakai kata sandi ini. Nilainya wajib diisi minimal
    | 12 karakter saat seeder dijalankan dan tidak boleh ditulis di kode.
    |
    */

    'password' => env('DEMO_SEED_PASSWORD'),

];
