@extends('layouts.public')
@section('title', 'Peta Sekolah')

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
    <label>
        <input type="checkbox" id="area">
        Muat hanya area yang terlihat
    </label>
    <button id="unduh" type="button">Unduh GeoJSON</button>
    <span id="jumlah"></span>
</div>
<div id="peta" class="peta"></div>
@endsection

@push('scripts')
<script>
    const map = Peta.buat('peta');
    const lapisan = L.layerGroup().addTo(map);
    let fiturSaatIni = [];
    let permintaan = 0;

    const nilai = (id) => document.getElementById(id).value;
    const modeArea = () => document.getElementById('area').checked;

    async function muat(sesuaikanPeta = true) {
        const id = ++permintaan;

        try {
            const fitur = await Peta.ambilSekolah(
                nilai('filter-jenjang'),
                nilai('filter-status'),
                modeArea() ? Peta.bbox(map) : ''
            );

            // Abaikan respons lama bila sudah ada permintaan yang lebih baru
            if (id !== permintaan) return;

            fiturSaatIni = fitur;
            lapisan.clearLayers();

            fitur.forEach((f) => {
                L.marker(Peta.latlng(f))
                    .bindPopup(Peta.popup(f))
                    .addTo(lapisan);
            });

            document.getElementById('jumlah').textContent =
                fitur.length + ' sekolah' + (modeArea() ? ' di area ini' : '');

            if (sesuaikanPeta && fitur.length > 0) {
                map.fitBounds(L.latLngBounds(fitur.map(Peta.latlng)).pad(0.1));
            }
        } catch (e) {
            document.getElementById('jumlah').textContent =
                'Gagal memuat data';
        }
    }

    // Filter diganti: peta menyesuaikan, kecuali pada mode area
    ['filter-jenjang', 'filter-status'].forEach((id) =>
        document.getElementById(id)
            .addEventListener('change', () => muat(!modeArea()))
    );

    // Mode area dihidupkan atau dimatikan
    document.getElementById('area')
        .addEventListener('change', () => muat(false));

    // Peta digeser atau di-zoom pada mode area: ambil ulang dari server
    let tunda;
    map.on('moveend', () => {
        if (!modeArea()) return;
        clearTimeout(tunda);
        tunda = setTimeout(() => muat(false), 300);
    });

    // Unduh data yang sedang tampil (mengikuti filter)
    document.getElementById('unduh').addEventListener('click', () => {
        if (fiturSaatIni.length === 0) {
            alert('Tidak ada data untuk diunduh.');
            return;
        }
        Peta.unduhGeoJSON(fiturSaatIni, 'sekolah.geojson');
    });

    muat();
</script>
@endpush