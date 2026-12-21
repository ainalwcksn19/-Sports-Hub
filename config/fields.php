<?php

return [

  // Jenis olahraga yang tersedia
  'types' => [
    'Futsal',
    'Badminton',
    'Basket',
    'Mini Soccer',
    'Voli',
    'Tenis',
  ],

  // Fasilitas
  'facilities' => [
    'Area parkir',
    'Toilet',
    'Ruang ganti',
    'Lampu penerangan',
    'Area tunggu',
    'Tribun penonton',
    'Loker',
    'Kamar mandi',
    'Wi-Fi',
    'Kantin',
    'Mushola',
    'CCTV',
  ],

  // Jam operasional lapangan
  'opening_hour' => 8,
  'closing_hour' => 22,

  // Zona waktu operasional
  'timezone' => 'Asia/Jakarta',

  // Batas pembayaran reservasi online dalam menit
  'payment_timeout_minutes' => 15,

  // Status reservasi yang memblokir jadwal
  'blocking_statuses' => [
    'menunggu_pembayaran',
    'dipesan',
    'selesai',
  ],

];
