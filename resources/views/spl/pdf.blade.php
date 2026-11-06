@php
    use App\Enums\JenisHari;
    use App\Support\Format;
    $k = $lembur->karyawan;
    $logo = base64_encode(file_get_contents(public_path('images/logo-lengkap.png')));
    $baris = $lembur->jadwal->values();
@endphp
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Surat Perintah Lembur {{ $lembur->no_pengajuan }}</title>
<style>
    @page { margin: 0; }
    body { margin: 0; font-family: Helvetica, Arial, sans-serif; font-size: 10.5pt; color: #182536; }
    .strip { position: fixed; left: 0; top: 0; bottom: 0; width: 10pt; background: #09264B; border-right: 3pt solid #1457A6; }
    .sudut-atas { position: fixed; right: -55pt; top: -50pt; width: 150pt; height: 100pt; background: #09264B; border-radius: 75pt; }
    .sudut-bawah { position: fixed; right: -80pt; bottom: -70pt; width: 230pt; height: 140pt; background: #09264B; border-radius: 115pt; }
    .isi { padding: 22pt 36pt 0 36pt; }
    table { border-collapse: collapse; width: 100%; }
    .judul { font-size: 27pt; font-weight: bold; color: #09264B; text-transform: uppercase; line-height: 28pt; }
    .garis { border-top: 1pt solid #D9AC45; width: 310pt; margin: 6pt 0; }
    .tab { background: #09264B; color: #fff; font-weight: bold; font-size: 9.5pt; padding: 5pt 12pt; display: inline-block; margin-top: 11pt; }
    .kotak { border: 1pt solid #09264B; padding: 8pt 12pt; }
    .label { width: 94pt; padding: 3pt 0; white-space: nowrap; }
    .nilai { font-weight: bold; color: #09264B; border-bottom: 1pt dotted #7A889B; padding: 3pt 0; }
    .kotak-centang { display: inline-block; width: 10pt; height: 10pt; border: 1pt solid #09264B; text-align: center; font-size: 8pt; line-height: 10pt; font-weight: bold; color: #09264B; }
    .uraian { font-weight: bold; color: #09264B; border-bottom: 1pt dotted #7A889B; padding: 2pt 0; min-height: 14pt; }
    .kosong { border-bottom: 1pt dotted #7A889B; height: 16pt; }
    .jadwal th { background: #09264B; color: #fff; font-size: 10pt; padding: 4pt; border: 0.75pt solid #2C4A73; }
    .jadwal th.sub { background: #0F3D7A; }
    .jadwal td { border: 0.75pt solid #C9D4E2; padding: 0 6pt; height: 17.5pt; font-size: 10pt; }
    .tengah { text-align: center; }
    .tebal { font-weight: bold; color: #09264B; }
    .ttd { margin-top: 11pt; border: 1pt solid #09264B; }
    .ttd td { width: 33.33%; text-align: center; padding: 9pt 4pt; font-weight: bold; font-size: 9pt; color: #09264B; border-right: 1pt dotted #7A889B; }
    .ttd td:last-child { border-right: 0; }
    .nama-ttd { display: block; margin-top: 26pt; }
    .catatan { margin-top: 9pt; width: 300pt; font-size: 8.5pt; line-height: 11pt; color: #3E4C5E; }
    .kaki { margin-top: 5pt; width: 300pt; font-size: 7.5pt; color: #5B6B80; }
</style>
</head>
<body>
    <div class="strip"></div>
    <div class="sudut-atas"></div>
    <div class="sudut-bawah"></div>

    <div class="isi">
        <table>
            <tr>
                <td style="width: 112pt; vertical-align: top;"><img src="data:image/png;base64,{{ $logo }}" width="100" alt="PT Prima Surface Indonesia"></td>
                <td style="vertical-align: top; padding-top: 12pt;">
                    <div class="judul">Surat Perintah Lembur</div>
                    <div class="garis"></div>
                    <div>Formulir resmi perintah kerja lembur karyawan</div>
                    <div class="tebal">PT Prima Surface Indonesia</div>
                </td>
            </tr>
        </table>

        <div class="tab">INFORMASI LEMBUR</div>
        <div class="kotak"><table>
            <tr>
                <td style="width: 52%; vertical-align: top; border-right: 1pt dotted #7A889B; padding-right: 10pt;">
                    <table>
                        <tr><td class="label">Nama Karyawan :</td><td class="nilai">{{ $k->nama }}</td></tr>
                        <tr><td class="label">No PO :</td><td class="nilai">{{ $lembur->no_po }}</td></tr>
                        <tr><td class="label">Lokasi Kerja :</td><td class="nilai">{{ $lembur->lokasi->nama }}</td></tr>
                    </table>
                </td>
                <td style="vertical-align: top; padding: 3pt 10pt; border-right: 1pt dotted #7A889B;">
                    Lembur pada :<br><br><span class="tebal">{{ $lembur->rentangTanggal() }}</span>
                </td>
                <td style="width: 78pt; vertical-align: top; padding: 3pt 0 0 10pt;">
                    @foreach (JenisHari::cases() as $jenis)
                        <div style="margin-bottom: 12pt;"><span class="kotak-centang">{{ $lembur->jenis_hari === $jenis ? 'X' : ' ' }}</span> &nbsp;{{ $jenis->label() }}</div>
                    @endforeach
                </td>
            </tr>
        </table></div>

        <div class="tab">URAIAN TUGAS KERJA LEMBUR</div>
        <div class="kotak">
            <div class="uraian">{{ \Illuminate\Support\Str::limit((string) $lembur->uraian, 200) }}</div>
            <div class="kosong"></div>
            <div class="kosong"></div>
        </div>

        <div class="tab">MEMBERIKAN PERINTAH LEMBUR KEPADA</div>
        <table class="jadwal">
            <thead>
                <tr>
                    <th rowspan="2" style="width: 34pt;">No</th>
                    <th rowspan="2">Tanggal Lembur</th>
                    <th colspan="2">Jam Lembur</th>
                </tr>
                <tr>
                    <th class="sub" style="width: 82pt;">Mulai</th>
                    <th class="sub" style="width: 82pt;">Selesai</th>
                </tr>
            </thead>
            <tbody>
                @for ($i = 0; $i < 8; $i++)
                    @php($j = $baris->get($i))
                    <tr>
                        <td class="tengah">{{ $i + 1 }}</td>
                        <td class="tebal">{{ $j ? Format::tanggalPanjang($j->tanggal) : '' }}</td>
                        <td class="tengah tebal">{{ $j?->jamMulai() }}</td>
                        <td class="tengah tebal">{{ $j?->jamSelesai() }}</td>
                    </tr>
                @endfor
            </tbody>
        </table>

        <table class="ttd">
            <tr>
                <td>DIBUAT OLEH<br>MANAGER HRD<span class="nama-ttd">( ............................ )</span></td>
                <td>MENGETAHUI<br>PIC<span class="nama-ttd">( {{ $k->atasan?->nama ?? '............................' }} )</span></td>
                <td>MENGETAHUI<br>KARYAWAN<span class="nama-ttd">( {{ $k->nama }} )</span></td>
            </tr>
        </table>

        <div class="catatan"><strong>Catatan:</strong><br>Surat Perintah Lembur ini menjadi dasar perhitungan upah lembur sesuai dengan ketentuan perusahaan yang berlaku.</div>
        <div class="kaki">Status pengajuan: {{ $lembur->status->label() }} · dicetak {{ Format::waktu(now()) }}</div>
    </div>
</body>
</html>
