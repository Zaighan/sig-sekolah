@extends('layouts.public')
@section('title', 'Wilayah')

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
    <span id="jumlah"></span>
    <span id="sumber" style="color: #6b7280;"></span>
</div>

<div id="peta" class="peta"></div>

<div class="panel" style="right: 12px; bottom: 24px; font-size: 13px;">
    <strong>Jumlah sekolah</strong>
    <div><span style="color: #dc2626;">&#9632;</span> Terbanyak</div>
    <div><span style="color: #ea580c;">&#9632;</span> Banyak</div>
    <div><span style="color: #f59e0b;">&#9632;</span> Sedang</div>
    <div><span style="color: #3b82f6;">&#9632;</span> Sedikit</div>
    <small style="color: #6b7280;">Relatif terhadap kecamatan terbanyak</small>
</div>
@endsection

@push('scripts')
<script>
    // Berkas batas kecamatan resmi (opsional)
    const BERKAS_BATAS = "{{ asset('data/batas-kecamatan.geojson') }}";
    // Nama properti pada berkas batas yang berisi nama kecamatan
    const KUNCI_NAMA = 'kecamatan';

    const map = Peta.buat('peta');
    let lapisan = null;
    let batas; // undefined: belum dicoba, null: tidak ada berkas, objek: GeoJSON batas

    function warna(rasio) {
        if (rasio >= 0.8) return '#dc2626';
        if (rasio >= 0.6) return '#ea580c';
        if (rasio >= 0.4) return '#f59e0b';
        return '#3b82f6';
    }

    // "Kecamatan Banjarmasin Utara" dan "banjarmasin utara" dianggap sama
    function normal(teks) {
        return String(teks ?? '')
            .toLowerCase()
            .replace(/^kecamatan\s+/, '')
            .replace(/^kec\.?\s+/, '')
            .trim();
    }

    function cocok(a, b) {
        if (!a || !b) return false;
        return a === b || a.endsWith(' ' + b) || b.endsWith(' ' + a);
    }

    async function ambilBatas() {
        if (batas !== undefined) return batas;

        try {
            const respon = await fetch(BERKAS_BATAS);
            batas = respon.ok ? await respon.json() : null;
        } catch (e) {
            batas = null;
        }
        return batas;
    }

    // Menghitung jumlah sekolah dan siswa pada setiap batas kecamatan resmi
    async function dataBatasResmi(jenjang) {
        const sekolah = await Peta.ambilSekolah(jenjang);

        const fitur = batas.features.map((f) => {
            const nama = f.properties?.[KUNCI_NAMA] ?? '';
            const kunci = normal(nama);
            const milik = sekolah.filter((s) =>
                cocok(kunci, normal(s.properties.kecamatan))
            );

            return {
                ...f,
                properties: {
                    ...f.properties,
                    kecamatan: nama,
                    jumlah_sekolah: milik.length,
                    jumlah_siswa: milik.reduce(
                        (a, s) => a + (s.properties.jumlah_siswa ?? 0), 0
                    ),
                },
            };
        });

        return { type: 'FeatureCollection', features: fitur };
    }

    async function muat(jenjang = '') {
        let data;
        let sumber;

        if (await ambilBatas()) {
            data = await dataBatasResmi(jenjang);
            sumber = 'Sumber: batas wilayah dari berkas GeoJSON';
        } else {
            const url = `${window.PETA_URL.wilayah}?jenjang=${encodeURIComponent(jenjang)}`;
            data = await (await fetch(url)).json();
            sumber = 'Sumber: poligon sebaran sekolah (bukan batas administrasi)';
        }

        if (lapisan) {
            map.removeLayer(lapisan);
        }

        const maks = Math.max(1, ...data.features.map((f) => f.properties.jumlah_sekolah));

        lapisan = L.geoJSON(data, {
            style: (f) => {
                const w = warna(f.properties.jumlah_sekolah / maks);
                return { color: w, fillColor: w, fillOpacity: 0.3, weight: 3 };
            },
            onEachFeature: (f, layer) => {
                const p = f.properties;
                layer.bindTooltip(Peta.esc(p.kecamatan), { sticky: true });
                layer.bindPopup(`
                    <strong>${Peta.esc(p.kecamatan)}</strong><br>
                    Jumlah sekolah: ${p.jumlah_sekolah}<br>
                    Jumlah siswa: ${p.jumlah_siswa}
                `);
            },
        }).addTo(map);

        document.getElementById('jumlah').textContent =
            data.features.length + ' wilayah';
        document.getElementById('sumber').textContent = sumber;

        if (data.features.length > 0) {
            map.fitBounds(lapisan.getBounds().pad(0.1));
        }
    }

    document.getElementById('filter-jenjang')
        .addEventListener('change', (e) => muat(e.target.value));

    muat();
</script>
@endpush