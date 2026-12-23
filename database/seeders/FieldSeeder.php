<?php

namespace Database\Seeders;

use App\Models\Field;
use Illuminate\Database\Seeder;

class FieldSeeder extends Seeder
{
    public function run(): void
    {
        // Data awal lapangan olahraga
        $fields = [
            [
                'nama_lama' => 'Futsal Court A',
                'nama' => 'Lapangan Futsal A',
                'jenis' => 'Futsal',
                'tarif_per_jam' => 100000,
                'foto' => 'fields/lapangan_futsal.jpg',
                'deskripsi' => 'Lapangan futsal indoor dengan rumput sintetis yang nyaman untuk latihan dan pertandingan.',
                'fasilitas' => [
                    'Area parkir',
                    'Toilet',
                    'Ruang ganti',
                    'Lampu penerangan',
                    'Area tunggu',
                    'Kantin',
                ],
            ],
            [
                'nama_lama' => 'Futsal Court B',
                'nama' => 'Lapangan Futsal B',
                'jenis' => 'Futsal',
                'tarif_per_jam' => 90000,
                'foto' => 'fields/lapangan_futsal2.jpeg',
                'deskripsi' => 'Lapangan futsal yang cocok untuk latihan rutin dan pertandingan bersama teman.',
                'fasilitas' => [
                    'Area parkir',
                    'Toilet',
                    'Lampu penerangan',
                    'Area tunggu',
                    'Kamar mandi',
                ],
            ],
            [
                'nama_lama' => 'Badminton Court A',
                'nama' => 'Lapangan Badminton',
                'jenis' => 'Badminton',
                'tarif_per_jam' => 50000,
                'foto' => 'fields/lapangan_badminton.webp',
                'deskripsi' => 'Lapangan badminton indoor dengan pencahayaan yang baik untuk menunjang kenyamanan bermain.',
                'fasilitas' => [
                    'Area parkir',
                    'Toilet',
                    'Lampu penerangan',
                    'Area tunggu',
                    'Loker',
                ],
            ],
            [
                'nama_lama' => 'Basket Court A',
                'nama' => 'Lapangan Basket',
                'jenis' => 'Basket',
                'tarif_per_jam' => 150000,
                'foto' => 'fields/lapangan_basket.jpg',
                'deskripsi' => 'Lapangan basket yang dapat digunakan untuk latihan individu maupun pertandingan antartim.',
                'fasilitas' => [
                    'Area parkir',
                    'Toilet',
                    'Lampu penerangan',
                    'Tribun penonton',
                    'Kantin',
                ],
            ],
            [
                'nama_lama' => 'Mini Soccer Court',
                'nama' => 'Lapangan Mini Soccer',
                'jenis' => 'Mini Soccer',
                'tarif_per_jam' => 250000,
                'foto' => 'fields/lapangan_mini_soccer.jpg',
                'deskripsi' => 'Lapangan mini soccer dengan rumput sintetis yang cocok untuk latihan dan pertandingan sepak bola.',
                'fasilitas' => [
                    'Area parkir',
                    'Toilet',
                    'Ruang ganti',
                    'Lampu penerangan',
                    'Tribun penonton',
                    'Mushola',
                    'Kantin',
                ],
            ],
            [
                'nama_lama' => 'Voli Court A',
                'nama' => 'Lapangan Voli',
                'jenis' => 'Voli',
                'tarif_per_jam' => 75000,
                'foto' => 'fields/lapangan_voli.jpg',
                'deskripsi' => 'Lapangan voli yang dapat digunakan untuk latihan, pertandingan, dan kegiatan olahraga bersama.',
                'fasilitas' => [
                    'Area parkir',
                    'Toilet',
                    'Lampu penerangan',
                    'Area tunggu',
                    'Kamar mandi',
                ],
            ],
        ];

        // Memproses setiap data lapangan
        foreach ($fields as $data) {

            // Mencari lapangan berdasarkan nama lama
            $oldField = Field::where('nama', $data['nama_lama'])->first();

            // Mencari lapangan berdasarkan nama baru
            $newField = Field::where('nama', $data['nama'])->first();

            // Mencegah duplikasi nama lapangan
            if ($oldField && $newField && $oldField->id !== $newField->id) {
                throw new \RuntimeException(
                    'Nama lapangan sudah digunakan: ' . $data['nama']
                );
            }

            // Menggunakan data lama atau membuat data lapangan baru
            $field = $oldField ?? $newField ?? new Field([
                'status' => 'aktif',
            ]);

            // Menghapus atribut yang bukan kolom database
            unset($data['nama_lama']);

            // Mengisi dan menyimpan data lapangan
            $field->fill($data);
            $field->save();
        }
    }
}
