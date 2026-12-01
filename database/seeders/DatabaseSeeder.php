<?php

namespace Database\Seeders;

use App\Models\Shop;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun admin: email & password diambil dari .env (ADMIN_EMAIL, ADMIN_PASSWORD)
        $admin = User::firstOrNew(['email' => env('ADMIN_EMAIL', 'admin@pitline.test')]);
        $admin->name = 'Admin PitLine';
        $admin->password = env('ADMIN_PASSWORD', 'ganti-password-ini');
        $admin->role = 'admin';
        $admin->save();

        $shops = [
            ['Sinar Jaya Motor', 'Batam Centre', 'Jl. Engku Putri No. 12', 4.9, 412, 1.2, '08.00–17.00', 'shop1.jpg', ['Honda', 'Yamaha', 'Injeksi']],
            ['Bengkel Abah Speed', 'Nagoya', 'Jl. Imam Bonjol, Komp. Nagoya Hill', 4.8, 305, 3.4, '09.00–21.00', 'shop2.jpg', ['Semua merek', 'Modifikasi']],
            ['Tiban Motor Care', 'Tiban', 'Jl. Gajah Mada, Tiban Indah', 4.7, 188, 5.1, '08.00–18.00', 'shop3.jpg', ['Yamaha', 'CVT', 'Ban']],
            ['Rizky Jaya Teknik', 'Batu Aji', 'Jl. Letjen Suprapto, Batu Aji', 4.8, 240, 9.8, '08.30–17.30', 'shop4.jpg', ['Honda', 'Suzuki', 'Turun mesin']],
            ['Piayu Motor Garage', 'Sei Beduk', 'Jl. Raya Piayu, Sei Beduk', 4.6, 97, 12.3, '08.00–17.00', 'shop5.jpg', ['Semua merek', 'Kelistrikan']],
            ['Bengkong Racing Shop', 'Bengkong', 'Jl. Bengkong Laut No. 8', 4.7, 163, 4.0, '10.00–22.00', 'shop6.jpg', ['Kawasaki', 'Sport', 'Injeksi']],
            ['Baloi Prima Motor', 'Lubuk Baja', 'Jl. Bunga Raya, Baloi Indah', 4.9, 276, 1.8, '08.00–18.00', 'shop7.jpg', ['Honda', 'Matic', 'Ganti oli']],
            ['Sekupang Service Center', 'Sekupang', 'Jl. RE Martadinata No. 24', 4.7, 142, 7.6, '08.00–17.30', 'shop8.jpg', ['Yamaha', 'Suzuki', 'CVT']],
            ['Mega Legenda Garage', 'Batam Centre', 'Ruko Mega Legenda Blok B2 No. 5', 4.8, 319, 2.3, '08.30–20.00', 'shop9.jpg', ['Semua merek', 'Injeksi', 'Rem']],
            ['Nongsa Pitstop Motor', 'Nongsa', 'Jl. Hang Tuah, Sambau, Nongsa', 4.6, 118, 11.4, '08.00–17.00', 'shop10.jpg', ['Honda', 'Yamaha', 'Ban']],
            ['Jodoh Jaya Mekanik', 'Nagoya', 'Jl. Raja Ali Haji, Sungai Jodoh', 4.8, 214, 3.9, '09.00–20.00', 'shop11.jpg', ['Semua merek', 'Kelistrikan', 'CVT']],
            ['Sagulung Karya Motor', 'Batu Aji', 'Jl. Brigjen Katamso, Sagulung', 4.7, 155, 10.5, '08.00–18.00', 'shop12.jpg', ['Honda', 'Turun mesin', 'Ban']],
        ];

        foreach ($shops as [$name, $area, $address, $rating, $reviews, $km, $hours, $image, $tags]) {
            Shop::updateOrCreate(['name' => $name], compact('area', 'address', 'rating', 'reviews', 'hours', 'image', 'tags') + ['distance_km' => $km]);
        }
    }
}
