<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Stop;
use App\Models\City;
use App\Models\Line;

class StopController extends Controller
{
    public function index()
    {
        $stops = Stop::with('lines')->get();
        return response()->json(['status' => 'success', 'data' => $stops]);
    }

    public function findRoute(Request $request)
    {
        $fromLat = $request->input('from_lat');
        $fromLng = $request->input('from_lng');
        $toLat = $request->input('to_lat');
        $toLng = $request->input('to_lng');

        // 1. Veritabanını yormadan tüm veriyi çek (Kütahya küçük olduğu için performans sorunu olmaz)
        // Hatların duraklarını da 'stops' ile çekiyoruz ki kesişimi bulalım.
        $allStops = Stop::with(['lines.stops'])->get();

        // 2. En Yakın Durakları PHP ile Bul
        $startStop = $this->findClosestStop($allStops, $fromLat, $fromLng);
        $endStop = $this->findClosestStop($allStops, $toLat, $toLng);

        if (!$startStop || !$endStop) {
            return response()->json(['status' => 'error', 'message' => 'Yakında durak bulunamadı.']);
        }

        $routes = [];

        // ---------------------------------------------------------
        // SENARYO A: DİREKT ROTA (Tek Vesait)
        // ---------------------------------------------------------
        foreach ($startStop->lines as $startLine) {
            $endLineMatch = $endStop->lines->firstWhere('id', $startLine->id);

            if ($endLineMatch) {
                $routeData = $this->calculateLeg($startStop, $endStop, $startLine, $endLineMatch);
                if ($routeData) {
                    $routes[] = $routeData;
                }
            }
        }

        // ---------------------------------------------------------
        // SENARYO B: AKTARMALI ROTA (Çift Vesait) - Sadece direkt yoksa veya alternatif olsun diye
        // ---------------------------------------------------------
        if (count($routes) == 0) {
            foreach ($startStop->lines as $sLine) {
                foreach ($endStop->lines as $eLine) {

                    // İki hattın ortak duraklarını bul (Kesişim Kümesi)
                    // Örn: 5 nolu hat ile 9 nolu hattın ortak durağı "Vazo" dur.
                    $commonStops = $sLine->stops->intersect($eLine->stops);

                    foreach ($commonStops as $transferStop) {
                        // Pivot verileri olmadığı için hattı tekrar çekmemiz gerekebilir ama
                        // Collection üzerinden pivot verisine erişmeye çalışalım.

                        // 1. Bacak: Başlangıç -> Transfer
                        // Transfer durağındaki hat bilgilerini tazeleyelim (pivot için)
                        $transferStopFresh = $allStops->firstWhere('id', $transferStop->id);

                        $sLineAtTransfer = $transferStopFresh->lines->firstWhere('id', $sLine->id);
                        $eLineAtTransfer = $transferStopFresh->lines->firstWhere('id', $eLine->id);

                        if ($sLineAtTransfer && $eLineAtTransfer) {
                            $leg1 = $this->calculateLeg($startStop, $transferStopFresh, $sLine, $sLineAtTransfer);
                            $leg2 = $this->calculateLeg($transferStopFresh, $endStop, $eLineAtTransfer, $eLine); // $eLine yerine pivotlu olanı kullanmak gerekebilir

                            // Pivot order kontrolü calculateLeg içinde yapılıyor, null dönerse geçersizdir.
                            if ($leg1 && $leg2) {
                                $totalDuration = $leg1['duration_min'] + $leg2['duration_min'] + 5; // +5 dk aktarma bekleme süresi
                                $totalDistance = $leg1['distance_km'] + $leg2['distance_km'];
                                $totalStops = $leg1['stops_count'] + $leg2['stops_count'];

                                $routes[] = [
                                    'type' => 'transfer',
                                    'line_name' => $sLine->name . ' ➝ ' . $eLine->name,
                                    'line_color' => $sLine->color, // İlk hattın rengi
                                    'line_color_2' => $eLine->color, // İkinci hattın rengi
                                    'transfer_stop' => $transferStopFresh->name,
                                    'from' => $startStop->name,
                                    'to' => $endStop->name,
                                    'stops_count' => $totalStops,
                                    'duration_min' => $totalDuration,
                                    'distance_km' => $totalDistance,
                                    'leg1' => $leg1,
                                    'leg2' => $leg2
                                ];
                                break; // Her hat çifti için en yakın transfer noktasını bulup çıkalım (performans)
                            }
                        }
                    }
                }
            }
        }

        return response()->json([
            'status' => 'success',
            'options' => $routes
        ]);
    }

    // YARDIMCI: Mesafe ve Durak Sayısı Hesaplayıcı
    private function calculateLeg($stopA, $stopB, $lineA, $lineB)
    {
        $orderA = $lineA->pivot->order ?? 0;
        $orderB = $lineB->pivot->order ?? 0;

        if ($orderA != $orderB) {
            $km = $this->calculateDistance($stopA->lat, $stopA->lng, $stopB->lat, $stopB->lng);
            $sure = round(($km / 30) * 60);
            if ($sure < 1) $sure = 1;

            return [
                'type' => 'direct',
                'line_name' => $lineA->name,
                'line_color' => $lineA->color ?? 'blue',
                'from' => $stopA->name,
                'to' => $stopB->name,
                'stops_count' => abs($orderB - $orderA),
                'duration_min' => $sure,
                'distance_km' => round($km, 2)
            ];
        }
        return null;
    }

    private function findClosestStop($stops, $lat, $lng)
    {
        $closest = null;
        $minDist = 999999;
        foreach ($stops as $stop) {
            $dist = $this->calculateDistance($lat, $lng, $stop->lat, $stop->lng);
            if ($dist < $minDist && $dist < 3.0) { // 3 km çap (GPS sapmaları için artırdık)
                $minDist = $dist;
                $closest = $stop;
            }
        }
        return $closest;
    }

    private function calculateDistance($lat1, $lon1, $lat2, $lon2)
    {
        $theta = $lon1 - $lon2;
        $dist = sin(deg2rad($lat1)) * sin(deg2rad($lat2)) +  cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * cos(deg2rad($theta));
        $dist = acos($dist);
        $dist = rad2deg($dist);
        return $dist * 60 * 1.1515 * 1.609344;
    }
}
