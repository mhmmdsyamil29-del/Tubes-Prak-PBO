<?php

namespace Database\Seeders;

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun demo berpassword lemah tidak boleh masuk server produksi.
        if (app()->isProduction()) {
            $this->command?->warn('Seeder demo dilewati di environment production.');

            return;
        }

        $accounts = [
            ['Admin Promotor', 'admin@konser.test', UserRole::Admin],
            ['Petugas Gate', 'petugas@konser.test', UserRole::Petugas],
            ['Budi Pembeli', 'pembeli@konser.test', UserRole::Pembeli],
        ];

        foreach ($accounts as [$name, $email, $role]) {
            $user = User::firstOrNew(['email' => $email]);
            $user->forceFill(['name' => $name, 'password' => 'password', 'role' => $role])->save();
        }

        // Semua nama artis dan venue di bawah ini fiktif.
        $events = [
            ['Senja Kala: Tur Pulang', 'senja-kala-tur-pulang', 'Senja Kala', 'Gedung Cakrawala', 'Jakarta', 30],
            ['Festival Gelombang Utara', 'festival-gelombang-utara', 'Gelombang Utara & Kawan-kawan', 'Lapangan Samudra', 'Surabaya', 60],
            ['Rimba Nada Akustik', 'rimba-nada-akustik', 'Rimba Nada', 'Balai Anggrek', 'Bandung', 90],
        ];

        foreach ($events as [$title, $slug, $artist, $venue, $city, $days]) {
            $event = Event::firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'artist' => $artist,
                'venue' => $venue,
                'city' => $city,
                'starts_at' => now()->addDays($days)->setTime(19, 0),
                'description' => "Konser {$artist} di {$venue}, {$city}. Pintu dibuka 2 jam sebelum acara.",
                'status' => EventStatus::Published,
                'max_per_user' => 4,
            ]);

            foreach ([['VIP', 750000, 100], ['CAT 1', 450000, 300], ['Festival', 250000, 1000]] as [$name, $price, $quota]) {
                $event->categories()->firstOrCreate(['name' => $name], compact('price', 'quota'));
            }
        }
    }
}
