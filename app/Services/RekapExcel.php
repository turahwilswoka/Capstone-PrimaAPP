<?php

namespace App\Services;

use App\Models\Karyawan;
use App\Support\Format;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Chart\Axis;
use PhpOffice\PhpSpreadsheet\Chart\AxisText;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\GridLines;
use PhpOffice\PhpSpreadsheet\Chart\Layout;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Properties;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\ConditionalFormatting\ConditionalDataBar;
use PhpOffice\PhpSpreadsheet\Style\ConditionalFormatting\ConditionalFormatValueObject;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Font;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Menyusun berkas Excel rekapitulasi bulanan: ringkasan dengan grafik, tabel per karyawan, dan analisis per departemen.
 * Angka total dan analisis memakai rumus Excel sehingga tetap hidup bila datanya diubah pengguna.
 */
class RekapExcel
{
    private const NAVY = '09264B';

    private const BLUE = '1457A6';

    private const AKSEN = '2D8CDB';

    private const GOLD = 'D9AC45';

    private const OK = '198754';

    private const WARN = 'E9A23B';

    private const BAD = 'D64545';

    private const KEPALA = 'EEF3FA';

    private const GARIS = 'D5DEEA';

    private const INK = '182536';

    private const INK2 = '5B6B80';

    private const ZEBRA = 'F7FAFD';

    private const FORMAT_BULAT = '#,##0;-#,##0;"–"';

    private const FORMAT_JAM = '#,##0.0;-#,##0.0;"–"';

    private const FORMAT_PERSEN = '0%;-0%;"–"';

    private const SHEET_REKAP = 'Rekap Karyawan';

    private const SHEET_ANALISIS = 'Analisis';

    private const BARIS_DATA = 6;

    /** @var array<string, mixed> */
    private array $ctx = [];

    /** @param Collection<int, array<string, mixed>> $baris */
    public function buat(string $bulan, Collection $baris, Karyawan $pembuat): Spreadsheet
    {
        $awal = Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfDay();
        $this->ctx = [
            'bulan' => Carbon::createFromFormat('Y-m-d', $bulan.'-01')->locale('id')->translatedFormat('F Y'),
            'lingkup' => $pembuat->isHr() ? 'Seluruh karyawan' : 'Tim '.$pembuat->nama,
            'dicetak' => Format::waktu(now()),
            'pembuat' => $pembuat->nama,
            'hariKerja' => $this->hariKerja($awal),
            'batasHari' => $this->batasHari($awal),
            'baris' => $baris->map(fn (array $b) => $b + ['dept' => trim((string) $b['departemen']) ?: 'Tanpa departemen'])->values(),
        ];
        $this->ctx['n'] = $this->ctx['baris']->count();
        $this->ctx['akhir'] = self::BARIS_DATA + max(0, $this->ctx['n'] - 1);
        $this->ctx['total'] = $this->ctx['akhir'] + 1;
        $this->ctx['departemen'] = $this->ctx['baris']->groupBy(fn (array $b) => mb_strtolower($b['dept']))
            ->map(fn (Collection $g) => $g->first()['dept'])->sort()->values()->all();

        $buku = new Spreadsheet;
        $buku->getDefaultStyle()->getFont()->setName('Calibri')->setSize(11)->getColor()->setRGB(self::INK);
        $buku->getProperties()->setCreator('Prima Presence')->setTitle('Rekapitulasi '.$this->ctx['bulan'])
            ->setSubject('Rekapitulasi kehadiran dan lembur')->setCompany('PT Prima Surface Indonesia');

        $ringkasan = $buku->getActiveSheet()->setTitle('Ringkasan');
        $rekap = $buku->createSheet()->setTitle(self::SHEET_REKAP);
        $analisis = $buku->createSheet()->setTitle(self::SHEET_ANALISIS);

        // Urutan penyusunan mengikuti ketergantungan: tabel dulu, lalu analisis, lalu ringkasan yang merujuk keduanya.
        $this->susunRekap($rekap);
        $analisisPos = $this->susunAnalisis($analisis);
        $this->susunRingkasan($ringkasan, $analisisPos);

        $buku->setActiveSheetIndex(0);

        return $buku;
    }

    public function tulis(Spreadsheet $buku, string $tujuan): void
    {
        $penulis = new Xlsx($buku);
        $penulis->setIncludeCharts(true);
        $penulis->save($tujuan);
    }

    // ------------------------------------------------------------------ Sheet: Rekap Karyawan

    private function susunRekap(Worksheet $ws): void
    {
        $n = $this->ctx['n'];
        $akhir = $this->ctx['akhir'];
        $tot = $this->ctx['total'];
        $r0 = self::BARIS_DATA;
        $ws->setShowGridlines(false);
        $ws->getTabColor()->setRGB(self::AKSEN);

        foreach (['A' => 6, 'B' => 17, 'C' => 26, 'D' => 20, 'E' => 12, 'F' => 12, 'G' => 12, 'H' => 14, 'I' => 12, 'J' => 10, 'K' => 10, 'L' => 10] as $kol => $lebar) {
            $ws->getColumnDimension($kol)->setWidth($lebar);
        }

        $this->banner($ws, 'A', 'L', 1, 'Rekapitulasi Kehadiran dan Lembur per Karyawan', 'Periode '.$this->ctx['bulan'].'  ·  '.$this->ctx['lingkup']);

        $this->teks($ws, 'A3', 'Hari kerja pada periode ini (Senin–Jumat)');
        $ws->mergeCells('A3:C3');
        $ws->getStyle('A3')->applyFromArray(['font' => ['size' => 10, 'color' => ['rgb' => self::INK2]], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER]]);
        $ws->setCellValue('D3', $this->ctx['hariKerja']);
        $ws->getStyle('D3')->applyFromArray([
            'font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => self::NAVY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::KEPALA]],
            'borders' => ['outline' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::GARIS]]],
        ]);
        $this->teks($ws, 'E3', $this->ctx['batasHari'] ? 'dihitung sampai '.Format::tanggal($this->ctx['batasHari']).'; dasar perhitungan % Kehadiran' : 'periode belum dimulai; % Kehadiran belum dapat dihitung');
        $ws->mergeCells('E3:L3');
        $ws->getStyle('E3')->applyFromArray(['font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => self::INK2]], 'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1]]);
        $ws->getRowDimension(3)->setRowHeight(22);
        $ws->getRowDimension(4)->setRowHeight(8);

        $kepala = ['No', 'NIK', 'Nama', 'Departemen', 'Hari Hadir', 'Hari Terlambat', 'Tepat Waktu', '% Kehadiran', 'Jam Lembur', 'Hari Izin', 'Hari Sakit', 'Hari Cuti'];
        foreach ($kepala as $i => $judul) {
            $this->teks($ws, chr(65 + $i).'5', $judul);
        }
        $ws->getRowDimension(5)->setRowHeight(34);
        $ws->getStyle('A5:L5')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::NAVY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::GOLD]]],
        ]);
        $ws->getStyle('B5:D5')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);

        if ($n === 0) {
            $this->teks($ws, "A{$r0}", 'Tidak ada karyawan aktif pada lingkup ini.');
            $ws->mergeCells("A{$r0}:L{$r0}");
            $ws->getStyle("A{$r0}")->applyFromArray(['font' => ['italic' => true, 'color' => ['rgb' => self::INK2]], 'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]]);
            $ws->getRowDimension($r0)->setRowHeight(30);
        }

        foreach ($this->ctx['baris'] as $i => $b) {
            $r = $r0 + $i;
            $ws->setCellValue("A{$r}", $i + 1);
            $this->teks($ws, "B{$r}", (string) $b['nik']);
            $this->teks($ws, "C{$r}", (string) $b['nama']);
            $this->teks($ws, "D{$r}", $b['dept']);
            $ws->setCellValue("E{$r}", (int) $b['hari_hadir']);
            $ws->setCellValue("F{$r}", (int) $b['hari_terlambat']);
            $ws->setCellValue("G{$r}", "=E{$r}-F{$r}");
            $ws->setCellValue("H{$r}", "=IF(\$D\$3=0,0,MIN(1,E{$r}/\$D\$3))");
            $ws->setCellValue("I{$r}", (float) $b['jam_lembur']);
            $ws->setCellValue("J{$r}", (int) $b['hari_izin']);
            $ws->setCellValue("K{$r}", (int) $b['hari_sakit']);
            $ws->setCellValue("L{$r}", (int) $b['hari_cuti']);
            $ws->getRowDimension($r)->setRowHeight(22);
        }

        $rentang = "A{$r0}:L{$akhir}";
        $ws->getStyle($rentang)->applyFromArray([
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'horizontal' => Alignment::HORIZONTAL_CENTER],
            'borders' => ['horizontal' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => self::GARIS]]],
        ]);
        $ws->getStyle("B{$r0}:D{$akhir}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
        $ws->getStyle("C{$r0}:C{$akhir}")->getFont()->setBold(true)->getColor()->setRGB(self::NAVY);
        $ws->getStyle("A{$r0}:A{$akhir}")->getFont()->getColor()->setRGB(self::INK2);
        for ($r = $r0; $r <= $akhir; $r++) {
            if (($r - $r0) % 2 === 1) {
                $ws->getStyle("A{$r}:L{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::ZEBRA);
            }
        }
        foreach (['E', 'F', 'G', 'J', 'K', 'L'] as $kol) {
            $ws->getStyle("{$kol}{$r0}:{$kol}{$tot}")->getNumberFormat()->setFormatCode(self::FORMAT_BULAT);
        }
        $ws->getStyle("H{$r0}:H{$tot}")->getNumberFormat()->setFormatCode(self::FORMAT_PERSEN);
        $ws->getStyle("I{$r0}:I{$tot}")->getNumberFormat()->setFormatCode(self::FORMAT_JAM);

        // Baris total.
        $this->teks($ws, "A{$tot}", 'Total');
        $ws->mergeCells("A{$tot}:D{$tot}");
        foreach (['E', 'F', 'G', 'I', 'J', 'K', 'L'] as $kol) {
            $ws->setCellValue("{$kol}{$tot}", "=SUM({$kol}{$r0}:{$kol}{$akhir})");
        }
        $ws->setCellValue("H{$tot}", "=IF(COUNT(H{$r0}:H{$akhir})=0,0,AVERAGE(H{$r0}:H{$akhir}))");
        $ws->getStyle("A{$tot}:L{$tot}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => self::NAVY]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::KEPALA]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::NAVY]], 'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::NAVY]]],
        ]);
        $ws->getStyle("A{$tot}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT)->setIndent(1);
        $ws->getRowDimension($tot)->setRowHeight(26);

        $this->teks($ws, 'A'.($tot + 2), 'Keterangan: Jam lembur dari SPL berstatus disetujui. Hari izin, sakit, dan cuti dari pengajuan yang disetujui; pengajuan lintas bulan hanya dihitung bagian bulan ini. % Kehadiran = hari hadir ÷ hari kerja (Senin–Jumat, tanpa kalender libur); pada baris total berupa rata-rata.');
        $ws->mergeCells('A'.($tot + 2).':L'.($tot + 3));
        $ws->getStyle('A'.($tot + 2))->applyFromArray(['font' => ['size' => 9, 'italic' => true, 'color' => ['rgb' => self::INK2]], 'alignment' => ['wrapText' => true, 'vertical' => Alignment::VERTICAL_TOP]]);

        if ($n > 0) {
            // Penanda visual: keterlambatan memakai warna peringatan, lembur dan kehadiran memakai batang data.
            $terlambat = new Conditional;
            $terlambat->setConditionType(Conditional::CONDITION_CELLIS)->setOperatorType(Conditional::OPERATOR_GREATERTHAN)->addCondition('0');
            $terlambat->getStyle()->getFont()->setBold(true)->getColor()->setRGB('7A4F00');
            $terlambat->getStyle()->getFill()->setFillType(Fill::FILL_SOLID)->getEndColor()->setRGB('FFF3DC');
            $ws->getStyle("F{$r0}:F{$akhir}")->setConditionalStyles([$terlambat]);
            $ws->getStyle("H{$r0}:H{$akhir}")->setConditionalStyles([$this->batang(self::OK, '1')]);
            if ($this->ctx['baris']->sum('jam_lembur') > 0) {
                $ws->getStyle("I{$r0}:I{$akhir}")->setConditionalStyles([$this->batang(self::AKSEN)]);
            }

            $ws->setAutoFilter("A5:L{$akhir}");
        }
        $ws->freezePane('D6');

        $ws->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0);
        $ws->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(5, 5);
        $ws->getSheetView()->setZoomScale(100);
        $ws->getPageSetup()->setFitToPage(true);
        $ws->getPageMargins()->setLeft(0.4)->setRight(0.4)->setTop(0.5)->setBottom(0.6);
        $ws->getPageSetup()->setHorizontalCentered(true);
        $this->kakiHalaman($ws);
    }

    // ------------------------------------------------------------------ Sheet: Analisis

    /** @return array<string, mixed> Posisi tabel yang dirujuk grafik pada sheet Ringkasan. */
    private function susunAnalisis(Worksheet $ws): array
    {
        $rekap = "'".self::SHEET_REKAP."'!";
        $r0 = self::BARIS_DATA;
        $akhir = $this->ctx['akhir'];
        $semuaBaris = $this->ctx['baris'];
        $ws->setShowGridlines(false);
        $ws->getTabColor()->setRGB(self::GOLD);

        foreach (['A' => 28, 'B' => 14, 'C' => 14, 'D' => 14, 'E' => 14, 'F' => 14, 'G' => 14, 'H' => 12, 'I' => 12, 'J' => 12] as $kol => $lebar) {
            $ws->getColumnDimension($kol)->setWidth($lebar);
        }
        $this->banner($ws, 'A', 'J', 1, 'Analisis Kehadiran per Departemen', 'Periode '.$this->ctx['bulan'].'  ·  '.$this->ctx['lingkup']);

        // --- Tabel departemen
        $this->bagian($ws, 'A4', 'J4', 'Rekap per departemen');
        $kepala = ['Departemen', 'Karyawan', 'Hari Hadir', 'Tepat Waktu', 'Terlambat', 'Ketepatan Waktu', 'Jam Lembur', 'Hari Izin', 'Hari Sakit', 'Hari Cuti'];
        foreach ($kepala as $i => $j) {
            $this->teks($ws, chr(65 + $i).'5', $j);
        }
        $this->kepalaTabel($ws, 'A5:J5');
        $d0 = 6;
        $dep = $this->ctx['departemen'];
        $dN = $d0 + max(1, count($dep)) - 1;
        $kolDept = $rekap.'$D$'.$r0.':$D$'.$akhir;
        $sumber = fn (string $kol) => $rekap."\${$kol}\${$r0}:\${$kol}\${$akhir}";

        foreach ($dep as $i => $nama) {
            $r = $d0 + $i;
            $this->teks($ws, "A{$r}", $nama);
            $ws->setCellValue("B{$r}", "=COUNTIF({$kolDept},\$A{$r})");
            foreach (['C' => 'E', 'E' => 'F', 'G' => 'I', 'H' => 'J', 'I' => 'K', 'J' => 'L'] as $kolIni => $kolRekap) {
                $ws->setCellValue("{$kolIni}{$r}", "=SUMIF({$kolDept},\$A{$r},{$sumber($kolRekap)})");
            }
            $ws->setCellValue("D{$r}", "=C{$r}-E{$r}");
            $ws->setCellValue("F{$r}", "=IF(C{$r}=0,0,D{$r}/C{$r})");
            $ws->getRowDimension($r)->setRowHeight(22);
            if ($i % 2 === 1) {
                $ws->getStyle("A{$r}:J{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::ZEBRA);
            }
        }
        if ($dep === []) {
            $this->teks($ws, "A{$d0}", 'Belum ada data.');
        }
        $tot = $dN + 1;
        $this->teks($ws, "A{$tot}", 'Total');
        foreach (['B', 'C', 'D', 'E', 'G', 'H', 'I', 'J'] as $kol) {
            $ws->setCellValue("{$kol}{$tot}", "=SUM({$kol}{$d0}:{$kol}{$dN})");
        }
        $ws->setCellValue("F{$tot}", "=IF(C{$tot}=0,0,D{$tot}/C{$tot})");
        $ws->getStyle("A{$d0}:J{$tot}")->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['horizontal' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => self::GARIS]]],
        ]);
        $ws->getStyle("A{$d0}:A{$tot}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
        $ws->getStyle("A{$d0}:A{$dN}")->getFont()->setBold(true)->getColor()->setRGB(self::NAVY);
        foreach (['B', 'C', 'D', 'E', 'H', 'I', 'J'] as $kol) {
            $ws->getStyle("{$kol}{$d0}:{$kol}{$tot}")->getNumberFormat()->setFormatCode(self::FORMAT_BULAT);
        }
        $ws->getStyle("F{$d0}:F{$tot}")->getNumberFormat()->setFormatCode(self::FORMAT_PERSEN);
        $ws->getStyle("G{$d0}:G{$tot}")->getNumberFormat()->setFormatCode(self::FORMAT_JAM);
        $this->barisTotal($ws, "A{$tot}:J{$tot}");

        // --- Komposisi ketidakhadiran
        $k0 = $tot + 3;
        $this->bagian($ws, "A{$k0}", "J{$k0}", 'Komposisi izin, sakit, dan cuti');
        $this->teks($ws, 'A'.($k0 + 1), 'Jenis');
        $this->teks($ws, 'B'.($k0 + 1), 'Hari');
        $this->teks($ws, 'C'.($k0 + 1), 'Porsi');
        $this->kepalaTabel($ws, 'A'.($k0 + 1).':C'.($k0 + 1));
        $kt = $k0 + 5;
        foreach ([['Izin', 'J'], ['Sakit', 'K'], ['Cuti', 'L']] as $i => [$label, $kolRekap]) {
            $r = $k0 + 2 + $i;
            $this->teks($ws, "A{$r}", $label);
            $ws->setCellValue("B{$r}", "=SUM({$sumber($kolRekap)})");
            $ws->setCellValue("C{$r}", "=IF(\$B\${$kt}=0,0,B{$r}/\$B\${$kt})");
            $ws->getRowDimension($r)->setRowHeight(22);
        }
        $this->teks($ws, "A{$kt}", 'Total');
        $ws->setCellValue("B{$kt}", '=SUM(B'.($k0 + 2).':B'.($k0 + 4).')');
        $ws->setCellValue("C{$kt}", "=IF(B{$kt}=0,0,1)");
        $ws->getStyle('A'.($k0 + 2).":C{$kt}")->applyFromArray([
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['horizontal' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => self::GARIS]]],
        ]);
        $ws->getStyle('A'.($k0 + 2).":A{$kt}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
        $ws->getStyle('B'.($k0 + 2).":B{$kt}")->getNumberFormat()->setFormatCode(self::FORMAT_BULAT);
        $ws->getStyle('C'.($k0 + 2).":C{$kt}")->getNumberFormat()->setFormatCode(self::FORMAT_PERSEN);
        $this->barisTotal($ws, "A{$kt}:C{$kt}");

        // --- Peringkat (nilai tetap, diurutkan di server)
        $p0 = $kt + 3;
        $lembur = $semuaBaris->filter(fn (array $b) => $b['jam_lembur'] > 0)->sortBy([['jam_lembur', 'desc'], ['nama', 'asc']])->take(10)->values();
        $terlambat = $semuaBaris->filter(fn (array $b) => $b['hari_terlambat'] > 0)->sortBy([['hari_terlambat', 'desc'], ['nama', 'asc']])->take(10)->values();

        $posLembur = $this->peringkat($ws, $p0, 'Peringkat jam lembur (10 teratas)', 'Jam Lembur', $lembur, 'jam_lembur', self::FORMAT_JAM);
        $posTerlambat = $this->peringkat($ws, $p0 + max(1, $lembur->count()) + 5, 'Peringkat keterlambatan (10 teratas)', 'Hari Terlambat', $terlambat, 'hari_terlambat', self::FORMAT_BULAT);

        $ws->getPageSetup()->setOrientation(PageSetup::ORIENTATION_PORTRAIT)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(0)->setFitToPage(true);
        $ws->getPageMargins()->setLeft(0.4)->setRight(0.4)->setTop(0.5)->setBottom(0.6);
        $this->kakiHalaman($ws);

        return [
            'dept' => ['awal' => $d0, 'akhir' => $dN, 'ada' => $dep !== []],
            'komposisi' => ['awal' => $k0 + 2, 'akhir' => $k0 + 4, 'ada' => true],
            'lembur' => $posLembur,
            'terlambat' => $posTerlambat,
        ];
    }

    /** @return array{awal:int, akhir:int, ada:bool} */
    private function peringkat(Worksheet $ws, int $baris, string $judul, string $labelNilai, Collection $data, string $kunci, string $format): array
    {
        $this->bagian($ws, "A{$baris}", "J{$baris}", $judul);
        $this->teks($ws, 'A'.($baris + 1), 'Nama');
        $this->teks($ws, 'B'.($baris + 1), $labelNilai);
        $this->teks($ws, 'C'.($baris + 1), 'Departemen');
        $ws->mergeCells('C'.($baris + 1).':D'.($baris + 1));
        $this->kepalaTabel($ws, 'A'.($baris + 1).':D'.($baris + 1));
        $ws->getStyle('C'.($baris + 1))->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
        $awal = $baris + 2;

        if ($data->isEmpty()) {
            $this->teks($ws, "A{$awal}", 'Tidak ada data pada periode ini.');
            $ws->getStyle("A{$awal}")->applyFromArray(['font' => ['italic' => true, 'color' => ['rgb' => self::INK2]]]);

            return ['awal' => $awal, 'akhir' => $awal, 'ada' => false];
        }

        foreach ($data as $i => $b) {
            $r = $awal + $i;
            $this->teks($ws, "A{$r}", (string) $b['nama']);
            $ws->setCellValue("B{$r}", (float) $b[$kunci]);
            $this->teks($ws, "C{$r}", $b['dept']);
            $ws->mergeCells("C{$r}:D{$r}");
            $ws->getRowDimension($r)->setRowHeight(22);
            if ($i % 2 === 1) {
                $ws->getStyle("A{$r}:D{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(self::ZEBRA);
            }
        }
        $akhir = $awal + $data->count() - 1;
        $ws->getStyle("A{$awal}:D{$akhir}")->applyFromArray([
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['horizontal' => ['borderStyle' => Border::BORDER_HAIR, 'color' => ['rgb' => self::GARIS]]],
        ]);
        $ws->getStyle("A{$awal}:A{$akhir}")->getAlignment()->setIndent(1);
        $ws->getStyle("A{$awal}:A{$akhir}")->getFont()->setBold(true)->getColor()->setRGB(self::NAVY);
        $ws->getStyle("B{$awal}:B{$akhir}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $ws->getStyle("B{$awal}:B{$akhir}")->getNumberFormat()->setFormatCode($format);
        $ws->getStyle("C{$awal}:D{$akhir}")->getAlignment()->setIndent(1);

        return ['awal' => $awal, 'akhir' => $akhir, 'ada' => true];
    }

    // ------------------------------------------------------------------ Sheet: Ringkasan

    /** @param array<string, mixed> $pos */
    private function susunRingkasan(Worksheet $ws, array $pos): void
    {
        $rekap = "'".self::SHEET_REKAP."'!";
        $r0 = self::BARIS_DATA;
        $akhir = $this->ctx['akhir'];
        $rng = fn (string $kol) => $rekap."\${$kol}\${$r0}:\${$kol}\${$akhir}";
        $ws->setShowGridlines(false);
        $ws->getTabColor()->setRGB(self::NAVY);
        $ws->getColumnDimension('A')->setWidth(2);
        foreach (range('B', 'M') as $kol) {
            $ws->getColumnDimension($kol)->setWidth(13.5);
        }
        $ws->getRowDimension(1)->setRowHeight(8);

        $this->banner($ws, 'B', 'M', 2, 'Rekapitulasi Kehadiran dan Lembur', 'PT Prima Surface Indonesia  ·  Periode '.$this->ctx['bulan']);
        $this->teks($ws, 'B4', $this->ctx['lingkup'].'   |   Dicetak '.$this->ctx['dicetak'].' oleh '.$this->ctx['pembuat']);
        $ws->mergeCells('B4:M4');
        $ws->getStyle('B4:M4')->applyFromArray([
            'font' => ['size' => 10, 'color' => ['rgb' => self::INK2]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::KEPALA]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $ws->getRowDimension(4)->setRowHeight(22);
        $ws->getRowDimension(5)->setRowHeight(10);

        // --- Kartu indikator
        $hadir = (int) $this->ctx['baris']->sum('hari_hadir');
        $terlambat = (int) $this->ctx['baris']->sum('hari_terlambat');
        $lembur = (float) $this->ctx['baris']->sum('jam_lembur');
        $izin = (int) $this->ctx['baris']->sum('hari_izin');
        $sakit = (int) $this->ctx['baris']->sum('hari_sakit');
        $cuti = (int) $this->ctx['baris']->sum('hari_cuti');
        $n = $this->ctx['n'];
        $tepat = $hadir - $terlambat;

        $kartu = [
            ['KARYAWAN', "=COUNTA({$rng('B')})", self::FORMAT_BULAT, 'karyawan aktif', self::BLUE],
            ['TOTAL KEHADIRAN', "=SUM({$rng('E')})", self::FORMAT_BULAT, $n > 0 ? 'rata-rata '.$this->angka($hadir / $n).' hari per orang' : 'belum ada data', self::OK],
            ['KETERLAMBATAN', "=SUM({$rng('F')})", self::FORMAT_BULAT, 'kali terlambat masuk', self::WARN],
            ['KETEPATAN WAKTU', "=IF(SUM({$rng('E')})=0,0,SUM({$rng('G')})/SUM({$rng('E')}))", self::FORMAT_PERSEN, $hadir > 0 ? $this->angka($tepat).' dari '.$this->angka($hadir).' kehadiran' : 'belum ada presensi', self::AKSEN],
            ['JAM LEMBUR', "=SUM({$rng('I')})", self::FORMAT_JAM, 'jam lembur disetujui', self::GOLD],
            ['IZIN / SAKIT / CUTI', "=SUM({$rng('J')})+SUM({$rng('K')})+SUM({$rng('L')})", self::FORMAT_BULAT, $this->angka($izin).' izin · '.$this->angka($sakit).' sakit · '.$this->angka($cuti).' cuti', self::BAD],
        ];
        foreach ($kartu as $i => [$label, $rumus, $format, $sub, $warna]) {
            $a = chr(66 + $i * 2);
            $b = chr(67 + $i * 2);
            $this->teks($ws, "{$a}6", $label);
            $ws->setCellValue("{$a}7", $rumus);
            $this->teks($ws, "{$a}8", $sub);
            foreach ([6, 7, 8] as $baris) {
                $ws->mergeCells("{$a}{$baris}:{$b}{$baris}");
            }
            $ws->getStyle("{$a}6:{$b}8")->applyFromArray([
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFFFF']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => [
                    'left' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::GARIS]],
                    'right' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::GARIS]],
                    'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::GARIS]],
                    'top' => ['borderStyle' => Border::BORDER_THICK, 'color' => ['rgb' => $warna]],
                ],
            ]);
            $ws->getStyle("{$a}6")->getFont()->setSize(9)->setBold(true)->getColor()->setRGB(self::INK2);
            $ws->getStyle("{$a}7")->getFont()->setSize(24)->setBold(true)->getColor()->setRGB(self::NAVY);
            $ws->getStyle("{$a}7")->getNumberFormat()->setFormatCode($format);
            $ws->getStyle("{$a}8")->getFont()->setSize(9)->getColor()->setRGB(self::INK2);
            $ws->getStyle("{$a}8")->getAlignment()->setWrapText(true);
        }
        $ws->getRowDimension(6)->setRowHeight(24);
        $ws->getRowDimension(7)->setRowHeight(42);
        $ws->getRowDimension(8)->setRowHeight(30);
        $ws->getRowDimension(9)->setRowHeight(12);

        // --- Analisis singkat
        $this->bagian($ws, 'B10', 'M10', 'Analisis singkat');
        $baris = 11;
        foreach ($this->wawasan($hadir, $terlambat, $lembur, $izin, $sakit, $cuti) as $kalimat) {
            $this->teks($ws, "B{$baris}", '•  '.$kalimat);
            $ws->mergeCells("B{$baris}:M{$baris}");
            $ws->getStyle("B{$baris}")->applyFromArray(['alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1, 'wrapText' => true]]);
            $ws->getRowDimension($baris)->setRowHeight(22);
            $baris++;
        }
        $ws->getRowDimension($baris)->setRowHeight(12);

        // --- Grafik
        $baris += 1;
        $this->bagian($ws, "B{$baris}", "M{$baris}", 'Grafik analisis');
        $atas1 = $baris + 2;
        $bawah1 = $atas1 + 17;
        $atas2 = $bawah1 + 1;
        $bawah2 = $atas2 + 17;
        $ws->getRowDimension($baris + 1)->setRowHeight(8);

        $anl = "'".self::SHEET_ANALISIS."'!";
        $dept = $pos['dept'];
        $kom = $pos['komposisi'];

        if ($hadir > 0 && $dept['ada']) {
            $jumlah = $dept['akhir'] - $dept['awal'] + 1;
            $ws->addChart($this->grafikBatang(
                'kehadiranDepartemen', 'Kehadiran per departemen (hari)',
                $anl.'$A$'.$dept['awal'].':$A$'.$dept['akhir'], $jumlah,
                [['Tepat waktu', $anl.'$D$5', $anl.'$D$'.$dept['awal'].':$D$'.$dept['akhir'], self::OK], ['Terlambat', $anl.'$E$5', $anl.'$E$'.$dept['awal'].':$E$'.$dept['akhir'], self::WARN]],
                DataSeries::DIRECTION_COL, DataSeries::GROUPING_STACKED, true, false,
                "B{$atas1}", "G{$bawah1}",
            ));
        } else {
            $this->kosong($ws, "B{$atas1}", "G{$bawah1}", 'Kehadiran per departemen: belum ada presensi pada periode ini');
        }

        if ($izin + $sakit + $cuti > 0) {
            $ws->addChart($this->grafikDonat(
                'komposisi', 'Komposisi izin, sakit, dan cuti',
                $anl.'$A$'.$kom['awal'].':$A$'.$kom['akhir'], $anl.'$B$'.$kom['awal'].':$B$'.$kom['akhir'],
                "H{$atas1}", "M{$bawah1}",
            ));
        } else {
            $this->kosong($ws, "H{$atas1}", "M{$bawah1}", 'Tidak ada izin, sakit, atau cuti disetujui pada periode ini');
        }

        foreach ([['lembur', 'Jam lembur terbanyak', 'Jam Lembur', self::AKSEN, "B{$atas2}", "G{$bawah2}", '#,##0.0'], ['terlambat', 'Keterlambatan terbanyak (kali)', 'Hari Terlambat', self::WARN, "H{$atas2}", "M{$bawah2}", '#,##0']] as [$kunci, $judul, $seri, $warna, $kiri, $kanan, $format]) {
            $p = $pos[$kunci];
            if ($p['ada']) {
                $ws->addChart($this->grafikBatang(
                    $kunci, $judul,
                    $anl.'$A$'.$p['awal'].':$A$'.$p['akhir'], $p['akhir'] - $p['awal'] + 1,
                    [[$seri, $anl.'$B$'.($p['awal'] - 1), $anl.'$B$'.$p['awal'].':$B$'.$p['akhir'], $warna]],
                    DataSeries::DIRECTION_BAR, DataSeries::GROUPING_CLUSTERED, false, true,
                    $kiri, $kanan, $format, $kunci === 'terlambat' && $this->ctx['baris']->max('hari_terlambat') <= 10,
                ));
            } else {
                $this->kosong($ws, $kiri, $kanan, $judul.': tidak ada data pada periode ini');
            }
        }

        $ws->getPageSetup()->setOrientation(PageSetup::ORIENTATION_PORTRAIT)->setPaperSize(PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(1)->setFitToPage(true);
        $ws->getPageMargins()->setLeft(0.3)->setRight(0.3)->setTop(0.4)->setBottom(0.5);
        $ws->getPageSetup()->setHorizontalCentered(true);
        $ws->getPageSetup()->setPrintArea("A1:N{$bawah2}");
        $this->kakiHalaman($ws);
    }

    /** @return list<string> */
    private function wawasan(int $hadir, int $terlambat, float $lembur, int $izin, int $sakit, int $cuti): array
    {
        $baris = $this->ctx['baris'];
        $n = $this->ctx['n'];
        $hk = $this->ctx['hariKerja'];
        $kalimat = [];

        if ($n === 0) {
            return ['Tidak ada karyawan aktif pada lingkup ini, sehingga belum ada yang dapat dianalisis.'];
        }

        if ($hadir > 0) {
            $rata = $hadir / $n;
            $kalimat[] = "Dari {$n} karyawan tercatat ".$this->angka($hadir).' hari hadir, rata-rata '.$this->angka($rata).' hari per karyawan'
                .($hk > 0 ? ' ('.round(min(1, $rata / $hk) * 100).'% dari '.$hk.' hari kerja).' : '.');
            $kalimat[] = 'Ketepatan waktu '.round(($hadir - $terlambat) / $hadir * 100).'%: '.$this->angka($terlambat).' dari '.$this->angka($hadir).' kehadiran tercatat terlambat.';

            $telat = $baris->sortBy([['hari_terlambat', 'desc'], ['nama', 'asc']])->first();
            $kalimat[] = $terlambat > 0
                ? 'Keterlambatan terbanyak: '.$telat['nama'].' ('.$telat['hari_terlambat'].' kali).'
                : 'Tidak ada keterlambatan pada periode ini.';
        } else {
            $kalimat[] = "Belum ada presensi masuk dari {$n} karyawan pada periode ini.";
        }

        $lembur1 = $baris->sortBy([['jam_lembur', 'desc'], ['nama', 'asc']])->first();
        $kalimat[] = $lembur > 0
            ? 'Lembur terbanyak: '.$lembur1['nama'].' ('.$this->angka((float) $lembur1['jam_lembur']).' jam); total lembur disetujui '.$this->angka($lembur).' jam.'
            : 'Belum ada lembur disetujui pada periode ini.';

        $kalimat[] = $izin + $sakit + $cuti > 0
            ? 'Ketidakhadiran disetujui: '.$this->angka($izin).' hari izin, '.$this->angka($sakit).' hari sakit, dan '.$this->angka($cuti).' hari cuti.'
            : 'Tidak ada izin, sakit, atau cuti disetujui pada periode ini.';

        $perDept = $baris->groupBy(fn (array $b) => mb_strtolower($b['dept']))->map(fn (Collection $g) => [
            'nama' => $g->first()['dept'], 'hadir' => $g->sum('hari_hadir'), 'telat' => $g->sum('hari_terlambat'),
        ])->filter(fn (array $d) => $d['hadir'] > 0);
        if ($perDept->count() > 1 && $terlambat > 0) {
            $terendah = $perDept->sortBy(fn (array $d) => ($d['hadir'] - $d['telat']) / $d['hadir'])->first();
            $kalimat[] = 'Ketepatan waktu terendah ada di departemen '.$terendah['nama'].' ('.round(($terendah['hadir'] - $terendah['telat']) / $terendah['hadir'] * 100).'%).';
        }

        return $kalimat;
    }

    // ------------------------------------------------------------------ Grafik

    /**
     * @param  list<array{0:string,1:string,2:string,3:string}>  $seri  [label, sel judul, rentang nilai, warna]
     */
    private function grafikBatang(string $nama, string $judul, string $kategori, int $jumlah, array $seri, string $arah, string $pengelompokan, bool $legenda, bool $urutanAtasKeBawah, string $kiriAtas = 'A1', string $kananBawah = 'H16', string $formatLabel = '#,##0;;', bool $sumbuBulat = false): Chart
    {
        $label = [];
        $nilai = [];
        foreach ($seri as [, $selJudul, $rentang, $warna]) {
            $label[] = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, $selJudul, null, 1);
            $nilai[] = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, $rentang, null, $jumlah, [], null, $warna);
        }
        $seriData = new DataSeries(
            DataSeries::TYPE_BARCHART, $pengelompokan, array_keys($seri), $label,
            [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, $kategori, null, $jumlah)],
            $nilai, $arah,
        );

        $tata = new Layout;
        $tata->setShowVal(true)->setShowCatName(false)->setShowSerName(false)->setShowPercent(false)->setShowLegendKey(false)->setNumFmtCode($formatLabel);
        $area = new PlotArea($tata, [$seriData]);

        $x = new Axis;
        $y = new Axis;
        $x->setAxisText($this->teksSumbu());
        $y->setAxisText($this->teksSumbu());
        $garis = new GridLines;
        $garis->setLineColorProperties(self::GARIS);
        $y->setMajorGridlines($garis);
        $y->setAxisNumberProperties('#,##0');
        if ($sumbuBulat) {
            // Hitungan hari/kali tidak boleh bernilai pecahan pada sumbu.
            $y->setAxisOption('major_unit', 1);
        }
        if ($urutanAtasKeBawah) {
            $x->setAxisOrientation(Properties::ORIENTATION_REVERSED);
            $y->setAxisOption('horizontal_crosses', 'max');
        }

        $grafik = new Chart(
            $nama, $this->judulGrafik($judul), $legenda ? new Legend(Legend::POSITION_BOTTOM, null, false) : null,
            $area, true, DataSeries::EMPTY_AS_GAP, null, null, $x, $y,
        );
        $this->letakkan($grafik, $kiriAtas, $kananBawah);

        return $grafik;
    }

    private function grafikDonat(string $nama, string $judul, string $kategori, string $nilai, string $kiriAtas, string $kananBawah): Chart
    {
        $seri = new DataSeries(
            DataSeries::TYPE_DONUTCHART, null, [0],
            [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, null, null, 1)],
            [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, $kategori, null, 3)],
            [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, $nilai, null, 3, [], null, [self::AKSEN, self::BAD, self::GOLD])],
        );
        $tata = new Layout;
        $tata->setShowVal(true)->setShowPercent(false)->setShowCatName(false)->setShowSerName(false)->setShowLegendKey(false)->setNumFmtCode('#,##0;;');
        $area = new PlotArea($tata, [$seri]);
        $grafik = new Chart($nama, $this->judulGrafik($judul), new Legend(Legend::POSITION_BOTTOM, null, false), $area, true, DataSeries::EMPTY_AS_GAP);
        $this->letakkan($grafik, $kiriAtas, $kananBawah);

        return $grafik;
    }

    private function letakkan(Chart $grafik, string $kiriAtas, string $kananBawah): void
    {
        $grafik->setTopLeftPosition($kiriAtas, 6, 4);
        $grafik->setBottomRightPosition($kananBawah, 84, 0);
        $grafik->getBorderLines()->setLineColorProperties(self::GARIS);
    }

    private function judulGrafik(string $teks): Title
    {
        $judul = new Title($teks);
        $font = new Font;
        $font->setBold(true)->setSize(12)->setName('Calibri');
        $font->getColor()->setRGB(self::NAVY);
        $judul->setFont($font);

        return $judul;
    }

    private function teksSumbu(): AxisText
    {
        $teks = new AxisText;
        $teks->getFont()->setSize(9)->setName('Calibri')->getColor()->setRGB(self::INK2);

        return $teks;
    }

    /** Batang data pada sel; $maks 'max' = relatif terhadap nilai terbesar, atau angka tetap (mis. 1 untuk persentase penuh). */
    private function batang(string $warna, string $maks = 'max'): Conditional
    {
        $data = new ConditionalDataBar;
        $data->setMinimumConditionalFormatValueObject(new ConditionalFormatValueObject('num', '0'));
        $data->setMaximumConditionalFormatValueObject($maks === 'max' ? new ConditionalFormatValueObject('max') : new ConditionalFormatValueObject('num', $maks));
        $data->setColor('FF'.$warna);
        $aturan = new Conditional;
        $aturan->setConditionType(Conditional::CONDITION_DATABAR);
        $aturan->setDataBar($data);

        return $aturan;
    }

    // ------------------------------------------------------------------ Gaya bersama

    private function banner(Worksheet $ws, string $dari, string $sampai, int $baris, string $judul, string $subjudul): void
    {
        $this->teks($ws, "{$dari}{$baris}", $judul);
        $this->teks($ws, "{$dari}".($baris + 1), $subjudul);
        $ws->mergeCells("{$dari}{$baris}:{$sampai}{$baris}");
        $ws->mergeCells("{$dari}".($baris + 1).":{$sampai}".($baris + 1));
        $ws->getStyle("{$dari}{$baris}:{$sampai}".($baris + 1))->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::NAVY]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1],
        ]);
        $ws->getStyle("{$dari}{$baris}")->getFont()->setSize(20)->setBold(true)->getColor()->setRGB('FFFFFF');
        $ws->getStyle("{$dari}".($baris + 1))->getFont()->setSize(11)->getColor()->setRGB(self::GOLD);
        $ws->getStyle("{$dari}".($baris + 1).":{$sampai}".($baris + 1))->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THICK)->getColor()->setRGB(self::GOLD);
        $ws->getRowDimension($baris)->setRowHeight(36);
        $ws->getRowDimension($baris + 1)->setRowHeight(24);
    }

    private function bagian(Worksheet $ws, string $dari, string $sampai, string $judul): void
    {
        $this->teks($ws, $dari, mb_strtoupper($judul));
        $ws->mergeCells("{$dari}:{$sampai}");
        $ws->getStyle("{$dari}:{$sampai}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => self::NAVY]],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['bottom' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::GOLD]]],
        ]);
        $ws->getRowDimension((int) preg_replace('/\D/', '', $dari))->setRowHeight(24);
    }

    private function kepalaTabel(Worksheet $ws, string $rentang): void
    {
        $ws->getStyle($rentang)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::NAVY]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
        $baris = (int) preg_replace('/^[A-Z]+(\d+):.*$/', '$1', $rentang);
        $ws->getRowDimension($baris)->setRowHeight(30);
        $ws->getStyle(explode(':', $rentang)[0])->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
    }

    private function barisTotal(Worksheet $ws, string $rentang): void
    {
        $ws->getStyle($rentang)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => self::NAVY]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::KEPALA]],
            'borders' => ['top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::NAVY]], 'bottom' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => self::NAVY]]],
        ]);
        $ws->getRowDimension((int) preg_replace('/^[A-Z]+(\d+):.*$/', '$1', $rentang))->setRowHeight(24);
    }

    private function kosong(Worksheet $ws, string $kiriAtas, string $kananBawah, string $pesan): void
    {
        $kolKiri = preg_replace('/\d/', '', $kiriAtas);
        $kolKanan = preg_replace('/\d/', '', $kananBawah);
        $sel = $kolKiri.((int) preg_replace('/\D/', '', $kiriAtas) + 7);
        $this->teks($ws, $sel, $pesan);
        $ws->mergeCells("{$sel}:{$kolKanan}".preg_replace('/\D/', '', $sel));
        $ws->getStyle($sel)->applyFromArray([
            'font' => ['italic' => true, 'color' => ['rgb' => self::INK2]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);
    }

    private function kakiHalaman(Worksheet $ws): void
    {
        $ws->getHeaderFooter()->setOddFooter('&L&8PT Prima Surface Indonesia  ·  Prima Presence&C&8Halaman &P dari &N&R&8Dicetak &D');
    }

    /** Teks selalu disimpan sebagai string agar isi yang diawali "=" tidak pernah dibaca sebagai rumus. */
    private function teks(Worksheet $ws, string $sel, string $nilai): void
    {
        $ws->setCellValueExplicit($sel, $nilai, DataType::TYPE_STRING);
    }

    private function angka(float|int $nilai): string
    {
        return rtrim(rtrim(number_format((float) $nilai, 1, ',', '.'), '0'), ',');
    }

    private function hariKerja(Carbon $awal): int
    {
        $batas = $this->batasHari($awal);
        if ($batas === null) {
            return 0;
        }

        $jumlah = 0;
        for ($hari = $awal->copy(); $hari->lte($batas); $hari->addDay()) {
            if ($hari->isWeekday()) {
                $jumlah++;
            }
        }

        return $jumlah;
    }

    /** Hari terakhir yang dihitung: akhir bulan untuk bulan lampau, hari ini untuk bulan berjalan, null untuk bulan depan. */
    private function batasHari(Carbon $awal): ?Carbon
    {
        $hariIni = now()->startOfDay();
        $akhirBulan = $awal->copy()->endOfMonth()->startOfDay();

        return match (true) {
            $hariIni->lt($awal) => null,
            $hariIni->lt($akhirBulan) => $hariIni,
            default => $akhirBulan,
        };
    }
}
