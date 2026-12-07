<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pesan Validasi
    |--------------------------------------------------------------------------
    |
    | Hanya kunci yang dipakai formulir aplikasi yang diterjemahkan di sini.
    | Kunci lain jatuh ke bahasa cadangan (APP_FALLBACK_LOCALE) sehingga
    | berkas ini tidak perlu menyalin seluruh kamus bawaan.
    |
    */

    'confirmed' => ':attribute dan konfirmasinya tidak sama.',
    'current_password' => 'Password saat ini salah.',
    'email' => ':attribute harus berupa alamat email yang sah.',
    'image' => ':attribute harus berupa gambar.',
    'max' => [
        'file' => ':attribute tidak boleh lebih dari :max kilobyte.',
    ],
    'mimes' => ':attribute harus berupa berkas berjenis: :values.',
    'min' => [
        'string' => ':attribute minimal :min karakter.',
    ],
    'required' => ':attribute wajib diisi.',
    'string' => ':attribute harus berupa teks.',
    'unique' => ':attribute sudah terdaftar.',
    'uploaded' => ':attribute gagal diunggah.',

    /*
    |--------------------------------------------------------------------------
    | Nama Atribut
    |--------------------------------------------------------------------------
    */

    'attributes' => [
        'avatar' => 'foto profil',
        'email' => 'email',
        'name' => 'nama',
        'password' => 'kata sandi',
        'whatsapp_number' => 'nomor WhatsApp',
    ],

];
