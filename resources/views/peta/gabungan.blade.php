@extends('layouts.public')
@section('title', 'Gabungan')

@push('styles')
<link rel="stylesheet"
      href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.css">
<link rel="stylesheet"
      href="https://unpkg.com/leaflet.markercluster@1.4.1/dist/MarkerCluster.Default.css">
@endpush

@section('content')
<div class="toolbar">
    <label>Jenjang
        <select id="filter-jenjang">
            <option value="">Semua jenjang</option>
            <option value="SD">SD</option>
            <option value="SMP">SMP</option>
            <option value="SMA">SMA</option>
            <option value="SMK">SMK</option>
        </select>
    </label>
    <label>Status
        <select id="filter-status">
            <option value="">Semua status</option>
            <option value="Negeri">Negeri</option>
            <option value="Swasta">Swasta</option>
        </select>
    </label>
    <span id="jumlah"></span>
    <span style="color: #6b7280;">
        Hidupkan atau matikan lapisan lewat kontrol di kanan atas.
    </span>
</div>
<div id="peta" class="peta"></div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet.markercluster@1.4.1/dist/leaflet.markercluster.js"></script>
<script src="https://unpkg.com/leaflet.heat@0.2.0/dist/leaflet-heat.js"></script>
<script>
    const map = Peta.buat('peta');

    // Tiga lapisan yang memakai data yang sama
    const lapisanMarker = L.layerGroup();

    const lapisanKlaster = L.markerClusterGroup({
        showCoverageOnHover: false,
        maxClusterRadius: 60,
        disableClusteringAtZoom: 17,
        chunkedLoading: true,
    });

    const lapisanPanas = L.heatLayer([], {
        radius: 30,
        blur: 25,
        maxZoom: 17,
        max: 1.0,
        gradient: {
            0.2: '#2563eb',
            0.4: '#06b6d4',
            0.6: '#84cc16',
            0.8: '#facc15',
            1.0: '#dc2626',
        },
    });

    L.control.layers(null, {
        'Marker': lapisanMarker,
        'Klaster': lapisanKlaster,
        'Peta Panas': lapisanPanas,
    }, { collapsed: false }).addTo(map);

    // Lapisan yang menyala saat halaman dibuka
    map.addLayer(lapisanKlaster);

    async function muat(sesuaikanPeta = true) {
        const fitur = await Peta.ambilSekolah(
            document.getElementById('filter-jenjang').value,
            document.getElementById('filter-status').value
        );

        lapisanMarker.clearLayers();
        lapisanKlaster.clearLayers();

        // Satu marker hanya boleh berada pada satu lapisan,
        // sehingga setiap lapisan memakai objek marker sendiri.
        fitur.forEach((f) => {
            lapisanMarker.addLayer(
                L.marker(Peta.latlng(f)).bindPopup(Peta.popup(f))
            );
        });
        lapisanKlaster.addLayers(fitur.map((f) =>
            L.marker(Peta.latlng(f)).bindPopup(Peta.popup(f))
        ));
        lapisanPanas.setLatLngs(fitur.map((f) => [...Peta.latlng(f), 0.35]));

        document.getElementById('jumlah').textContent =
            fitur.length + ' sekolah';

        if (sesuaikanPeta && fitur.length > 0) {
            map.fitBounds(L.latLngBounds(fitur.map(Peta.latlng)).pad(0.1));
        }
    }

    ['filter-jenjang', 'filter-status'].forEach((id) =>
        document.getElementById(id).addEventListener('change', () => muat(false))
    );

    muat();
</script>
@endpush