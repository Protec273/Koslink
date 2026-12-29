<?php

return [
    'required' => ':Attribute wajib diisi.', 'email' => 'Masukkan alamat email yang valid.',
    'unique' => ':Attribute sudah digunakan.', 'in' => 'Pilihan :attribute tidak sesuai.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.', 'integer' => ':Attribute harus berupa bilangan bulat.',
    'string' => ':Attribute harus berupa teks.', 'current_password' => 'Kata sandi saat ini salah.',
    'regex' => 'Format :attribute tidak valid.', 'exists' => ':Attribute tidak tersedia.',
    'min' => ['string' => ':Attribute minimal :min karakter.', 'numeric' => ':Attribute minimal :min.'],
    'max' => ['string' => ':Attribute maksimal :max karakter.', 'numeric' => ':Attribute maksimal :max.', 'file' => 'Ukuran :attribute maksimal :max KB.'],
    'between' => ['numeric' => ':Attribute harus antara :min dan :max.'],
    'image' => ':Attribute harus berupa gambar.', 'mimes' => 'Gunakan berkas :values.',
    'date' => 'Tanggal tidak valid.', 'after_or_equal' => ':Attribute minimal :date.',
    'attributes' => ['name' => 'nama', 'phone' => 'nomor telepon', 'password' => 'kata sandi', 'current_password' => 'kata sandi saat ini', 'price' => 'harga', 'starts_at' => 'tanggal masuk', 'months' => 'durasi', 'image' => 'foto', 'area' => 'lokasi', 'owner_id' => 'pemilik kos', 'distance' => 'jarak', 'description' => 'deskripsi', 'type' => 'tipe kos', 'address' => 'alamat', 'size' => 'ukuran', 'room_id' => 'kamar', 'role' => 'peran'],
];
