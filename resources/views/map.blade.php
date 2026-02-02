<!DOCTYPE html>
<html lang="tr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Akıllı Durak - Mobile Selection Fix</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />

    <style>
        body,
        html {
            margin: 0;
            padding: 0;
            height: 100%;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow: hidden;
            touch-action: none;
        }

        #map {
            height: 100vh;
            width: 100%;
            z-index: 1;
        }

        .leaflet-popup-content-wrapper {
            border-radius: 12px;
            padding: 0;
            overflow: hidden;
        }

        .leaflet-popup-content {
            margin: 0;
        }

        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        .fade-in {
            animation: fadeIn 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* İKONLAR */
        .gps-pulse {
            background: rgba(249, 115, 22, 0.4);
            border-radius: 50%;
            height: 30px;
            width: 30px;
            position: absolute;
            left: 50%;
            top: 50%;
            margin: -15px 0 0 -15px;
            animation: pulsate 2s infinite;
            border: 2px solid white;
            pointer-events: none;
        }

        .target-pulse {
            background: rgba(220, 38, 38, 0.4);
            border-radius: 50%;
            height: 30px;
            width: 30px;
            position: absolute;
            left: 50%;
            top: 50%;
            margin: -15px 0 0 -15px;
            animation: pulsate 2s infinite;
            border: 2px solid white;
            pointer-events: none;
        }

        @keyframes pulsate {
            0% {
                transform: scale(1);
                opacity: 0.8;
            }

            100% {
                transform: scale(2.5);
                opacity: 0;
            }
        }

        .bus-stop-icon {
            background: #2563eb;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid white;
            box-shadow: 0 3px 6px rgba(0, 0, 0, 0.4);
            font-size: 12px;
            transition: transform 0.2s;
        }

        .bus-stop-icon:hover {
            transform: scale(1.2);
            background: #1d4ed8;
            z-index: 999 !important;
        }

        .edit-active {
            background-color: #ffffff !important;
            border-color: #2563eb !important;
            border-style: solid !important;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.2);
            transform: scale(1.02);
        }

        .placeholder-text {
            color: #9ca3af;
            font-style: italic;
        }

        .drag-handle-area {
            display: none;
        }

        @media (max-width: 768px) {
            .drag-handle-area {
                display: flex;
                justify-content: center;
                align-items: center;
                height: 30px;
                width: 100%;
                touch-action: none;
                cursor: grab;
            }

            .drag-handle-bar {
                width: 40px;
                height: 5px;
                background-color: #cbd5e1;
                border-radius: 99px;
            }

            .panel-animate {
                transition: height 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            }
        }
    </style>
</head>

<body class="bg-gray-100 font-sans">

    <div id="map"></div>

    <div id="ana-panel" class="
        fixed z-[999] bg-white/95 backdrop-blur-xl flex flex-col shadow-[0_-5px_30px_rgba(0,0,0,0.15)] border-t border-gray-200 panel-animate
        bottom-0 left-0 w-full rounded-t-[2rem] h-[45vh] pb-0
        md:top-4 md:left-4 md:w-96 md:h-auto md:max-h-[90vh] md:rounded-2xl md:border md:bottom-auto md:pb-5 md:shadow-2xl
    " onclick="event.stopPropagation()">

        <div class="drag-handle-area" id="drag-handle">
            <div class="drag-handle-bar"></div>
        </div>

        <div class="flex-1 overflow-y-auto no-scrollbar px-5 pb-5 flex flex-col gap-3" id="panel-content">

            <h1 class="text-2xl font-black text-blue-800 flex items-center gap-2 tracking-tight">
                <i class="fa-solid fa-bus-simple text-blue-600"></i> Kütahya Ulaşım
            </h1>

            <div class="relative group flex-shrink-0">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fa-solid fa-search text-gray-400 group-focus-within:text-blue-500 transition-colors"></i>
                </div>
                <input type="text" id="arama-input"
                    class="block w-full pl-10 pr-10 py-3 border border-gray-300 rounded-xl leading-5 bg-gray-50 placeholder-gray-400 focus:outline-none focus:bg-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm text-sm"
                    placeholder="Yer veya Durak Ara..." autocomplete="off" onfocus="aramaOdaklandi()">

                <div id="arama-loading" class="absolute inset-y-0 right-0 pr-3 flex items-center hidden pointer-events-none">
                    <i class="fa-solid fa-circle-notch fa-spin text-blue-500"></i>
                </div>
                <div id="arama-sonuclari" class="absolute z-50 mt-1 w-full bg-white shadow-xl max-h-48 rounded-xl py-1 text-base overflow-auto no-scrollbar border border-gray-100 hidden"></div>
            </div>

            <div class="flex gap-2">
                <button onclick="konumumuBul()" id="gps-btn" class="flex-1 bg-white text-blue-600 py-3 rounded-xl text-sm hover:bg-blue-50 font-bold transition-all flex items-center justify-center gap-2 border border-blue-200 shadow-sm active:scale-95">
                    <i class="fa-solid fa-location-crosshairs"></i> Konum
                </button>
                <button onclick="gpsIptal()" id="gps-cancel-btn" class="hidden w-12 bg-red-50 text-red-500 rounded-xl border border-red-200 hover:bg-red-100 flex items-center justify-center transition-all active:scale-95">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <div class="flex flex-col gap-2 relative">
                <button onclick="yerDegistir()" class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 z-10 bg-white border border-gray-200 rounded-full w-9 h-9 flex items-center justify-center text-gray-500 hover:text-blue-600 hover:border-blue-300 shadow-md transition-all active:rotate-180">
                    <i class="fa-solid fa-arrow-right-arrow-left transform rotate-90 text-sm"></i>
                </button>

                <div id="baslangic-kutu" onclick="moduAktiflestir('baslangic')" class="bg-gray-50 p-3.5 rounded-xl border-2 border-dashed border-gray-300 cursor-pointer transition-all active:bg-gray-100">
                    <div class="flex justify-between items-center mb-1">
                        <div class="text-[10px] uppercase font-bold text-green-600">Nereden?</div>
                        <div class="text-[10px] text-gray-400"><i class="fa-solid fa-pen"></i></div>
                    </div>
                    <div id="baslangic-text" class="text-sm font-medium text-gray-500 italic truncate">Seçilmedi</div>
                </div>

                <div id="bitis-kutu" onclick="moduAktiflestir('bitis')" class="bg-gray-50 p-3.5 rounded-xl border-2 border-dashed border-gray-300 cursor-pointer transition-all active:bg-gray-100">
                    <div class="flex justify-between items-center mb-1">
                        <div class="text-[10px] uppercase font-bold text-red-600">Nereye?</div>
                        <div class="text-[10px] text-gray-400"><i class="fa-solid fa-pen"></i></div>
                    </div>
                    <div id="bitis-text" class="text-sm font-medium text-gray-500 italic truncate">Haritaya Tıkla</div>
                </div>
            </div>

            <button onclick="tamamenTemizle()" id="temizle-btn" class="hidden w-full bg-red-50 text-red-600 py-3.5 rounded-xl text-sm hover:bg-red-100 font-bold transition-all flex items-center justify-center gap-2 border border-red-100 active:scale-95 shadow-sm">
                <i class="fa-solid fa-trash-can"></i> Rotayı Temizle
            </button>

            <div id="sonuc-kutusu" class="hidden fade-in pb-12">
                <h3 class="font-bold text-gray-800 text-sm mb-3 border-b border-gray-100 pb-2 flex items-center gap-2 pt-2">
                    <i class="fa-solid fa-route text-blue-500"></i> Rotalar
                </h3>
                <div id="sonuc-metni" class="space-y-4"></div>
            </div>
        </div>
    </div>

    <div id="bilgi-toast" class="fixed top-6 left-1/2 transform -translate-x-1/2 bg-gray-800/90 backdrop-blur-sm text-white px-5 py-2.5 rounded-full text-xs font-bold shadow-2xl z-[9999] opacity-0 transition-opacity pointer-events-none w-max max-w-[90%] text-center border border-white/10">
        <i class="fa-solid fa-computer-mouse"></i> Konum seçin
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
        var map = L.map('map', {
            zoomControl: false
        }).setView([39.420556, 29.985278], 13);
        L.control.zoom({
            position: 'topright'
        }).addTo(map);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap'
        }).addTo(map);

        var secilenBaslangic = null,
            secilenBitis = null;
        var kullaniciMarker = null,
            hedefMarker = null,
            baslangicMarker = null,
            bitisMarker = null;
        var rotaCizgisi = null,
            rotaCizgisi2 = null,
            yuruyusCizgisiStart = null,
            yuruyusCizgisiEnd = null;
        var tumDuraklarData = [],
            markerHafizasi = {};
        var sureYurumeStart = 0,
            sureYurumeEnd = 0;
        var searchTimeout = null,
            aktifMod = null;

        const COLOR_BUS = '#2563eb';
        const COLOR_WALK_START = '#f97316';
        const COLOR_WALK_END = '#dc2626';

        // --- MOBİL SÜRÜKLEME ---
        const panel = document.getElementById('ana-panel');
        const handle = document.getElementById('drag-handle');
        let startY, startHeight, isDragging = false;

        handle.addEventListener('touchstart', (e) => {
            isDragging = true;
            startY = e.touches[0].clientY;
            startHeight = panel.offsetHeight;
            panel.classList.remove('panel-animate');
        }, {
            passive: true
        });

        document.addEventListener('touchmove', (e) => {
            if (!isDragging) return;
            const deltaY = startY - e.touches[0].clientY;
            let newHeight = startHeight + deltaY;
            const minHeight = window.innerHeight * 0.15;
            const maxHeight = window.innerHeight * 0.95;
            if (newHeight > minHeight && newHeight < maxHeight) panel.style.height = `${newHeight}px`;
        }, {
            passive: true
        });

        document.addEventListener('touchend', () => {
            if (!isDragging) return;
            isDragging = false;
            panel.classList.add('panel-animate');
        });

        function panelBoyutlandir(yuzde) {
            if (window.innerWidth < 768) panel.style.height = yuzde + "vh";
        }

        function haritaSigdir(bounds) {
            if (window.innerWidth < 768) {
                const panelHeight = document.getElementById('ana-panel').offsetHeight;
                map.fitBounds(bounds, {
                    paddingBottomRight: [0, panelHeight + 50],
                    paddingTopLeft: [20, 20]
                });
            } else {
                map.fitBounds(bounds, {
                    padding: [50, 50]
                });
            }
        }

        // --- VERİ YÜKLEME ---
        function verileriYukle() {
            fetch('/api/stops').then(res => res.json()).then(data => {
                if (data.status === 'error' || !data.data) return;
                tumDuraklarData = data.data;
                tumDuraklarData.forEach(stop => {
                    var myIcon = L.divIcon({
                        className: 'custom-div-icon',
                        html: `<div class="bus-stop-icon w-8 h-8"><i class="fa-solid fa-bus text-base"></i></div>`,
                        iconSize: [32, 32],
                        iconAnchor: [16, 16]
                    });
                    var marker = L.marker([stop.lat, stop.lng], {
                        icon: myIcon
                    }).addTo(map);
                    markerHafizasi[stop.id] = marker;
                    marker.bindPopup(`
                        <div class="text-center bg-white min-w-[160px]">
                            <div class="bg-blue-600 text-white p-2 font-bold text-sm rounded-t-lg mb-2">🚏 ${stop.name}</div>
                            <div class="flex flex-col gap-2 p-2">
                                <button onclick="manuelSecimYap('baslangic', ${stop.lat}, ${stop.lng}, '${stop.name}')" class="bg-green-100 text-green-700 py-2 px-3 rounded-lg text-xs font-bold hover:bg-green-200 border border-green-300 w-full shadow-sm">📍 Başlangıç Yap</button>
                                <button onclick="manuelSecimYap('bitis', ${stop.lat}, ${stop.lng}, '${stop.name}')" class="bg-red-100 text-red-700 py-2 px-3 rounded-lg text-xs font-bold hover:bg-red-200 border border-red-300 w-full shadow-sm">🏁 Varış Yap</button>
                            </div>
                        </div>`);
                });
            });
        }
        verileriYukle();

        // --- ARAMA SONUÇLARINI İŞLEME (FIXED) ---
        const aramaInput = document.getElementById('arama-input');
        const sonucListesi = document.getElementById('arama-sonuclari');
        const loadingIcon = document.getElementById('arama-loading');

        aramaInput.addEventListener('input', function(e) {
            const aranan = e.target.value.toLowerCase();
            sonucListesi.innerHTML = '';
            if (aranan.length < 2) {
                sonucListesi.classList.add('hidden');
                return;
            }

            const yerelSonuclar = tumDuraklarData.filter(durak => durak.name.toLowerCase().includes(aranan));
            yerelSonuclar.forEach(durak => ekleAramaSonucu(durak.name, durak.lat, durak.lng, 'durak', durak.id));
            sonucListesi.classList.remove('hidden');

            if (aranan.length > 3) {
                clearTimeout(searchTimeout);
                loadingIcon.classList.remove('hidden');
                searchTimeout = setTimeout(() => {
                    fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${aranan} Kütahya&limit=3`)
                        .then(response => response.json())
                        .then(data => {
                            loadingIcon.classList.add('hidden');
                            if (data.length > 0) {
                                if (yerelSonuclar.length > 0) sonucListesi.innerHTML += `<div class="px-4 py-1 text-[10px] text-gray-400 font-bold bg-gray-50 uppercase border-y border-gray-100">Diğer Yerler</div>`;
                                data.forEach(yer => ekleAramaSonucu(yer.display_name.split(',')[0], yer.lat, yer.lon, 'mekan', null));
                            }
                        }).catch(err => loadingIcon.classList.add('hidden'));
                }, 500);
            }
        });

        // --- BURASI DÜZELTİLDİ: Durak seçince de direkt atama yapıyor ---
        function ekleAramaSonucu(isim, lat, lng, tip, id) {
            const div = document.createElement('div');
            div.className = "cursor-pointer px-4 py-2 hover:bg-blue-50 text-gray-700 border-b border-gray-50 flex items-center gap-2 last:border-0";
            let ikon = tip === 'durak' ? `<i class="fa-solid fa-bus text-blue-500"></i>` : `<i class="fa-solid fa-location-dot text-purple-500"></i>`;
            div.innerHTML = `${ikon} <span class="truncate">${isim}</span>`;

            div.onclick = () => {
                // 1. Oraya Uç
                map.flyTo([lat, lng], 16, {
                    duration: 1.5
                });

                // 2. Hangi mod aktifse veya hangisi boşsa oraya ata
                var hedefMod = aktifMod || (secilenBaslangic ? 'bitis' : 'baslangic');

                // 3. Durak da olsa, Mekan da olsa GÖRSEL ÇİZ (Direkt Seçim)
                // Durak ise yürüme yolu 0 olur (mantıken), mekan ise hesaplanır.
                // gorselCiz fonksiyonumuz zaten mesafeyi hesaplıyor.
                // Eğer tam durak üstüyse mesafe 0 çıkacağı için sorun yok.
                // Ancak "Durak" seçildiyse yürüme olmaması daha doğru (direkt içinde varsayılır).
                // Bunu 'tip' parametresi ile kontrol edelim.
                var yuruHesapla = (tip === 'mekan'); // Sadece mekan ise yürüme hesapla

                gorselCiz(hedefMod, lat, lng, yuruHesapla, isim);

                // 4. Modu İlerlet
                if (hedefMod === 'baslangic') {
                    moduAktiflestir('bitis');
                } else {
                    aktifMod = null;
                    gorselGuncelle();
                }

                // 5. Temizlik
                aramaInput.value = '';
                sonucListesi.classList.add('hidden');
            };
            sonucListesi.appendChild(div);
        }

        // --- GÖRSEL ÇİZİM ---
        function gorselCiz(tip, lat, lng, otomatik, isimOverride = null) {
            temizleSpesifik(tip);
            var enYakin = bulEnYakinDurak(lat, lng);
            if (!enYakin.durak) return;
            var d = enYakin.durak,
                m = enYakin.mesafe,
                sure = Math.ceil(m / 80);
            var isim = isimOverride || (otomatik ? "Seçilen Konum" : d.name);
            var iconHTML, lineColor, popupText, marker;

            // Eğer "Durak" seçildiyse (otomatik=false), mesafeyi ve süreyi 0 yap
            if (!otomatik) {
                m = 0;
                sure = 0;
            }

            if (tip === 'baslangic') {
                iconHTML = `<div class="gps-pulse"></div><div class="gps-center"></div>`;
                lineColor = COLOR_WALK_START;
                popupText = `<b class="text-orange-600">${m}m</b><br>durağa yürü`;
                sureYurumeStart = sure;
            } else {
                iconHTML = `<div class="target-pulse"></div><div class="target-center"><i class="fa-solid fa-flag"></i></div>`;
                lineColor = COLOR_WALK_END;
                popupText = `<b class="text-red-600">${m}m</b><br>varışa yürü`;
                sureYurumeEnd = sure;
            }

            var icon = L.divIcon({
                className: 'custom-icon',
                html: iconHTML,
                iconSize: [30, 30],
                iconAnchor: [15, 15]
            });
            var marker = L.marker([lat, lng], {
                icon: icon
            }).addTo(map);

            // Yürüme Yolu Çiz (Sadece otomatik ve mesafe > 0 ise)
            if (otomatik && m > 0) {
                var latlngs = [
                    [lat, lng],
                    [d.lat, d.lng]
                ];
                var line = L.polyline(latlngs, {
                    color: lineColor,
                    dashArray: '10, 10',
                    weight: 4,
                    opacity: 0.8
                }).addTo(map);
                line.bindPopup(popupText, {
                    className: 'info-popup',
                    closeButton: false,
                    autoClose: false
                }).openPopup();
                if (tip === 'baslangic') {
                    yuruyusCizgisiStart = line;
                    baslangicMarker = marker;
                } else {
                    yuruyusCizgisiEnd = line;
                    bitisMarker = marker;
                }
            } else {
                if (tip === 'baslangic') baslangicMarker = "durak";
                else bitisMarker = "durak";
            }

            if (tip === 'baslangic') secilenBaslangic = {
                lat: d.lat,
                lng: d.lng,
                isim: isim
            };
            else secilenBitis = {
                lat: d.lat,
                lng: d.lng,
                isim: isim
            };
            rotaHesapla();
        }

        // --- ROTA HESAPLA ---
        function rotaHesapla() {
            if (!secilenBaslangic || !secilenBitis) return;
            document.getElementById('sonuc-kutusu').classList.add('hidden');
            if (rotaCizgisi) map.removeLayer(rotaCizgisi);
            if (rotaCizgisi2) map.removeLayer(rotaCizgisi2);
            document.getElementById('temizle-btn').classList.remove('hidden');

            fetch(`/api/route?from_lat=${secilenBaslangic.lat}&from_lng=${secilenBaslangic.lng}&to_lat=${secilenBitis.lat}&to_lng=${secilenBitis.lng}`)
                .then(res => res.json()).then(data => {
                    var kutu = document.getElementById('sonuc-kutusu');
                    var metinDiv = document.getElementById('sonuc-metni');
                    kutu.classList.remove('hidden');
                    panelBoyutlandir(70);

                    if (data.options && data.options.length > 0) {
                        var rota = data.options[0];
                        var toplamSure = parseInt(rota.duration_min) + sureYurumeStart + sureYurumeEnd;
                        var group;

                        // ROZETLER
                        var rozetlerHTML = '<div class="flex items-center gap-1 mb-2 overflow-x-auto pb-1 no-scrollbar">';
                        if (sureYurumeStart > 0) rozetlerHTML += `<div class="bg-orange-100 text-orange-600 px-2 py-1 rounded text-[10px] font-bold whitespace-nowrap flex-shrink-0"><i class="fa-solid fa-person-walking"></i> ${sureYurumeStart}'</div><i class="fa-solid fa-chevron-right text-[10px] text-gray-300 flex-shrink-0"></i>`;
                        if (rota.type === 'transfer') {
                            rozetlerHTML += `<div class="bg-blue-600 text-white px-2 py-1 rounded text-[10px] font-bold whitespace-nowrap flex-shrink-0"><i class="fa-solid fa-bus"></i> ${rota.leg1.line_name.split(' ')[0]}</div><i class="fa-solid fa-chevron-right text-[10px] text-gray-300 flex-shrink-0"></i><div class="bg-gray-100 text-gray-600 px-2 py-1 rounded text-[10px] font-bold whitespace-nowrap flex-shrink-0"><i class="fa-solid fa-shuffle"></i> Aktarma</div><i class="fa-solid fa-chevron-right text-[10px] text-gray-300 flex-shrink-0"></i><div class="bg-blue-600 text-white px-2 py-1 rounded text-[10px] font-bold whitespace-nowrap flex-shrink-0"><i class="fa-solid fa-bus"></i> ${rota.leg2.line_name.split(' ')[0]}</div>`;
                        } else {
                            rozetlerHTML += `<div class="bg-blue-600 text-white px-2 py-1 rounded text-[10px] font-bold whitespace-nowrap flex-shrink-0"><i class="fa-solid fa-bus"></i> ${rota.line_name.split(' ')[0]}</div>`;
                        }
                        if (sureYurumeEnd > 0) rozetlerHTML += `<i class="fa-solid fa-chevron-right text-[10px] text-gray-300 flex-shrink-0"></i><div class="bg-red-100 text-red-600 px-2 py-1 rounded text-[10px] font-bold whitespace-nowrap flex-shrink-0"><i class="fa-solid fa-person-walking"></i> ${sureYurumeEnd}'</div>`;
                        rozetlerHTML += '</div>';

                        // KART
                        if (rota.type === 'transfer') {
                            var transferDuragi = tumDuraklarData.find(d => d.name === rota.transfer_stop);
                            if (transferDuragi) {
                                rotaCizgisi = L.polyline([
                                    [secilenBaslangic.lat, secilenBaslangic.lng],
                                    [transferDuragi.lat, transferDuragi.lng]
                                ], {
                                    color: COLOR_BUS,
                                    weight: 6,
                                    opacity: 0.9
                                }).addTo(map);
                                rotaCizgisi2 = L.polyline([
                                    [transferDuragi.lat, transferDuragi.lng],
                                    [secilenBitis.lat, secilenBitis.lng]
                                ], {
                                    color: COLOR_BUS,
                                    weight: 6,
                                    opacity: 0.9
                                }).addTo(map);
                                group = new L.featureGroup([rotaCizgisi, rotaCizgisi2]);
                            } else {
                                rotaCizgisi = L.polyline([
                                    [secilenBaslangic.lat, secilenBaslangic.lng],
                                    [secilenBitis.lat, secilenBitis.lng]
                                ], {
                                    color: 'purple',
                                    weight: 5
                                }).addTo(map);
                                group = new L.featureGroup([rotaCizgisi]);
                            }
                            metinDiv.innerHTML = `<div class="bg-white p-4 rounded-xl border-l-[6px] border-blue-600 shadow-md mb-3 hover:shadow-lg transition cursor-pointer relative overflow-hidden">${rozetlerHTML}<div class="flex justify-between items-start mb-2"><div class="font-black text-gray-800 text-lg leading-tight">${rota.line_name}</div><div class="text-right flex-shrink-0 ml-2"><div class="text-lg font-bold text-blue-600">${toplamSure} dk</div><div class="text-[10px] text-gray-400">Toplam</div></div></div><div class="flex flex-col gap-0 relative pl-2 border-l border-dashed border-gray-200 ml-1"><div class="flex items-start gap-3 mb-2"><div class="w-3 h-3 rounded-full bg-blue-500 border-2 border-white shadow-sm -ml-[7px] mt-1"></div><div class="pb-1"><div class="text-xs font-bold text-gray-700">${rota.from}</div><div class="text-[10px] text-gray-500">${rota.leg1.duration_min} dk otobüs</div></div></div><div class="flex items-start gap-3 mb-2"><div class="w-3 h-3 rounded-full bg-purple-500 border-2 border-white shadow-sm -ml-[7px] mt-1"></div><div class="pb-1"><div class="text-xs font-bold text-purple-600 bg-purple-50 px-2 py-0.5 rounded">Aktarma: ${rota.transfer_stop}</div></div></div><div class="flex items-start gap-3"><div class="w-3 h-3 rounded-full bg-red-500 border-2 border-white shadow-sm -ml-[7px] mt-1"></div><div class="pb-1"><div class="text-xs font-bold text-gray-700">${rota.to}</div><div class="text-[10px] text-gray-500">${rota.leg2.duration_min} dk otobüs</div></div></div></div></div>`;
                        } else {
                            rotaCizgisi = L.polyline([
                                [secilenBaslangic.lat, secilenBaslangic.lng],
                                [secilenBitis.lat, secilenBitis.lng]
                            ], {
                                color: COLOR_BUS,
                                weight: 6,
                                opacity: 0.9
                            }).addTo(map);
                            group = new L.featureGroup([rotaCizgisi]);
                            metinDiv.innerHTML = `<div class="bg-white p-4 rounded-xl border-l-[6px] border-blue-600 shadow-md mb-3 hover:shadow-lg transition cursor-pointer">${rozetlerHTML}<div class="font-black text-gray-800 text-lg mb-1">${rota.line_name}</div><div class="text-xs text-gray-500 mb-3 flex items-center gap-1"><span class="font-semibold truncate max-w-[100px]">${rota.from}</span> <i class="fa-solid fa-arrow-right text-[10px]"></i> <span class="font-semibold truncate max-w-[100px]">${rota.to}</span></div><div class="grid grid-cols-3 gap-0 border-t border-gray-100 pt-3"><div class="text-center border-r border-gray-100"><div class="text-[9px] text-gray-400 font-bold uppercase tracking-wider">DURAK</div><div class="font-bold text-gray-700">${rota.stops_count}</div></div><div class="text-center border-r border-gray-100"><div class="text-[9px] text-gray-400 font-bold uppercase tracking-wider">MESAFE</div><div class="font-bold text-gray-700">${rota.distance_km} km</div></div><div class="text-center"><div class="text-[9px] text-green-500 font-bold uppercase tracking-wider">SÜRE</div><div class="font-bold text-green-600">${toplamSure} dk</div></div></div></div>`;
                        }

                        if (baslangicMarker && baslangicMarker !== "durak") group.addLayer(baslangicMarker);
                        if (bitisMarker && bitisMarker !== "durak") group.addLayer(bitisMarker);
                        haritaSigdir(group.getBounds());

                    } else {
                        metinDiv.innerHTML = `<div class="text-center text-gray-400 p-4"><i class="fa-solid fa-ban mb-1"></i><br>Uygun rota bulunamadı.</div>`;
                    }
                });
        }

        // --- STANDART FONKSİYONLAR ---
        function moduAktiflestir(mod) {
            aktifMod = mod;
            gorselGuncelle();
            var toast = document.getElementById('bilgi-toast');
            toast.style.opacity = '1';
            toast.innerHTML = mod === 'baslangic' ? '<i class="fa-solid fa-location-dot"></i> Başlangıç seçin' : '<i class="fa-solid fa-flag-checkered"></i> Varış seçin';
        }
        document.addEventListener('click', function(event) {
            var panel = document.getElementById('ana-panel');
            if (!panel.contains(event.target) && aktifMod !== null) {}
        });

        function gorselGuncelle() {
            var bKutu = document.getElementById('baslangic-kutu');
            var vKutu = document.getElementById('bitis-kutu');
            var bText = document.getElementById('baslangic-text');
            var vText = document.getElementById('bitis-text');
            bKutu.className = "bg-gray-50 p-3 rounded-xl border-2 border-dashed border-gray-300 cursor-pointer hover:border-green-400 transition-all group relative";
            vKutu.className = "bg-gray-50 p-3 rounded-xl border-2 border-dashed border-gray-300 cursor-pointer hover:border-red-400 transition-all group relative";
            if (secilenBaslangic) {
                bText.innerText = secilenBaslangic.isim;
                bText.className = "text-sm font-bold text-green-800 truncate";
                bKutu.classList.remove('border-dashed');
                bKutu.classList.add('border-green-500', 'bg-green-50');
            } else {
                bText.innerText = "Seçilmedi";
                bText.className = "text-sm font-medium text-gray-500 italic truncate";
            }
            if (secilenBitis) {
                vText.innerText = secilenBitis.isim;
                vText.className = "text-sm font-bold text-red-800 truncate";
                vKutu.classList.remove('border-dashed');
                vKutu.classList.add('border-red-500', 'bg-red-50');
            } else {
                vText.innerText = "Haritaya Tıkla";
                vText.className = "text-sm font-medium text-gray-500 italic truncate";
            }
            if (aktifMod === 'baslangic') {
                bKutu.classList.add('edit-active');
                bText.innerText = "Yeni Konum Seçin...";
                bText.classList.add('placeholder-text');
                document.getElementById('arama-input').focus();
            } else if (aktifMod === 'bitis') {
                vKutu.classList.add('edit-active');
                vText.innerText = "Yeni Konum Seçin...";
                vText.classList.add('placeholder-text');
                document.getElementById('arama-input').focus();
            } else {
                document.getElementById('bilgi-toast').style.opacity = '0';
            }
        }

        function aramaOdaklandi() {
            if (aktifMod === null) {
                if (!secilenBaslangic) moduAktiflestir('baslangic');
                else moduAktiflestir('bitis');
            }
        }
        map.on('click', function(e) {
            if (aktifMod === null) {
                if (!secilenBaslangic) aktifMod = 'baslangic';
                else aktifMod = 'bitis';
            }
            gorselCiz(aktifMod, e.latlng.lat, e.latlng.lng, true);
            aktifMod = null;
            gorselGuncelle();
        });

        function manuelSecimYap(tip, lat, lng, isim) {
            aktifMod = tip;
            gorselCiz(tip, lat, lng, false, isim);
            aktifMod = null;
            gorselGuncelle();
            map.closePopup();
        }

        function temizleSpesifik(tip) {
            if (rotaCizgisi) map.removeLayer(rotaCizgisi);
            if (rotaCizgisi2) map.removeLayer(rotaCizgisi2);
            document.getElementById('sonuc-kutusu').classList.add('hidden');
            if (tip === 'baslangic') {
                if (baslangicMarker && baslangicMarker !== "durak") map.removeLayer(baslangicMarker);
                if (yuruyusCizgisiStart) map.removeLayer(yuruyusCizgisiStart);
                if (kullaniciMarker) map.removeLayer(kullaniciMarker);
                kullaniciMarker = null;
                baslangicMarker = null;
                yuruyusCizgisiStart = null;
            } else {
                if (bitisMarker && bitisMarker !== "durak") map.removeLayer(bitisMarker);
                if (yuruyusCizgisiEnd) map.removeLayer(yuruyusCizgisiEnd);
                if (hedefMarker) map.removeLayer(hedefMarker);
                hedefMarker = null;
                bitisMarker = null;
                yuruyusCizgisiEnd = null;
            }
        }

        function tamamenTemizle() {
            if (rotaCizgisi) map.removeLayer(rotaCizgisi);
            if (rotaCizgisi2) map.removeLayer(rotaCizgisi2);
            if (baslangicMarker && baslangicMarker !== "durak") map.removeLayer(baslangicMarker);
            if (bitisMarker && bitisMarker !== "durak") map.removeLayer(bitisMarker);
            if (yuruyusCizgisiStart) map.removeLayer(yuruyusCizgisiStart);
            if (yuruyusCizgisiEnd) map.removeLayer(yuruyusCizgisiEnd);
            if (kullaniciMarker) map.removeLayer(kullaniciMarker);
            if (hedefMarker) map.removeLayer(hedefMarker);
            secilenBaslangic = null;
            secilenBitis = null;
            baslangicMarker = null;
            bitisMarker = null;
            rotaCizgisi = null;
            rotaCizgisi2 = null;
            yuruyusCizgisiStart = null;
            yuruyusCizgisiEnd = null;
            kullaniciMarker = null;
            hedefMarker = null;
            sureYurumeStart = 0;
            sureYurumeEnd = 0;
            aktifMod = null;
            gorselGuncelle();
            document.getElementById('sonuc-kutusu').classList.add('hidden');
            document.getElementById('temizle-btn').classList.add('hidden');
            panelKucult();
            map.flyTo([39.420556, 29.985278], 13);
        }

        function konumumuBul() {
            var btn = document.getElementById('gps-btn');
            btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin"></i>`;
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    btn.innerHTML = `<i class="fa-solid fa-check"></i> Konum`;
                    gorselCiz('baslangic', position.coords.latitude, position.coords.longitude, true, "📍 Mevcut Konum");
                    map.setView([position.coords.latitude, position.coords.longitude], 15);
                    aktifMod = null;
                    gorselGuncelle();
                }, function(error) {
                    alert("Konum alınamadı.");
                });
            } else {
                alert("GPS desteklenmiyor.");
            }
        }

        function yerDegistir() {
            if (!secilenBaslangic && !secilenBitis) return;
            var eskiBaslangic = secilenBitis;
            var eskiBitis = secilenBaslangic;
            var eskiSureBas = sureYurumeEnd;
            var eskiSureBit = sureYurumeStart;
            tamamenTemizle();
            if (eskiBaslangic) {
                gorselCiz('baslangic', eskiBaslangic.lat, eskiBaslangic.lng, (eskiSureBas > 0), eskiBaslangic.isim);
            }
            if (eskiBitis) {
                gorselCiz('bitis', eskiBitis.lat, eskiBitis.lng, (eskiSureBit > 0), eskiBitis.isim);
            }
            gorselGuncelle();
        }

        function bulEnYakinDurak(lat, lng) {
            var enYakin = null,
                enKisa = 999999;
            tumDuraklarData.forEach(durak => {
                var mesafe = getDistanceFromLatLonInKm(lat, lng, durak.lat, durak.lng);
                if (mesafe < enKisa) {
                    enKisa = mesafe;
                    enYakin = durak;
                }
            });
            return {
                durak: enYakin,
                mesafe: Math.round(enKisa * 1000)
            };
        }

        function getDistanceFromLatLonInKm(lat1, lon1, lat2, lon2) {
            var R = 6371;
            var dLat = deg2rad(lat2 - lat1);
            var dLon = deg2rad(lon2 - lon1);
            var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(deg2rad(lat1)) * Math.cos(deg2rad(lat2)) * Math.sin(dLon / 2) * Math.sin(dLon / 2);
            var c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            return R * c;
        }

        function deg2rad(deg) {
            return deg * (Math.PI / 180);
        }
    </script>
</body>

</html>