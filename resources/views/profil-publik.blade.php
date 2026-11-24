<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $sekolah->nama }} - Profil Sekolah</title>
    <link rel="stylesheet"
          href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <style>
        body { margin: 0; font-family: system-ui, sans-serif; background: #f3f4f6;
               color: #1f2937; }
        header { background: #1e3a8a; padding: 14px 16px; }
        header a { color: #bfdbfe; }
        main { max-width: 760px; margin: 24px auto; padding: 0 16px; }
        .kartu { background: #fff; border-radius: 8px; padding: 24px;
                 box-shadow: 0 1px 4px rgba(0,0,0,.15); }
        h1 { margin: 0 0 4px; color: #1e3a8a; }
        .logo { height: 80px; margin-bottom: 12px; }
        dl { display: grid; grid-template-columns: 170px 1fr; gap: 8px 16px;
             margin: 20px 0; }
        dt { font-weight: 600; }
        dd { margin: 0; }
        #peta-kecil { height: 260px; border-radius: 8px; margin-top: 16px; }
    </style>
</head>
<body>
    <header>
        <a href="{{ route('peta.index') }}">&larr; Kembali ke peta</a>
    </header>

    <main>
        <div class="kartu">
            @if ($sekolah->profil?->logo)
                <img class="logo" src="{{ $sekolah->profil->logoUrl() }}"
                     alt="Logo {{ $sekolah->nama }}">
            @endif

            <h1>{{ $sekolah->nama }}</h1>
            <div>NPSN {{ $sekolah->npsn }} - {{ $sekolah->jenjang }}
                {{ $sekolah->status }}</div>

            <dl>
                <dt>Alamat</dt>
                <dd>{{ $sekolah->alamat }}, {{ $sekolah->kecamatan }}</dd>
                <dt>Telepon</dt>
                <dd>{{ $sekolah->telepon ?: '-' }}</dd>
                <dt>Kepala Sekolah</dt>
                <dd>{{ $sekolah->profil?->kepala_sekolah ?: '-' }}</dd>
                <dt>Akreditasi</dt>
                <dd>{{ $sekolah->profil?->akreditasi ?: '-' }}</dd>
                <dt>Tahun Berdiri</dt>
                <dd>{{ $sekolah->profil?->tahun_berdiri ?: '-' }}</dd>
                <dt>Jumlah Siswa</dt>
                <dd>{{ $sekolah->profil?->jumlah_siswa ?? '-' }}</dd>
                <dt>Jumlah Guru</dt>
                <dd>{{ $sekolah->profil?->jumlah_guru ?? '-' }}</dd>
                <dt>Website</dt>
                <dd>
                    @if ($sekolah->profil?->website
                        && str_starts_with($sekolah->profil->website, 'http'))
                        <a href="{{ $sekolah->profil->website }}" target="_blank"
                           rel="noopener noreferrer">{{ $sekolah->profil->website }}</a>
                    @else
                        -
                    @endif
                </dd>
            </dl>

            @if ($sekolah->profil?->deskripsi)
                <p>{{ $sekolah->profil->deskripsi }}</p>
            @endif

            <div id="peta-kecil"></div>
        </div>
    </main>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        const posisi = [@json($sekolah->latitude), @json($sekolah->longitude)];
        const peta = L.map('peta-kecil').setView(posisi, 16);

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
        }).addTo(peta);

        L.marker(posisi).addTo(peta);
    </script>
</body>
</html>