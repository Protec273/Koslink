<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\Property;
use App\Models\Rate;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Rate::current();
        $features = collect(['WiFi', 'AC', 'Kamar mandi dalam', 'Kasur', 'Meja belajar', 'Dapur', 'Parkir motor', 'CCTV', 'Kipas angin'])
            ->map(fn ($name) => Facility::firstOrCreate(compact('name'))->id);
        if (! app()->environment('local', 'testing')) {
            return;
        }
        foreach (['student' => ['Nadia Putri', 'mahasiswa'], 'admin' => ['Arya Pratama', 'admin'], 'owner' => ['Rina Utami', 'owner']] as $role => [$name,$email]) {
            $user = User::firstOrCreate(['email' => $email.'@koslink.test'], ['role' => $role, 'name' => $name, 'phone' => '080000000000', 'password' => 'KosLink123!']);
        }
        $data = [
            ['Kos Griya Ayu', 'Gonilan', 'Putri', 450, 850000, 'Jl. Duwet No. 12', 'Kamar terang dengan perabot kayu dan meja belajar di dekat jendela. Ada dapur bersama dan tempat parkir di halaman.', [0, 1, 2, 3, 4, 5, 6]],
            ['Kos Aruna Residence', 'Pabelan', 'Putra', 700, 950000, 'Jl. Garuda Mas No. 8', 'Kamar berpendingin udara dengan jendela lebar menghadap taman. Gerbang dilengkapi CCTV dan tersedia area parkir motor.', [0, 1, 2, 3, 4, 6, 7]],
            ['Kos Nawasena', 'Gonilan', 'Campur', 850, 750000, 'Jl. Menco Raya No. 5', 'Kamar sejuk dengan banyak cahaya alami. Lemari dan meja belajar sudah tersedia. Penghuni bisa menggunakan dapur bersama.', [0, 2, 3, 4, 5, 6, 8]],
            ['Kos Putri Kirana', 'Kartanegara', 'Putri', 1100, 800000, 'Jl. Melati No. 18', 'Kamar bernuansa hangat dengan kasur, lemari dan ruang belajar. Lingkungan tenang dengan teras untuk bersantai.', [0, 1, 2, 3, 4, 6]],
            ['Kos Langit Biru', 'Pabelan', 'Putra', 1200, 650000, 'Jl. Yos Sudarso No. 16', 'Kamar sederhana dengan meja belajar dan akses WiFi. Dapur dan area parkir motor dapat digunakan bersama.', [0, 3, 4, 5, 6, 8]],
            ['Kos Aksara Living', 'Gonilan', 'Campur', 600, 1250000, 'Jl. Menco Raya No. 27', 'Kamar minimalis beraksen kayu dengan pendingin udara, kamar mandi pribadi dan banyak ruang penyimpanan.', [0, 1, 2, 3, 4, 6, 7]],
            ['Kos Seruni', 'Karangasem', 'Putri', 1700, 1100000, 'Jl. Sawo No. 29', 'Kamar dengan dua tempat tidur dan jendela menghadap halaman. Cocok untuk tinggal bersama teman kuliah.', [0, 1, 2, 3, 5, 6]],
            ['Kos Bumi Asri', 'Makamhaji', 'Putra', 2100, 550000, 'Jl. Mawar No. 7', 'Pilihan hemat dengan tempat tidur, lemari dan meja. Tersedia area jemur dan parkir motor di halaman.', [0, 3, 4, 6, 8]],
            ['Kos Teduh House', 'Karangasem', 'Campur', 1600, 900000, 'Jl. Merpati No. 6', 'Kamar dengan tanaman hias, jendela besar dan meja belajar. Ada dapur bersama dan koneksi WiFi.', [0, 1, 2, 3, 4, 5]],
        ];
        foreach ($data as $i => [$name,$area,$type,$distance,$price,$address,$description,$ids]) {
            $p = Property::firstOrCreate(['name' => $name, 'owner_id' => $user->id], compact('area', 'type', 'distance', 'address', 'description') + ['status' => 'approved', 'image' => '/images/kos'.($i + 1).'.webp']);
            if (! $p->wasRecentlyCreated) {
                continue;
            }
            $p->facilities()->sync(array_map(fn ($i) => $features[$i], $ids));
            foreach (['A01', 'A02', 'B01'] as $k => $number) {
                $p->rooms()->create(['name' => $number, 'size' => $k === 2 ? '3 × 4 m' : '3 × 3 m', 'price' => $price + ($k === 2 ? 150000 : 0), 'enabled' => $i % 2 === 0 || $k !== 1]);
            }
        }
    }
}
