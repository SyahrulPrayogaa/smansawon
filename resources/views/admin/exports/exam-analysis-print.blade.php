<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Analisis Hasil Ujian - {{ $analysis['exam']['title'] }} - {{ $analysis['class_room']['name'] }}</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: "Helvetica Neue", Arial, sans-serif;
            font-size: 12px;
            color: #111827;
            margin: 0;
            padding: 24px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        h1 {
            font-size: 18px;
            margin: 0 0 4px;
        }

        h2 {
            font-size: 14px;
            margin: 0 0 8px;
        }

        .toolbar {
            display: flex;
            gap: 8px;
            margin-bottom: 20px;
            padding: 12px;
            background: #f3f4f6;
            border-radius: 8px;
        }

        .toolbar button {
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 700;
            border: 0;
            border-radius: 6px;
            background: #1e3a8a;
            color: #fff;
            cursor: pointer;
        }

        .meta {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 2px 24px;
            margin: 10px 0 14px;
        }

        .meta div span {
            display: inline-block;
            min-width: 120px;
            color: #4b5563;
        }

        .summary {
            display: flex;
            gap: 10px;
            margin-bottom: 16px;
        }

        .summary .box {
            flex: 1;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            padding: 8px 10px;
        }

        .summary .box .label {
            font-size: 10px;
            color: #6b7280;
        }

        .summary .box .value {
            font-size: 16px;
            font-weight: 800;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            border: 1px solid #d1d5db;
            padding: 5px 6px;
            vertical-align: top;
        }

        th {
            background: #f3f4f6;
            font-size: 11px;
            text-align: left;
        }

        thead {
            display: table-header-group;
        }

        tr {
            page-break-inside: avoid;
        }

        .center {
            text-align: center;
        }

        .muted {
            color: #6b7280;
        }

        .opts {
            margin-top: 3px;
            font-size: 10px;
            color: #4b5563;
        }

        .opts .key {
            font-weight: 800;
            color: #15803d;
        }

        .badge {
            display: inline-block;
            padding: 1px 7px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
        }

        .badge-success {
            background: #dcfce7;
            color: #166534;
        }

        .badge-warning {
            background: #fef9c3;
            color: #854d0e;
        }

        .badge-danger {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge-gray {
            background: #e5e7eb;
            color: #374151;
        }

        .matrix th,
        .matrix td {
            text-align: center;
            padding: 4px 3px;
            font-size: 10px;
        }

        .matrix td.name,
        .matrix th.name {
            text-align: left;
            white-space: nowrap;
            min-width: 140px;
        }

        .ok {
            color: #15803d;
            font-weight: 800;
        }

        .bad {
            color: #b91c1c;
            font-weight: 800;
            background: #fef2f2;
        }

        .none {
            color: #9ca3af;
        }

        .legend {
            margin: 6px 0 10px;
            font-size: 11px;
        }

        .page-break {
            page-break-before: always;
            break-before: page;
        }

        @page {
            size: A4 landscape;
            margin: 12mm;
        }

        @media print {
            .toolbar {
                display: none;
            }

            body {
                padding: 0;
            }
        }
    </style>

    <script>
        window.MathJax = {
            tex: {
                inlineMath: [
                    ['\\(', '\\)']
                ],
                displayMath: [
                    ['\\[', '\\]']
                ],
                processEscapes: true
            },
            svg: {
                fontCache: 'global'
            }
        };
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-svg.js"></script>
</head>

<body>
    @php
        $summary = $analysis['summary'];
        $questions = $analysis['questions'];
    @endphp

    <div class="toolbar">
        <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
        <button type="button" onclick="window.close()" style="background:#6b7280;">Tutup</button>
    </div>

    {{-- ===================== HALAMAN 1: REKAP SOAL ===================== --}}
    <h1>Analisis Hasil Ujian</h1>

    <div class="meta">
        <div><span>Paket Ujian</span>: {{ $analysis['exam']['title'] }}</div>
        <div><span>Kelas</span>: {{ $analysis['class_room']['name'] }}</div>
        <div><span>Mata Pelajaran</span>: {{ $analysis['exam']['subject'] }}</div>
        <div><span>Tanggal Ujian</span>: {{ $analysis['exam']['date'] }}</div>
    </div>

    <div class="summary">
        <div class="box">
            <div class="label">Peserta Selesai</div>
            <div class="value">{{ $summary['participants'] }}</div>
        </div>
        <div class="box">
            <div class="label">Jumlah Soal</div>
            <div class="value">{{ $summary['total_questions'] }}</div>
        </div>
        <div class="box">
            <div class="label">Rata-rata Nilai</div>
            <div class="value">{{ $summary['average'] ?? '-' }}</div>
        </div>
        <div class="box">
            <div class="label">Nilai Tertinggi</div>
            <div class="value">{{ $summary['highest'] ?? '-' }}</div>
        </div>
        <div class="box">
            <div class="label">Nilai Terendah</div>
            <div class="value">{{ $summary['lowest'] ?? '-' }}</div>
        </div>
    </div>

    <h2>Rekap Jawaban per Soal</h2>

    @if ($summary['participants'] === 0)
        <p class="muted">Belum ada siswa di kelas ini yang menyelesaikan ujian.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th class="center" style="width: 32px;">No</th>
                    <th>Soal</th>
                    <th class="center" style="width: 48px;">Benar</th>
                    <th class="center" style="width: 48px;">Salah</th>
                    <th class="center" style="width: 48px;">Kosong</th>
                    <th class="center" style="width: 56px;">% Benar</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($questions as $row)
                    <tr>
                        <td class="center"><strong>{{ $row['number'] }}</strong></td>
                        <td>
                            <div>
                                {{ $row['text'] ?: '(soal berupa gambar)' }}
                                @if ($row['has_image'])
                                    <span class="muted">[gambar]</span>
                                @endif
                            </div>

                            @if (count($row['options']) > 0)
                                <div class="opts">
                                    @if ($row['is_statement'])
                                        Pernyataan tepat dijawab:
                                        @foreach ($row['options'] as $opt)
                                            <span>{{ $opt['label'] }}
                                                ({{ $opt['is_correct'] ? 'B' : 'S' }})
                                                :
                                                {{ $opt['matched'] }}/{{ $row['answered'] }}</span>{{ !$loop->last ? ' · ' : '' }}
                                        @endforeach
                                    @else
                                        Sebaran pilihan:
                                        @foreach ($row['options'] as $opt)
                                            <span class="{{ $opt['is_correct'] ? 'key' : '' }}">{{ $opt['label'] }}:
                                                {{ $opt['chosen'] }}{{ $opt['is_correct'] ? ' ✓' : '' }}</span>{{ !$loop->last ? ' · ' : '' }}
                                        @endforeach
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="center ok">{{ $row['correct_count'] }}</td>
                        <td class="center" style="color:#b91c1c; font-weight:800;">{{ $row['wrong_count'] }}</td>
                        <td class="center muted">{{ $row['empty_count'] }}</td>
                        <td class="center">
                            <strong>{{ $row['percent_correct'] !== null ? $row['percent_correct'] . '%' : '-' }}</strong>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <p class="muted" style="margin-top: 8px; font-size: 10px;">
            % Benar = persentase siswa yang menjawab benar dari seluruh peserta yang sudah selesai mengerjakan.
        </p>

        {{-- ===================== HALAMAN BERIKUTNYA: MATRIKS PER SISWA ===================== --}}
        <div class="page-break"></div>

        <h2>Rekap Jawaban per Siswa</h2>
        <div class="meta" style="margin-top: 0;">
            <div><span>Paket Ujian</span>: {{ $analysis['exam']['title'] }}</div>
            <div><span>Kelas</span>: {{ $analysis['class_room']['name'] }}</div>
        </div>

        <div class="legend">
            <span class="ok">✓</span> benar &nbsp; <span style="color:#b91c1c; font-weight:800;">✗</span> salah
            &nbsp; <span class="none">–</span> tidak dijawab
        </div>

        <table class="matrix">
            <thead>
                <tr>
                    <th style="width: 26px;">No</th>
                    <th class="name">Nama Siswa</th>
                    @foreach ($questions as $row)
                        <th>{{ $row['number'] }}</th>
                    @endforeach
                    <th>B</th>
                    <th>S</th>
                    <th>K</th>
                    <th>Nilai</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($analysis['students'] as $student)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td class="name">{{ $student['name'] }}</td>
                        @foreach ($student['marks'] as $mark)
                            @if ($mark === 'correct')
                                <td class="ok">✓</td>
                            @elseif ($mark === 'wrong')
                                <td class="bad">✗</td>
                            @else
                                <td class="none">–</td>
                            @endif
                        @endforeach
                        <td class="ok">{{ $student['correct'] }}</td>
                        <td style="color:#b91c1c; font-weight:800;">{{ $student['wrong'] }}</td>
                        <td class="muted">{{ $student['empty'] }}</td>
                        <td><strong>{{ $student['score'] !== null ? number_format($student['score'], 2) : '-' }}</strong>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th></th>
                    <th class="name">% Siswa Benar</th>
                    @foreach ($questions as $row)
                        <th>{{ $row['percent_correct'] !== null ? round($row['percent_correct']) : '-' }}</th>
                    @endforeach
                    <th colspan="4"></th>
                </tr>
            </tfoot>
        </table>

        <p class="muted" style="margin-top: 8px; font-size: 10px;">
            B = jumlah benar, S = jumlah salah, K = jumlah tidak dijawab.
        </p>
    @endif
</body>

</html>
