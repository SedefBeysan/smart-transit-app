<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\City;
use App\Models\Stop;
use App\Models\Line;
use Illuminate\Support\Facades\DB;

class TransportSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Temizlik
        DB::statement('TRUNCATE TABLE line_stop RESTART IDENTITY CASCADE');
        DB::statement('TRUNCATE TABLE stops RESTART IDENTITY CASCADE');
        DB::statement('TRUNCATE TABLE lines RESTART IDENTITY CASCADE');
        DB::statement('TRUNCATE TABLE cities RESTART IDENTITY CASCADE');

        $kutahya = City::create(['name' => 'Kütahya']);

        // --- 2. DURAKLAR (GERÇEK NOKTALAR) ---

        // MERKEZ GÖBEK
        $vazo = Stop::create(['city_id' => $kutahya->id, 'name' => 'Vazo (Merkez)', 'lat' => 39.419172, 'lng' => 29.985275]);
        $eskiOtogar = Stop::create(['city_id' => $kutahya->id, 'name' => 'Eski Otogar', 'lat' => 39.422500, 'lng' => 29.991000]);
        $valilik = Stop::create(['city_id' => $kutahya->id, 'name' => 'Valilik', 'lat' => 39.416000, 'lng' => 29.982000]);

        // ESKİŞEHİR YOLU HATTI (Kuzey)
        $seraAvm = Stop::create(['city_id' => $kutahya->id, 'name' => 'Sera Kütahya AVM', 'lat' => 39.434817, 'lng' => 29.996346]);
        $otogar = Stop::create(['city_id' => $kutahya->id, 'name' => 'Kütahya Otogar', 'lat' => 39.442439, 'lng' => 30.006066]);
        $perli = Stop::create(['city_id' => $kutahya->id, 'name' => 'Perli Sapağı', 'lat' => 39.452000, 'lng' => 30.015000]);
        $transfer = Stop::create(['city_id' => $kutahya->id, 'name' => 'Transfer İstasyonu (Kırgıllı)', 'lat' => 39.495000, 'lng' => 30.085000]);

        // KAMPÜS YOLU (Batı)
        $kirazpinar = Stop::create(['city_id' => $kutahya->id, 'name' => 'Kirazpınar', 'lat' => 39.465000, 'lng' => 29.930000]);
        $kampus = Stop::create(['city_id' => $kutahya->id, 'name' => 'DPÜ Merkez Kampüs', 'lat' => 39.480069, 'lng' => 29.899308]);
        $dumlupinarMh = Stop::create(['city_id' => $kutahya->id, 'name' => 'Dumlupınar Mh. (Stadyum)', 'lat' => 39.428000, 'lng' => 29.975000]);

        // GÜNEY HATTI (Zafertepe & Bahçelievler)
        $zafertepe = Stop::create(['city_id' => $kutahya->id, 'name' => 'Zafertepe Meydan', 'lat' => 39.402000, 'lng' => 29.998000]);
        $bahcelievler = Stop::create(['city_id' => $kutahya->id, 'name' => 'Bahçelievler Mh.', 'lat' => 39.412000, 'lng' => 29.975000]);

        // DOĞU/YÜKSEK HATTI (Okmeydanı)
        $okmeydani = Stop::create(['city_id' => $kutahya->id, 'name' => 'Okmeydanı', 'lat' => 39.414000, 'lng' => 29.965000]);
        $borekciler = Stop::create(['city_id' => $kutahya->id, 'name' => 'Börekçiler Mh.', 'lat' => 39.418000, 'lng' => 29.975000]);


        // --- 3. HATLAR VE RENKLERİ ---

        $hat15 = Line::create(['name' => '15 - Transfer İstasyonu', 'color' => 'black']);
        $hat7 = Line::create(['name' => '7 - Merkez Kampüs', 'color' => 'red']);
        $hat7B = Line::create(['name' => '7B - Dumlupınar & Kampüs', 'color' => 'blue']);
        $hat5 = Line::create(['name' => '5 - Bahçelievler', 'color' => 'green']);
        $hat9 = Line::create(['name' => '9 - Okmeydanı & Otogar', 'color' => 'purple']);
        $hat27 = Line::create(['name' => '27 - Zafertepe & Otogar', 'color' => 'orange']);


        // --- 4. GÜZERGAHLAR (ROTA MANTIKLARI) ---

        // ⚫ HAT 15 (SİYAH): Transfer Hattı
        // Şehri boydan boya geçer.
        $hat15->stops()->attach($vazo->id, ['order' => 1]);
        $hat15->stops()->attach($seraAvm->id, ['order' => 2]);
        $hat15->stops()->attach($otogar->id, ['order' => 3]);
        $hat15->stops()->attach($perli->id, ['order' => 4]);
        $hat15->stops()->attach($transfer->id, ['order' => 5]);

        // 🔴 HAT 7 (KIRMIZI): Kampüs Ekspres
        // Eski Otogardan başlar, anayoldan kampüse gider.
        $hat7->stops()->attach($eskiOtogar->id, ['order' => 1]);
        $hat7->stops()->attach($vazo->id, ['order' => 2]);
        $hat7->stops()->attach($seraAvm->id, ['order' => 3]);
        $hat7->stops()->attach($otogar->id, ['order' => 4]);
        $hat7->stops()->attach($kirazpinar->id, ['order' => 5]);
        $hat7->stops()->attach($kampus->id, ['order' => 6]);

        // 🔵 HAT 7B (MAVİ): Dumlupınar Mahallesi
        // Dumlupınar Mahallesinin içinden geçer, sonra kampüse bağlanır.
        $hat7B->stops()->attach($dumlupinarMh->id, ['order' => 1]);
        $hat7B->stops()->attach($vazo->id, ['order' => 2]);
        $hat7B->stops()->attach($seraAvm->id, ['order' => 3]);
        $hat7B->stops()->attach($kampus->id, ['order' => 4]);

        // 🟢 HAT 5 (YEŞİL): Bahçelievler Ringi
        // Zafertepe -> Bahçelievler -> Vazo
        $hat5->stops()->attach($zafertepe->id, ['order' => 1]);
        $hat5->stops()->attach($bahcelievler->id, ['order' => 2]);
        $hat5->stops()->attach($vazo->id, ['order' => 3]);

        // 🟣 HAT 9 (MOR): Okmeydanı İniş
        // Tepeden iner, Vazo'dan geçer, Otogara gider.
        $hat9->stops()->attach($okmeydani->id, ['order' => 1]);
        $hat9->stops()->attach($borekciler->id, ['order' => 2]);
        $hat9->stops()->attach($vazo->id, ['order' => 3]);
        $hat9->stops()->attach($otogar->id, ['order' => 4]);

        // 🟠 HAT 27 (TURUNCU): Zafertepe - Otogar
        // Şehrin güneyinden kuzeyine tam hat.
        $hat27->stops()->attach($zafertepe->id, ['order' => 1]);
        $hat27->stops()->attach($vazo->id, ['order' => 2]);
        $hat27->stops()->attach($seraAvm->id, ['order' => 3]);
        $hat27->stops()->attach($otogar->id, ['order' => 4]);
    }
}
