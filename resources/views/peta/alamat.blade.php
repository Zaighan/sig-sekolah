@extends('layouts.public')
@section('title', 'Cek Lokasi')

@section('content')
<div class="toolbar">
    <span>
        Klik di mana saja pada peta untuk melihat alamat, sekolah terdekat,
        dan sekolah dalam radius 1 km.
    </span>
    <button id="lokasi-saya" type="button">Lokasi saya</button>
</div>
<div id="peta" class="peta"></div>

<div id="hasil" class="panel"
     style="top: 64px; right: 12px; width: 320px; max-height: 70%;
            overflow: auto; display: none;"></div>
@endsection

@push('scripts')
<script>
    const RADIUS_KM = 1;

    const map = Peta.buat('peta');
    const lapisan = L.layerGroup().addTo(map);
    const panel = document.getElementById('hasil');
    let semua = [];
    let terakhir = 0;
    let permintaan = 0;

    const dataSiap = Peta.ambilSekolah().then((fitur) => { semua = fitur; });

    async function ambilAlamat(lat, lng) {
        const url = 'https://nominatim.openstreetmap.org/reverse'
            + '?format=jsonv2&addressdetails=1&accept-language=id'
            + `&lat=${lat}&lon=${lng}`;
        const respon = await fetch(url);
        if (!respon.ok) throw new Error('HTTP ' + respon.status);
        return respon.json();
    }

    async function periksa(lat, lng, pindahPeta = false) {
        const id = ++permintaan;
        await dataSiap;

        const titik = [lat, lng];
        lapisan.clearLayers();

        // Titik yang diperiksa dan lingkaran jangkauan
        L.circleMarker(titik, {
            radius: 9, color: '#fff', weight: 3,
            fillColor: '#ef4444', fillOpacity: 1,
        }).addTo(lapisan);

        const lingkaran = L.circle(titik, {
            radius: RADIUS_KM * 1000,
            color: '#2563eb', weight: 2,
            fillColor: '#3b82f6', fillOpacity: 0.08,
        }).addTo(lapisan);

        // Seluruh sekolah diurutkan menurut jarak dari titik
        const urut = semua
            .map((f) => ({ fitur: f, jarak: Peta.jarakKm(titik, Peta.latlng(f)) }))
            .sort((a, b) => a.jarak - b.jarak);

        const dekat = urut.slice(0, 3);
        const dalam = urut.filter((d) => d.jarak <= RADIUS_KM);

        dekat.forEach((d) => {
            L.polyline([titik, Peta.latlng(d.fitur)], {
                color: '#2563eb', weight: 2, dashArray: '6 6',
            }).addTo(lapisan);
        });

        // Sekolah di dalam radius ditandai titik hijau
        dalam.forEach((d) => {
            L.circleMarker(Peta.latlng(d.fitur), {
                radius: 6, color: '#16a34a', fillColor: '#22c55e', fillOpacity: 0.9,
            }).bindTooltip(Peta.esc(d.fitur.properties.nama)).addTo(lapisan);
        });

        const perJenjang = dalam.reduce((h, d) => {
            const j = d.fitur.properties.jenjang;
            h[j] = (h[j] || 0) + 1;
            return h;
        }, {});
        const rincian = Object.entries(perJenjang)
            .map(([j, n]) => `${Peta.esc(j)}: ${n}`)
            .join(', ') || '-';

        if (pindahPeta) {
            map.fitBounds(lingkaran.getBounds().pad(0.1));
        }

        panel.style.display = 'block';
        panel.textContent = 'Mencari alamat...';

        let bagianAlamat = '<em>Alamat tidak dapat dimuat.</em>';
        try {
            const data = await ambilAlamat(lat, lng);
            const a = data.address || {};
            const baris = [
                ['Jalan', a.road],
                ['Kelurahan/Desa', a.suburb || a.neighbourhood || a.village],
                ['Kota/Kabupaten', a.city || a.town || a.municipality || a.county],
                ['Provinsi', a.state],
                ['Kode pos', a.postcode],
            ].map(([k, v]) => `
                <tr>
                    <td style="padding: 2px 8px 2px 0; color: #6b7280;">${k}</td>
                    <td>${Peta.esc(v) || '-'}</td>
                </tr>`).join('');

            bagianAlamat = `
                <p style="margin: 6px 0;">${Peta.esc(data.display_name || '-')}</p>
                <table style="font-size: 13px;">${baris}</table>`;
        } catch (err) {
            console.error(err);
        }

        // Abaikan hasil lama bila sudah ada pemeriksaan yang lebih baru
        if (id !== permintaan) return;

        const daftar = dekat.map((d) => `
            <li data-npsn="${Peta.esc(d.fitur.properties.npsn)}"
                style="padding: 6px 0; border-top: 1px solid #e5e7eb; cursor: pointer;">
                <strong>${Peta.esc(d.fitur.properties.nama)}</strong><br>
                <small>${d.jarak.toFixed(2)} km (garis lurus)</small>
            </li>`).join('');

        panel.innerHTML = `
            <strong>Koordinat</strong>
            <div style="font-family: monospace;">${lat.toFixed(6)}, ${lng.toFixed(6)}</div>
            <strong style="display: block; margin-top: 8px;">Alamat</strong>
            ${bagianAlamat}
            <strong style="display: block; margin-top: 8px;">
                Jangkauan ${RADIUS_KM} km
            </strong>
            <div>${dalam.length} sekolah dalam radius</div>
            <small style="color: #6b7280;">Rincian jenjang: ${rincian}</small>
            <strong style="display: block; margin-top: 8px;">Sekolah terdekat</strong>
            <ul style="list-style: none; margin: 4px 0 0; padding: 0;">${daftar}</ul>`;
    }

    // Klik pada peta
    map.on('click', (e) => {
        // Kebijakan Nominatim: maksimal 1 permintaan per detik
        const sekarang = Date.now();
        if (sekarang - terakhir < 1200) return;
        terakhir = sekarang;

        periksa(e.latlng.lat, e.latlng.lng);
    });

    // Tombol Lokasi saya
    const tombolLokasi = document.getElementById('lokasi-saya');

    tombolLokasi.addEventListener('click', () => {
        if (!navigator.geolocation) {
            alert('Browser Anda tidak mendukung geolocation.');
            return;
        }

        tombolLokasi.disabled = true;
        tombolLokasi.textContent = 'Mencari lokasi...';
        const pulihkan = () => {
            tombolLokasi.disabled = false;
            tombolLokasi.textContent = 'Lokasi saya';
        };

        navigator.geolocation.getCurrentPosition(
            async (pos) => {
                // Jaga jeda 1 permintaan per detik untuk Nominatim
                const tunggu = 1200 - (Date.now() - terakhir);
                if (tunggu > 0) {
                    await new Promise((r) => setTimeout(r, tunggu));
                }
                terakhir = Date.now();

                await periksa(pos.coords.latitude, pos.coords.longitude, true);
                pulihkan();
            },
            (err) => {
                alert('Gagal mendapatkan lokasi: ' + err.message);
                pulihkan();
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });

    // Klik pada daftar sekolah terdekat: terbang ke sekolah tersebut
    panel.addEventListener('click', (e) => {
        const li = e.target.closest('[data-npsn]');
        if (!li) return;

        const f = semua.find((x) => x.properties.npsn === li.dataset.npsn);
        if (f) {
            L.popup().setLatLng(Peta.latlng(f)).setContent(Peta.popup(f)).openOn(map);
            map.flyTo(Peta.latlng(f), 17);
        }
    });
</script>
@endpush