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

  // Jam operasional lapangan
  'opening_hour' => 8,
  'closing_hour' => 22,

  // Zona waktu operasional
  'timezone' => 'Asia/Jakarta',

  // Status reservasi yang memblokir jadwal
  'blocking_statuses' => [
    'menunggu_pembayaran',
    'dipesan',
    'selesai',
  ],

];
