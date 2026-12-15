@extends('layouts.pacerhub', ['supportsLightTheme' => true, 'themeAdapt' => true])

@section('title', 'Ruang Lari Tools - PacePro Planner')

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    <style>
        .leaflet-control { display: none; }
        select, select option, select optgroup {
            background-color: var(--rl-surface-2) !important;
            color: var(--rl-text) !important;
        }
        select option:hover, select option:focus, select option:checked {
            background-color: var(--rl-surface-hover) !important;
            color: var(--rl-text) !important;
        }
        select option:disabled {
            color: var(--rl-muted) !important;
        }
    </style>
@endpush

@section('content')
    <div class="rl27-page min-h-screen pt-0 pb-16">
        <section class="rl27-tool-masthead">
            <div class="rl27-container">
                <nav class="rl27-tool-crumb" aria-label="Breadcrumb">
                    <a href="{{ url('/') }}">Beranda</a>
                    <span>/</span>
                    <a href="{{ route('tools.index') }}">Running Tools</a>
                    <span>/</span>
                    <strong>PacePro Planner</strong>
                </nav>
                <div class="rl27-tool-masthead-grid">
                    <div>
                        <h1>PacePro <span class="accent">Strategy Planner.</span></h1>
                        <p>Rancang strategi split pace per kilometer berdasarkan target waktu lomba, strategi negative/positive split, dan profil tanjakan rute GPX.</p>
                    </div>
                    <div class="rl27-mono text-[11px] text-slate-300">
                        Manual · GPX Event · Draw Route
                    </div>
                </div>
            </div>
        </section>

        @include('tools.partials.tool-quickbar', ['active' => 'pace-pro'])

        <div class="rl27-container pt-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- Sidebar Form Controls -->
                <div class="lg:col-span-4 space-y-5 rl27-sticky-aside">
                    <div class="rl27-tool-card">
                        <div class="pb-4 mb-5 border-b border-[var(--rl27-line)]">
                            <span class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">01 / Parameter</span>
                            <h2 class="text-lg font-bold mt-1" style="font-family: var(--rl27-display); color: var(--rl27-text);">
                                Konfigurasi Lomba
                            </h2>
                        </div>

                        <!-- Mode Switcher Tabs -->
                        <div class="flex p-1 bg-rl-surface-2 border border-rl-border rounded-md mb-5">
                            <button type="button" data-pp-tab="manual" class="flex-1 py-2 text-xs sm:text-sm font-bold rounded bg-rl-surface text-rl-text shadow-sm transition-all text-center cursor-pointer">Manual</button>
                            <button type="button" data-pp-tab="gpx" class="flex-1 py-2 text-xs sm:text-sm font-bold rounded text-rl-muted hover:text-rl-text transition-all text-center cursor-pointer">GPX Event</button>
                            <button type="button" data-pp-tab="draw" class="flex-1 py-2 text-xs sm:text-sm font-bold rounded text-rl-muted hover:text-rl-text transition-all text-center cursor-pointer">Gambar Rute</button>
                        </div>

                        <!-- 1. Manual Input Mode -->
                        <div id="pp-input-manual" class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-rl-secondary uppercase tracking-wider mb-1.5">Jarak Lomba</label>
                                <select id="pp-distance-select" class="rl27-tool-field cursor-pointer">
                                    <option value="5">5K (5.0 km)</option>
                                    <option value="10">10K (10.0 km)</option>
                                    <option value="21.0975">Half Marathon (21.1 km)</option>
                                    <option value="42.195">Full Marathon (42.2 km)</option>
                                    <option value="custom">Custom...</option>
                                </select>
                                <input type="number" id="pp-custom-distance" placeholder="Masukkan jarak dalam km" class="hidden mt-2 rl27-tool-field">
                            </div>
                        </div>

                        <!-- 2. GPX Library Mode -->
                        <div id="pp-input-gpx" class="space-y-4 hidden">
                            <div>
                                <label class="block text-xs font-bold text-rl-secondary uppercase tracking-wider mb-1.5">Pilih GPX Event</label>
                                <select id="pp-gpx-library" class="rl27-tool-field cursor-pointer">
                                    <option value="">Pilih GPX dari Event...</option>
                                </select>
                            </div>
                            <button id="pp-gpx-load" type="button" class="rl27-btn rl27-btn-primary w-full" style="min-height: 44px;">
                                Load GPX
                            </button>

                            <div class="pt-3 border-t border-[var(--rl27-line)]">
                                <label class="block text-xs font-bold text-rl-secondary uppercase tracking-wider mb-2">Atau Upload GPX Sendiri</label>
                                <div class="border border-dashed border-[var(--rl27-line-strong)] rounded-md p-4 sm:p-5 text-center hover:border-[var(--rl27-accent-text)] transition cursor-pointer relative" style="background: var(--rl27-card-2);">
                                    <input type="file" id="pp-gpx-file" accept=".gpx" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                                    <div class="text-xs sm:text-sm text-rl-secondary flex items-center justify-center gap-2" id="pp-file-name">
                                        <span>Klik untuk pilih file .gpx</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Draw Route Mode -->
                        <div id="pp-input-draw" class="space-y-4 hidden">
                            <div class="flex gap-2">
                                <input type="text" id="pp-draw-search-input" placeholder="Cari lokasi / kota..." class="rl27-tool-field flex-1" style="min-height: 40px;">
                                <button id="pp-draw-search-btn" type="button" class="rl27-btn rl27-btn-outline shrink-0" style="min-height: 40px; padding: 0 14px;">Cari</button>
                            </div>

                            <div class="rl27-tool-panel space-y-3">
                                <div class="flex items-center justify-between">
                                    <label class="rl27-mono text-[10px]" style="color: var(--rl27-secondary);">Jarak Rute</label>
                                    <span id="pp-draw-dist" class="font-bold text-base sm:text-lg font-mono" style="color: var(--rl27-accent-text);">0.00 km</span>
                                </div>

                                <div class="grid grid-cols-2 gap-2">
                                     <button id="pp-draw-center" type="button" class="rl27-btn rl27-btn-outline" style="min-height: 36px; padding: 0 10px; font-size: 11px;">Center Last</button>
                                     <button id="pp-draw-fit" type="button" class="rl27-btn rl27-btn-outline" style="min-height: 36px; padding: 0 10px; font-size: 11px;">Fit Route</button>
                                </div>

                                <div class="grid grid-cols-3 gap-2">
                                     <button id="pp-draw-undo" type="button" class="rl27-btn rl27-btn-outline" style="min-height: 36px; padding: 0 8px; font-size: 11px;" title="Ctrl+Z">Undo</button>
                                     <button id="pp-draw-redo" type="button" class="rl27-btn rl27-btn-outline" style="min-height: 36px; padding: 0 8px; font-size: 11px;" title="Ctrl+Y">Redo</button>
                                     <button id="pp-draw-clear" type="button" class="rl27-btn rl27-btn-outline text-rose-500" style="min-height: 36px; padding: 0 8px; font-size: 11px;">Reset</button>
                                </div>

                                <label class="flex items-center gap-2 text-xs font-semibold text-rl-secondary cursor-pointer select-none pt-1">
                                    <input type="checkbox" id="pp-draw-road" class="accent-rl-accent rounded" checked>
                                    <span>Ikuti Jalan (Snap to Road)</span>
                                </label>

                                <div class="flex flex-wrap gap-3 text-[10px] text-rl-muted justify-center pt-2 border-t border-[var(--rl27-line)]">
                                     <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-green-500"></span> Start</span>
                                     <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-blue-500"></span> Waypoint</span>
                                     <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-rose-500"></span> Finish</span>
                                </div>
                            </div>
                        </div>

                        <!-- Target Time & Strategy Inputs -->
                        <div class="mt-5 space-y-4 pt-4 border-t border-[var(--rl27-line)]">
                            <div>
                                <label class="block text-xs font-bold text-rl-secondary uppercase tracking-wider mb-1.5">Target Waktu (Jam : Menit : Detik)</label>
                                <div class="grid grid-cols-3 gap-2">
                                    <div>
                                        <input type="number" id="pp-time-h" placeholder="00" min="0" class="rl27-tool-field text-center font-mono">
                                        <span class="text-[10px] text-rl-muted block text-center mt-1 font-mono">Jam</span>
                                    </div>
                                    <div>
                                        <input type="number" id="pp-time-m" placeholder="00" min="0" max="59" class="rl27-tool-field text-center font-mono">
                                        <span class="text-[10px] text-rl-muted block text-center mt-1 font-mono">Menit</span>
                                    </div>
                                    <div>
                                        <input type="number" id="pp-time-s" placeholder="00" min="0" max="59" class="rl27-tool-field text-center font-mono">
                                        <span class="text-[10px] text-rl-muted block text-center mt-1 font-mono">Detik</span>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <div class="flex justify-between items-center mb-1.5">
                                    <label class="block text-xs font-bold text-rl-secondary uppercase tracking-wider">Strategi Pacing</label>
                                    <span id="pp-strategy-label" class="text-xs font-bold font-mono" style="color: var(--rl27-accent-text);">Even Split</span>
                                </div>
                                <input type="range" id="pp-strategy-slider" min="-10" max="10" value="0" step="1" class="w-full h-2 bg-rl-surface-2 border border-rl-border rounded-sm appearance-none cursor-pointer accent-rl-accent">
                                <div class="flex justify-between text-[10px] text-rl-muted mt-1">
                                    <span>Negative Split</span>
                                    <span>Positive Split</span>
                                </div>
                            </div>

                            <div>
                                <div class="flex justify-between items-center mb-1.5">
                                    <label class="block text-xs font-bold text-rl-secondary uppercase tracking-wider">Hill Strategy</label>
                                    <span id="pp-hill-label" class="text-xs font-bold font-mono" style="color: var(--rl27-accent-text);">Normal</span>
                                </div>
                                <input type="range" id="pp-hill-slider" min="-10" max="10" value="0" step="1" class="w-full h-2 bg-rl-surface-2 border border-rl-border rounded-sm appearance-none cursor-pointer accent-rl-accent">
                                <div class="flex justify-between text-[10px] text-rl-muted mt-1">
                                    <span>Agresif di tanjakan</span>
                                    <span>Konservatif di tanjakan</span>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-rl-secondary uppercase tracking-wider mb-2">Map Style</label>
                                <div class="flex p-1 bg-rl-surface-2 border border-rl-border rounded-md">
                                    <button type="button" id="pp-map-style-dark" class="flex-1 py-1.5 text-xs font-bold rounded text-rl-muted hover:text-rl-text transition-all cursor-pointer">Dark</button>
                                    <button type="button" id="pp-map-style-light" class="flex-1 py-1.5 text-xs font-bold rounded bg-rl-surface text-rl-text shadow-sm transition-all cursor-pointer">Light</button>
                                </div>
                            </div>

                            <button id="pp-generate" type="button" class="rl27-btn rl27-btn-primary w-full uppercase tracking-wider">
                                Generate Strategy
                            </button>
                        </div>
                    </div>

                    <!-- Summary Stats Card -->
                    <div id="pp-stats-card" class="rl27-tool-card hidden" style="padding: 18px;">
                        <div class="grid grid-cols-2 gap-3 text-center">
                            <div class="rl27-tool-panel" style="padding: 14px;">
                                <p class="rl27-mono text-[10px]" style="color: var(--rl27-muted);">Average Pace</p>
                                <p class="text-lg sm:text-xl font-bold font-mono mt-1" style="color: var(--rl27-text);" id="pp-avg-pace">--:--</p>
                            </div>
                            <div class="rl27-tool-panel" style="padding: 14px;">
                                <p class="rl27-mono text-[10px]" style="color: var(--rl27-muted);">Total Distance</p>
                                <p class="text-lg sm:text-xl font-bold font-mono mt-1" style="color: var(--rl27-accent-text);" id="pp-total-dist">-- km</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Main Content (Map & Strategy Table) -->
                <div class="lg:col-span-8 flex flex-col gap-5">
                    <!-- Map Box -->
                    <div class="rl27-tool-card p-2 h-[280px] sm:h-[340px] md:h-[400px] relative overflow-hidden">
                        <div id="pp-map" class="w-full h-full rounded-md bg-rl-surface-2"></div>
                        <div class="absolute bottom-3 right-3 z-20 px-2.5 py-1 rounded text-[10px] border border-[var(--rl27-line)]" style="background: var(--rl27-card); color: var(--rl27-secondary);">
                            © OpenStreetMap
                        </div>
                    </div>

                    <!-- Export Actions Buttons -->
                    <div class="flex flex-wrap sm:flex-nowrap justify-between items-center gap-3 w-full" id="pp-export-actions">
                        <span class="rl27-mono text-[11px]" style="color: var(--rl27-muted);">Split Table &amp; Ekspor</span>
                        <div class="flex gap-2.5 w-full sm:w-auto">
                            <button id="pp-export-image" type="button" class="rl27-btn rl27-btn-outline flex-1 sm:flex-none" style="min-height: 40px; padding: 0 16px;">
                                <span>Simpan Gambar</span>
                            </button>
                            <button id="pp-export-csv" type="button" class="rl27-btn rl27-btn-outline flex-1 sm:flex-none" style="min-height: 40px; padding: 0 16px;">
                                <span>Export CSV</span>
                            </button>
                        </div>
                    </div>

                    <!-- Split Table Container -->
                    <div id="pp-capture-area" class="rl27-price-table-wrap">
                        <div class="p-4 border-b border-[var(--rl27-line)] flex justify-between items-center" style="background: var(--rl27-card-2);">
                            <h3 class="text-base font-bold" style="font-family: var(--rl27-display); color: var(--rl27-text);">Split Strategy</h3>
                            <div class="rl27-mono text-[11px] font-semibold" style="color: var(--rl27-accent-text);">PacePro Generated</div>
                        </div>
                        <table class="rl27-price-table" id="pp-pace-table">
                            <thead>
                                <tr>
                                    <th>Split (KM)</th>
                                    <th>Target Pace</th>
                                    <th>Split Time</th>
                                    <th>Cumulative</th>
                                    <th class="text-right">Elev Gain</th>
                                </tr>
                            </thead>
                            <tbody class="font-mono">
                                <tr>
                                    <td colspan="5" class="px-4 py-8 text-center text-xs sm:text-sm" style="color: var(--rl27-muted); font-family: var(--rl27-body);">
                                        Silakan input jarak dan target waktu, lalu klik Generate Strategy.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://html2canvas.hertzen.com/dist/html2canvas.min.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    @include('partials.map-config')
    <script>
        window.RL_PACEPRO_GPX_LIBRARY = @json($gpxFiles);
    </script>
    <script>
        (function () {
            var map;
            var polyline;
            var inputMode = 'manual';
            var gpxData = null;

            // Drawing State
            var drawPoints = [];     // Key points (markers)
            var drawRoutePts = [];   // Full polyline points (including OSRM geometry)
            var drawMarkers = [];
            var drawPolyline = null;
            var drawSeq = 0;
            
            // History State
            var drawHistory = [];
            var drawHistoryIndex = -1;

            var els = {
                tabButtons: document.querySelectorAll('[data-pp-tab]'),
                boxManual: document.getElementById('pp-input-manual'),
                boxGpx: document.getElementById('pp-input-gpx'),
                boxDraw: document.getElementById('pp-input-draw'),
                drawDist: document.getElementById('pp-draw-dist'),
                drawUndo: document.getElementById('pp-draw-undo'),
                drawRedo: document.getElementById('pp-draw-redo'),
                drawClear: document.getElementById('pp-draw-clear'),
                drawRoad: document.getElementById('pp-draw-road'),
                drawSearchInput: document.getElementById('pp-draw-search-input'),
                drawSearchBtn: document.getElementById('pp-draw-search-btn'),
                drawCenter: document.getElementById('pp-draw-center'),
                drawFit: document.getElementById('pp-draw-fit'),
                distanceSelect: document.getElementById('pp-distance-select'),
                customDistance: document.getElementById('pp-custom-distance'),
                gpxFile: document.getElementById('pp-gpx-file'),
                fileName: document.getElementById('pp-file-name'),
                gpxLibrary: document.getElementById('pp-gpx-library'),
                gpxLoad: document.getElementById('pp-gpx-load'),
                timeH: document.getElementById('pp-time-h'),
                timeM: document.getElementById('pp-time-m'),
                timeS: document.getElementById('pp-time-s'),
                strategySlider: document.getElementById('pp-strategy-slider'),
                strategyLabel: document.getElementById('pp-strategy-label'),
                hillSlider: document.getElementById('pp-hill-slider'),
                hillLabel: document.getElementById('pp-hill-label'),
                mapStyleDark: document.getElementById('pp-map-style-dark'),
                mapStyleLight: document.getElementById('pp-map-style-light'),
                generate: document.getElementById('pp-generate'),
                statsCard: document.getElementById('pp-stats-card'),
                avgPace: document.getElementById('pp-avg-pace'),
                totalDist: document.getElementById('pp-total-dist'),
                tableBody: document.querySelector('#pp-pace-table tbody'),
                exportCsv: document.getElementById('pp-export-csv'),
                exportImage: document.getElementById('pp-export-image'),
                captureArea: document.getElementById('pp-capture-area'),
            };

            function isMapStyleLight() {
                return els.mapStyleLight && els.mapStyleLight.getAttribute('data-active') === '1';
            }

            function setMapStyle(isLight) {
                if (isLight) {
                    els.mapStyleLight.setAttribute('data-active', '1');
                    els.mapStyleDark.setAttribute('data-active', '0');
                    els.mapStyleLight.className = 'flex-1 py-1.5 text-xs font-bold rounded bg-rl-surface text-rl-text shadow-sm transition-all cursor-pointer';
                    els.mapStyleDark.className = 'flex-1 py-1.5 text-xs font-bold rounded text-rl-muted hover:text-rl-text transition-all cursor-pointer';
                } else {
                    els.mapStyleDark.setAttribute('data-active', '1');
                    els.mapStyleLight.setAttribute('data-active', '0');
                    els.mapStyleDark.className = 'flex-1 py-1.5 text-xs font-bold rounded bg-rl-surface text-rl-text shadow-sm transition-all cursor-pointer';
                    els.mapStyleLight.className = 'flex-1 py-1.5 text-xs font-bold rounded text-rl-muted hover:text-rl-text transition-all cursor-pointer';
                }
                localStorage.setItem('paceProMapStyle', isLight ? 'light' : 'dark');
            }

            function switchMode(mode) {
                inputMode = mode;
                els.tabButtons.forEach(function (b) {
                    var active = b.getAttribute('data-pp-tab') === mode;
                    b.className = active
                        ? 'flex-1 py-2 text-xs sm:text-sm font-bold rounded bg-rl-surface text-rl-text shadow-sm transition-all text-center cursor-pointer'
                        : 'flex-1 py-2 text-xs sm:text-sm font-bold rounded text-rl-muted hover:text-rl-text transition-all text-center cursor-pointer';
                });
                els.boxManual.classList.add('hidden');
                els.boxGpx.classList.add('hidden');
                els.boxDraw.classList.add('hidden');

                if (mode === 'manual') els.boxManual.classList.remove('hidden');
                else if (mode === 'gpx') els.boxGpx.classList.remove('hidden');
                else if (mode === 'draw') els.boxDraw.classList.remove('hidden');
                
                // Clear map layers when switching modes to avoid confusion
                if (map) {
                    if (polyline) map.removeLayer(polyline);
                    if (drawPolyline) map.removeLayer(drawPolyline);
                    drawMarkers.forEach(function(m) { map.removeLayer(m); });
                    setTimeout(function() { map.invalidateSize(); }, 150);
                }
                
                // Restore logic
                if (mode === 'gpx' && gpxData) showGpxOnMap(gpxData.points);
                if (mode === 'draw') {
                    if (drawPolyline) drawPolyline.addTo(map);
                    drawMarkers.forEach(function(m) { m.addTo(map); });
                }
            }

            function haversineKm(p1, p2) {
                return getDistanceKm(p1.lat, p1.lng || p1.lon, p2.lat, p2.lng || p2.lon);
            }

            function osrmRoute(waypoints) {
                var coords = waypoints.map(function (p) { return (p.lng||p.lon).toFixed(6) + ',' + p.lat.toFixed(6); }).join(';');
                var token = window.RL_MAPBOX_TOKEN;
                if (token) {
                    var mapboxUrl = 'https://api.mapbox.com/directions/v5/mapbox/walking/' + coords + '?geometries=geojson&overview=full&steps=false&access_token=' + token;
                    return fetch(mapboxUrl, { headers: { 'Accept': 'application/json' } })
                        .then(function (r) {
                            if (!r.ok) throw new Error('Mapbox route failed');
                            return r.json();
                        })
                        .then(function (data) {
                            if (!data.routes || !data.routes[0]) throw new Error('No route');
                            var coords = data.routes[0].geometry.coordinates;
                            return coords.map(function (c) { return { lat: c[1], lng: c[0] }; });
                        })
                        .catch(function (err) {
                            console.warn('Mapbox routing failed, falling back to OSRM:', err);
                            return fetchOsrmFallback(coords);
                        });
                } else {
                    return fetchOsrmFallback(coords);
                }
            }

            function fetchOsrmFallback(coords) {
                var url = 'https://router.project-osrm.org/route/v1/foot/' + coords + '?overview=full&geometries=geojson&steps=false';
                return fetch(url, { headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (json) {
                        if (!json.routes || !json.routes[0]) throw new Error('No route');
                        var coords = json.routes[0].geometry.coordinates;
                        return coords.map(function (c) { return { lat: c[1], lng: c[0] }; });
                    });
            }

            function deg2rad(deg) { return deg * (Math.PI / 180); }
            function getDistanceKm(lat1, lon1, lat2, lon2) {
                var R = 6371;
                var dLat = deg2rad(lat2 - lat1);
                var dLon = deg2rad(lon2 - lon1);
                var a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                    Math.cos(deg2rad(lat1)) * Math.cos(deg2rad(lat2)) *
                    Math.sin(dLon / 2) * Math.sin(dLon / 2);
                var c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                return R * c;
            }

            function formatTime(seconds) {
                var h = Math.floor(seconds / 3600);
                var m = Math.floor((seconds % 3600) / 60);
                var s = Math.floor(seconds % 60);
                if (h > 0) return h + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
                return m + ':' + String(s).padStart(2, '0');
            }

            function strategyLabel(val) {
                if (val === 0) return 'Even Split (Steady)';
                if (val < 0) return 'Negative Split ' + val + '% (Start Slow)';
                return 'Positive Split +' + val + '% (Start Fast)';
            }

            function hillLabel(val) {
                if (val === 0) return 'Normal';
                if (val < 0) return 'Agresif ' + Math.abs(val) + '/10';
                return 'Konservatif ' + val + '/10';
            }

            function parseGpxText(gpxText) {
                var parser = new DOMParser();
                var xmlDoc = parser.parseFromString(gpxText, 'text/xml');
                var trkpts = xmlDoc.getElementsByTagName('trkpt');
                var points = [];
                var totalDist = 0;
                for (var i = 0; i < trkpts.length; i++) {
                    var lat = parseFloat(trkpts[i].getAttribute('lat'));
                    var lon = parseFloat(trkpts[i].getAttribute('lon'));
                    var eleNodes = trkpts[i].getElementsByTagName('ele');
                    var ele = eleNodes && eleNodes.length > 0 ? parseFloat(eleNodes[0].textContent) : 0;
                    if (i > 0) {
                        totalDist += getDistanceKm(points[i - 1].lat, points[i - 1].lon, lat, lon);
                    }
                    points.push({ lat: lat, lon: lon, ele: ele, distFromStart: totalDist });
                }
                return { points: points, totalDist: totalDist };
            }

            function showGpxOnMap(points) {
                if (!map) return;
                var latlngs = points.map(function (p) { return [p.lat, p.lon]; });
                if (polyline) map.removeLayer(polyline);
                var isLight = isMapStyleLight();
                var color = isLight ? '#E60000' : '#CCFF00';

                polyline = L.polyline(latlngs, { color: color, weight: 4 }).addTo(map);
                map.fitBounds(polyline.getBounds());
            }

            function handleGpxUpload(file) {
                if (!file) return;
                els.fileName.textContent = file.name;
                var reader = new FileReader();
                reader.onload = function (e) {
                    gpxData = parseGpxText(String(e.target.result || ''));
                    showGpxOnMap(gpxData.points);
                    alert('GPX Loaded! Total Distance: ' + gpxData.totalDist.toFixed(2) + ' km');
                };
                reader.readAsText(file);
            }

            function fillGpxLibrary() {
                if (!els.gpxLibrary) return;
                var items = Array.isArray(window.RL_PACEPRO_GPX_LIBRARY) ? window.RL_PACEPRO_GPX_LIBRARY : [];
                items.forEach(function (it) {
                    var opt = document.createElement('option');
                    opt.value = String(it.id);
                    var left = it.event_name ? (it.event_name + ' - ') : '';
                    var d = it.distance_km ? (Number(it.distance_km).toFixed(2) + ' km') : '';
                    opt.textContent = left + (it.title || 'GPX') + (d ? (' (' + d + ')') : '');
                    els.gpxLibrary.appendChild(opt);
                });
            }

            function loadGpxFromLibrary() {
                var id = els.gpxLibrary.value;
                if (!id) return;
                var items = Array.isArray(window.RL_PACEPRO_GPX_LIBRARY) ? window.RL_PACEPRO_GPX_LIBRARY : [];
                var found = items.find(function (x) { return String(x.id) === String(id); });
                if (!found || !found.download_url) return;
                fetch(found.download_url, { headers: { 'Accept': 'application/gpx+xml,text/xml,text/plain' } })
                    .then(function (r) { return r.text(); })
                    .then(function (text) {
                        gpxData = parseGpxText(text);
                        showGpxOnMap(gpxData.points);
                        alert('GPX Loaded! Total Distance: ' + gpxData.totalDist.toFixed(2) + ' km');
                    })
                    .catch(function () {
                        alert('Gagal load GPX.');
                    });
            }

            function rebuildDrawLine() {
                if (drawPolyline) map.removeLayer(drawPolyline);
                drawMarkers.forEach(function(m) { map.removeLayer(m); });
                drawMarkers = [];

                if (drawRoutePts.length === 0) {
                    els.drawDist.textContent = '0.00 km';
                    return;
                }

                var latlngs = drawRoutePts.map(function(p) { return [p.lat, p.lng||p.lon]; });
                var isLight = isMapStyleLight();
                var color = isLight ? '#E60000' : '#CCFF00';
                
                drawPolyline = L.polyline(latlngs, { color: color, weight: 4 }).addTo(map);

                // Add markers
                drawPoints.forEach(function(p, idx) {
                    var color = '#3b82f6'; // Default Blue
                    var radius = 6;
                    if (idx === 0) { color = '#22c55e'; radius = 7; } // Start Green
                    else if (idx === drawPoints.length - 1) { color = '#ef4444'; radius = 7; } // End Red

                    var m = L.circleMarker([p.lat, p.lng||p.lon], {
                        radius: radius,
                        color: '#fff',
                        weight: 2,
                        fillColor: color,
                        fillOpacity: 1
                    }).addTo(map);
                    drawMarkers.push(m);
                });

                var dist = 0;
                for(var i=1; i<drawRoutePts.length; i++) {
                    dist += haversineKm(drawRoutePts[i-1], drawRoutePts[i]);
                }
                els.drawDist.textContent = dist.toFixed(2) + ' km';
            }

            function updateDrawRoute(skipRoute) {
                drawSeq++;
                var seq = drawSeq;
                
                if (drawPoints.length < 2) {
                    drawRoutePts = drawPoints.slice();
                    rebuildDrawLine();
                    return;
                }

                // Optimization: if simple mode or just restoring, maybe skip?
                // But for "Ikuti Jalan", we must route.
                if (els.drawRoad.checked && !skipRoute) {
                    els.drawDist.textContent = 'Routing...';
                    osrmRoute(drawPoints)
                        .then(function(pts) {
                            if (seq !== drawSeq) return;
                            drawRoutePts = pts;
                            rebuildDrawLine();
                        })
                        .catch(function() {
                            if (seq !== drawSeq) return;
                            drawRoutePts = drawPoints.slice(); // Fallback
                            rebuildDrawLine();
                        });
                } else {
                    // Direct line (Manual or Fallback)
                    // Note: If we just Undid, we might want to re-route if needed.
                    // But if 'skipRoute' is passed (e.g. strict manual), handle accordingly.
                    // Actually for Undo/Redo we should always re-route if 'drawRoad' is checked.
                    if (els.drawRoad.checked) {
                         // Copy-paste logic to force route
                        els.drawDist.textContent = 'Routing...';
                        osrmRoute(drawPoints)
                            .then(function(pts) {
                                if (seq !== drawSeq) return;
                                drawRoutePts = pts;
                                rebuildDrawLine();
                            })
                            .catch(function() {
                                if (seq !== drawSeq) return;
                                drawRoutePts = drawPoints.slice(); 
                                rebuildDrawLine();
                            });
                    } else {
                        drawRoutePts = drawPoints.slice();
                        rebuildDrawLine();
                    }
                }
            }

            // Undo/Redo & Search Functions
            function commitDrawState() {
                // Remove future history
                if (drawHistoryIndex < drawHistory.length - 1) {
                    drawHistory = drawHistory.slice(0, drawHistoryIndex + 1);
                }
                drawHistory.push(JSON.parse(JSON.stringify(drawPoints)));
                drawHistoryIndex++;
            }

            function performUndo() {
                if (drawHistoryIndex > 0) {
                    drawHistoryIndex--;
                    drawPoints = JSON.parse(JSON.stringify(drawHistory[drawHistoryIndex]));
                    updateDrawRoute();
                }
            }

            function performRedo() {
                if (drawHistoryIndex < drawHistory.length - 1) {
                    drawHistoryIndex++;
                    drawPoints = JSON.parse(JSON.stringify(drawHistory[drawHistoryIndex]));
                    updateDrawRoute();
                }
            }
            
            function searchLocation() {
                var q = els.drawSearchInput.value;
                if (!q) return;
                els.drawSearchBtn.textContent = '...';
                fetch('https://nominatim.openstreetmap.org/search?format=json&q=' + encodeURIComponent(q))
                    .then(function(r){ return r.json(); })
                    .then(function(data){
                        els.drawSearchBtn.textContent = 'Cari';
                        if (data && data.length > 0) {
                            var lat = parseFloat(data[0].lat);
                            var lon = parseFloat(data[0].lon);
                            map.setView([lat, lon], 14);
                        } else {
                            alert('Lokasi tidak ditemukan');
                        }
                    })
                    .catch(function(){
                        els.drawSearchBtn.textContent = 'Cari';
                    });
            }

            function calculatePlan() {
                var h = parseInt(els.timeH.value || '0', 10) || 0;
                var m = parseInt(els.timeM.value || '0', 10) || 0;
                var s = parseInt(els.timeS.value || '0', 10) || 0;
                var totalTargetSeconds = (h * 3600) + (m * 60) + s;
                if (totalTargetSeconds === 0) {
                    alert('Mohon masukkan target waktu!');
                    return;
                }

                var totalDistance = 0;
                var elevationProfile = [];

                if (inputMode === 'manual') {
                    var selectVal = els.distanceSelect.value;
                    if (selectVal === 'custom') totalDistance = parseFloat(els.customDistance.value || '0');
                    else totalDistance = parseFloat(selectVal);
                    for (var i = 0; i < Math.ceil(totalDistance); i++) elevationProfile.push(0);
                } else if (inputMode === 'draw') {
                    if (drawRoutePts.length < 2) { alert('Gambar rute dulu.'); return; }
                    totalDistance = 0;
                    for(var i=1; i<drawRoutePts.length; i++) {
                        totalDistance += haversineKm(drawRoutePts[i-1], drawRoutePts[i]);
                    }
                    // Elevation for draw mode is flat for now
                    for (var i = 0; i < Math.ceil(totalDistance); i++) elevationProfile.push(0);
                } else {
                    if (!gpxData) { alert('Pilih GPX dulu.'); return; }
                    totalDistance = gpxData.totalDist;
                    var currentKm = 1;
                    var kmGain = 0;
                    var lastEle = gpxData.points[0] ? gpxData.points[0].ele : 0;
                    gpxData.points.forEach(function (p) {
                        if (p.distFromStart >= currentKm) {
                            elevationProfile.push(kmGain);
                            kmGain = 0;
                            currentKm += 1;
                        }
                        if (p.ele > lastEle) kmGain += (p.ele - lastEle);
                        lastEle = p.ele;
                    });
                    elevationProfile.push(kmGain);
                }

                var avgPaceSeconds = totalTargetSeconds / totalDistance;
                els.avgPace.textContent = formatTime(avgPaceSeconds) + ' /km';
                els.totalDist.textContent = totalDistance.toFixed(2) + ' km';
                els.statsCard.classList.remove('hidden');

                var strategyVal = parseInt(els.strategySlider.value || '0', 10) || 0;
                var intensity = strategyVal / 100;
                var startFactor = 1 - intensity;
                var endFactor = 1 + intensity;

                var hillVal = parseInt(els.hillSlider.value || '0', 10) || 0;
                var hillFactor = 1 + (hillVal / 20);

                els.tableBody.innerHTML = '';
                var tableData = [];
                
                // Pass 1: Calculate Raw Splits
                var rawSplits = [];
                var rawTotalSec = 0;

                for (var km = 1; km <= Math.ceil(totalDistance); km++) {
                    var dist = 1;
                    if (km > totalDistance) dist = totalDistance - (km - 1);

                    var progress = (km - 1) / (totalDistance - 1 || 1);
                    var currentFactor = startFactor + (endFactor - startFactor) * progress;
                    var targetPaceSec = avgPaceSeconds * currentFactor;

                    if (inputMode === 'gpx') {
                        var gain = elevationProfile[km - 1] || 0;
                        if (gain > 0) targetPaceSec += (gain / 10) * 2 * hillFactor;
                    }

                    var splitTimeSec = targetPaceSec * dist;
                    rawTotalSec += splitTimeSec;
                    
                    var elevDisplay = (inputMode === 'gpx') ? ('+' + (elevationProfile[km - 1] || 0).toFixed(0) + 'm') : '-';
                    rawSplits.push({ 
                        km: km, 
                        time: splitTimeSec, 
                        dist: dist, 
                        elev: elevDisplay 
                    });
                }
                
                // Pass 2: Normalize to Exact Target Time
                var diff = totalTargetSeconds - rawTotalSec;
                // Distribute difference proportionally to distance (longer splits absorb more adjustment)
                var adjPerKm = diff / totalDistance; 
                
                var cumulativeSeconds = 0;
                
                rawSplits.forEach(function(s) {
                    var adjustedTime = s.time + (adjPerKm * s.dist);
                    // Ensure time is not negative
                    if (adjustedTime < 1) adjustedTime = 1; 
                    
                    cumulativeSeconds += adjustedTime;
                    
                    // Display Pace = Adjusted Time / Distance
                    var displayPace = adjustedTime / s.dist;

                    var tr = document.createElement('tr');
                    tr.className = 'hover:bg-rl-surface-2 transition border-b border-rl-border';
                    tr.innerHTML =
                        '<td class="px-3 sm:px-5 py-2.5 sm:py-3.5 font-bold text-rl-text whitespace-nowrap">' + s.km + '</td>' +
                        '<td class="px-3 sm:px-5 py-2.5 sm:py-3.5 text-rl-accent font-bold whitespace-nowrap">' + formatTime(displayPace) + '</td>' +
                        '<td class="px-3 sm:px-5 py-2.5 sm:py-3.5 text-rl-secondary whitespace-nowrap">' + formatTime(adjustedTime) + '</td>' +
                        '<td class="px-3 sm:px-5 py-2.5 sm:py-3.5 text-rl-muted whitespace-nowrap">' + formatTime(cumulativeSeconds) + '</td>' +
                        '<td class="px-3 sm:px-5 py-2.5 sm:py-3.5 text-right text-rl-secondary font-bold whitespace-nowrap">' + s.elev + '</td>';
                    els.tableBody.appendChild(tr);

                    tableData.push([s.km, formatTime(displayPace), formatTime(adjustedTime), formatTime(cumulativeSeconds), s.elev]);
                });
                
                window.lastTableData = tableData;
            }

            function exportCSV() {
                if (!window.lastTableData) { alert('Generate strategy dulu!'); return; }
                var csvContent = 'data:text/csv;charset=utf-8,';
                csvContent += 'KM,Target Pace,Split Time,Cumulative Time,Elevation Gain\n';
                window.lastTableData.forEach(function (rowArray) {
                    csvContent += rowArray.join(',') + '\r\n';
                });
                var encodedUri = encodeURI(csvContent);
                var link = document.createElement('a');
                link.setAttribute('href', encodedUri);
                link.setAttribute('download', 'RuangLari_PacePro_Plan.csv');
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            }

            function exportImage() {
                if (!window.lastTableData) { alert('Generate strategy dulu!'); return; }
                var surfaceBg = getComputedStyle(document.documentElement).getPropertyValue('--rl-surface').trim() || '#0F172A';
                html2canvas(els.captureArea, { backgroundColor: surfaceBg, scale: 2 })
                    .then(function (canvas) {
                        var link = document.createElement('a');
                        link.download = 'RuangLari_Strategy.png';
                        link.href = canvas.toDataURL();
                        link.click();
                    });
            }

            document.addEventListener('DOMContentLoaded', function () {
                // Init Map Style from LocalStorage (default to light)
                var storedStyle = localStorage.getItem('paceProMapStyle') || 'light';
                var isLight = storedStyle === 'light';
                setMapStyle(isLight);

                map = L.map('pp-map').setView([-6.2088, 106.8456], 13);

                var tileLayer = window.rlCreateTileLayer(isLight ? 'street' : 'dark').addTo(map);

                if (els.mapStyleDark && els.mapStyleLight) {
                    var handleStyleChange = function(light) {
                        setMapStyle(light);
                        if (tileLayer) map.removeLayer(tileLayer);
                        tileLayer = window.rlCreateTileLayer(light ? 'street' : 'dark').addTo(map);

                        if (polyline) {
                            polyline.setStyle({ color: light ? '#E60000' : '#CCFF00' });
                        }
                        if (drawPolyline) {
                            drawPolyline.setStyle({ color: light ? '#E60000' : '#CCFF00' });
                        }
                    };
                    els.mapStyleDark.addEventListener('click', function() { handleStyleChange(false); });
                    els.mapStyleLight.addEventListener('click', function() { handleStyleChange(true); });
                }

                fillGpxLibrary();

                els.tabButtons.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        switchMode(btn.getAttribute('data-pp-tab'));
                    });
                });

                els.distanceSelect.addEventListener('change', function (e) {
                    if (e.target.value === 'custom') els.customDistance.classList.remove('hidden');
                    else els.customDistance.classList.add('hidden');
                });

                els.strategySlider.addEventListener('input', function () {
                    var val = parseInt(els.strategySlider.value || '0', 10) || 0;
                    els.strategyLabel.textContent = strategyLabel(val);
                });
                els.hillSlider.addEventListener('input', function () {
                    var val = parseInt(els.hillSlider.value || '0', 10) || 0;
                    els.hillLabel.textContent = hillLabel(val);
                });

                els.gpxFile.addEventListener('change', function (e) {
                    var f = e.target.files && e.target.files[0] ? e.target.files[0] : null;
                    handleGpxUpload(f);
                });

                // Drawing Listeners
                
                // Init history with empty state
                commitDrawState();

                map.on('click', function(e) {
                    if (inputMode !== 'draw') return;
                    drawPoints.push({ lat: e.latlng.lat, lng: e.latlng.lng });
                    commitDrawState();
                    updateDrawRoute();
                });
                
                if (els.drawUndo) els.drawUndo.addEventListener('click', performUndo);
                if (els.drawRedo) els.drawRedo.addEventListener('click', performRedo);
                
                if (els.drawClear) els.drawClear.addEventListener('click', function() {
                    drawPoints = [];
                    commitDrawState();
                    updateDrawRoute();
                });

                if (els.drawRoad) els.drawRoad.addEventListener('change', function() { updateDrawRoute(); });

                if (els.drawSearchBtn) els.drawSearchBtn.addEventListener('click', searchLocation);
                if (els.drawSearchInput) els.drawSearchInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') searchLocation();
                });
                
                if (els.drawCenter) els.drawCenter.addEventListener('click', function() {
                    if (drawPoints.length > 0) {
                        var p = drawPoints[drawPoints.length-1];
                        map.panTo([p.lat, p.lng||p.lon]);
                    }
                });
                if (els.drawFit) els.drawFit.addEventListener('click', function() {
                    if (drawPolyline) map.fitBounds(drawPolyline.getBounds());
                });

                // Keyboard Shortcuts
                document.addEventListener('keydown', function(e) {
                    if (inputMode !== 'draw') return;
                    if ((e.ctrlKey || e.metaKey) && e.key === 'z') {
                        e.preventDefault();
                        performUndo();
                    }
                    if ((e.ctrlKey || e.metaKey) && e.key === 'y') {
                        e.preventDefault();
                        performRedo();
                    }
                });

                els.gpxLoad.addEventListener('click', loadGpxFromLibrary);
                els.generate.addEventListener('click', calculatePlan);
                els.exportCsv.addEventListener('click', exportCSV);
                els.exportImage.addEventListener('click', exportImage);
            });
        })();
    </script>
@endpush

