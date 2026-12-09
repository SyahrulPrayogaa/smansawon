<x-filament-panels::page>
    <x-filament::section>
        {{ $this->form }}
    </x-filament::section>

    @php
        $analysis = $this->getAnalysis();
    @endphp

    @if (!$analysis)
        <x-filament::section style="margin-top: 1rem">
            <p style="font-size: 14px; color: #6b7280;">
                Pilih kelas, mata pelajaran, dan paket ujian terlebih dahulu untuk menampilkan analisis.
            </p>
        </x-filament::section>
    @elseif ($analysis['summary']['participants'] === 0)
        <x-filament::section style="margin-top: 1rem">
            <p style="font-size: 14px; color: #6b7280;">
                Belum ada siswa kelas {{ $analysis['class_room']['name'] }} yang menyelesaikan ujian ini.
                Analisis hanya menghitung siswa yang sudah mengumpulkan ujian atau waktunya habis.
            </p>
        </x-filament::section>
    @else
        @php
            $summary = $analysis['summary'];
        @endphp

        <x-filament::section style="margin-top: 1rem">
            <x-slot name="heading">
                Kelas {{ $analysis['class_room']['name'] }} • {{ $analysis['exam']['subject'] }} •
                {{ $analysis['exam']['title'] }}
            </x-slot>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 16px;">
                <div>
                    <div style="font-size: 13px; color: #6b7280;">Peserta Selesai</div>
                    <div style="font-size: 26px; font-weight: 800;">{{ $summary['participants'] }}</div>
                </div>
                <div>
                    <div style="font-size: 13px; color: #6b7280;">Jumlah Soal</div>
                    <div style="font-size: 26px; font-weight: 800;">{{ $summary['total_questions'] }}</div>
                </div>
                <div>
                    <div style="font-size: 13px; color: #6b7280;">Rata-rata Nilai</div>
                    <div style="font-size: 26px; font-weight: 800;">{{ $summary['average'] ?? '-' }}</div>
                </div>
                <div>
                    <div style="font-size: 13px; color: #6b7280;">Tertinggi</div>
                    <div style="font-size: 26px; font-weight: 800;">{{ $summary['highest'] ?? '-' }}</div>
                </div>
                <div>
                    <div style="font-size: 13px; color: #6b7280;">Terendah</div>
                    <div style="font-size: 26px; font-weight: 800;">{{ $summary['lowest'] ?? '-' }}</div>
                </div>
            </div>
        </x-filament::section>

        <x-filament::section style="margin-top: 1rem">
            <x-slot name="heading">
                Analisis Butir Soal
            </x-slot>

            <x-slot name="description">
                Klik baris soal untuk melihat siapa saja yang menjawab benar, salah, atau tidak menjawab.
                % Benar adalah persentase siswa yang menjawab benar dari seluruh peserta yang sudah selesai.
            </x-slot>

            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 14px;">
                    <thead>
                        <tr style="border-bottom: 1px solid #e5e7eb;">
                            <th style="padding: 12px; text-align: left; width: 40px;"></th>
                            <th style="padding: 12px; text-align: left; white-space: nowrap;">No</th>
                            <th style="padding: 12px; text-align: left; min-width: 260px;">Soal</th>
                            <th style="padding: 12px; text-align: center;">Benar</th>
                            <th style="padding: 12px; text-align: center;">Salah</th>
                            <th style="padding: 12px; text-align: center;">Kosong</th>
                            <th style="padding: 12px; text-align: center; white-space: nowrap;">% Benar</th>
                        </tr>
                    </thead>

                    @foreach ($analysis['questions'] as $row)
                        <tbody x-data="{ open: false }" style="border-bottom: 1px solid #f3f4f6;">
                            <tr x-on:click="open = !open" style="cursor: pointer;">
                                <td style="padding: 12px; vertical-align: top; color: #6b7280;">
                                    <span x-text="open ? '▾' : '▸'"></span>
                                </td>
                                <td style="padding: 12px; vertical-align: top; font-weight: 700;">
                                    {{ $row['number'] }}
                                </td>
                                <td style="padding: 12px; vertical-align: top;">
                                    <span class="exam-math">{{ $row['text'] ?: '(soal berupa gambar)' }}</span>
                                    @if ($row['has_image'])
                                        <span style="color: #6b7280; font-size: 12px;">[gambar]</span>
                                    @endif
                                    @if ($row['is_statement'])
                                        <x-filament::badge color="info" size="sm">Pernyataan
                                            B/S</x-filament::badge>
                                    @endif
                                </td>
                                <td
                                    style="padding: 12px; vertical-align: top; text-align: center; font-weight: 700; color: #15803d;">
                                    {{ $row['correct_count'] }}
                                </td>
                                <td
                                    style="padding: 12px; vertical-align: top; text-align: center; font-weight: 700; color: #b91c1c;">
                                    {{ $row['wrong_count'] }}
                                </td>
                                <td style="padding: 12px; vertical-align: top; text-align: center; color: #6b7280;">
                                    {{ $row['empty_count'] }}
                                </td>
                                <td style="padding: 12px; vertical-align: top; text-align: center; font-weight: 700;">
                                    {{ $row['percent_correct'] !== null ? $row['percent_correct'] . '%' : '-' }}
                                </td>
                            </tr>

                            <tr x-show="open" x-cloak>
                                <td colspan="7" style="padding: 4px 12px 20px 52px;">
                                    {{-- Sebaran jawaban --}}
                                    @if (count($row['options']) > 0)
                                        <div style="font-size: 13px; font-weight: 700; margin-bottom: 6px;">
                                            {{ $row['is_statement'] ? 'Ketepatan jawaban per pernyataan' : 'Sebaran pilihan jawaban' }}
                                        </div>

                                        <div style="margin-bottom: 16px; font-size: 13px;">
                                            @foreach ($row['options'] as $opt)
                                                <div style="margin-bottom: 4px;">
                                                    <strong>{{ $opt['label'] }}.</strong>
                                                    <span class="exam-math">{{ $opt['text'] }}</span>
                                                    @if ($opt['has_image'])
                                                        <span style="color: #6b7280;">[gambar]</span>
                                                    @endif
                                                    —
                                                    @if ($opt['is_statement'])
                                                        kunci:
                                                        <strong>{{ $opt['is_correct'] ? 'Benar' : 'Salah' }}</strong>;
                                                        dijawab Benar {{ $opt['true_count'] }}, Salah
                                                        {{ $opt['false_count'] }};
                                                        tepat {{ $opt['matched'] }}/{{ $row['answered'] }}
                                                        ({{ $opt['matched_percent'] }}%)
                                                    @else
                                                        dipilih {{ $opt['chosen'] }} siswa
                                                        ({{ $opt['chosen_percent'] }}%)
                                                        @if ($opt['is_correct'])
                                                            <x-filament::badge color="success"
                                                                size="sm">kunci</x-filament::badge>
                                                        @endif
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif

                                    {{-- Daftar siswa --}}
                                    <div
                                        style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
                                        <div>
                                            <div style="font-weight: 700; color: #15803d; margin-bottom: 6px;">
                                                Menjawab Benar ({{ $row['correct_count'] }})
                                            </div>
                                            @forelse ($row['correct_students'] as $student)
                                                <div style="font-size: 13px; margin-bottom: 2px;">
                                                    {{ $student['name'] }}
                                                    <span style="color: #9ca3af;">({{ $student['nisn'] }})</span>
                                                </div>
                                            @empty
                                                <div style="font-size: 13px; color: #9ca3af;">-</div>
                                            @endforelse
                                        </div>

                                        <div>
                                            <div style="font-weight: 700; color: #b91c1c; margin-bottom: 6px;">
                                                Menjawab Salah ({{ $row['wrong_count'] }})
                                            </div>
                                            @forelse ($row['wrong_students'] as $student)
                                                <div style="font-size: 13px; margin-bottom: 2px;">
                                                    {{ $student['name'] }}
                                                    <span style="color: #9ca3af;">({{ $student['nisn'] }})</span>
                                                </div>
                                            @empty
                                                <div style="font-size: 13px; color: #9ca3af;">-</div>
                                            @endforelse
                                        </div>

                                        <div>
                                            <div style="font-weight: 700; color: #6b7280; margin-bottom: 6px;">
                                                Tidak Menjawab ({{ $row['empty_count'] }})
                                            </div>
                                            @forelse ($row['empty_students'] as $student)
                                                <div style="font-size: 13px; margin-bottom: 2px;">
                                                    {{ $student['name'] }}
                                                    <span style="color: #9ca3af;">({{ $student['nisn'] }})</span>
                                                </div>
                                            @empty
                                                <div style="font-size: 13px; color: #9ca3af;">-</div>
                                            @endforelse
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    @endforeach
                </table>
            </div>
        </x-filament::section>
    @endif

    @once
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

        <script>
            function typesetExamMath() {
                if (window.MathJax && MathJax.typesetPromise) {
                    MathJax.typesetPromise();
                }
            }

            document.addEventListener('DOMContentLoaded', typesetExamMath);
            document.addEventListener('livewire:navigated', typesetExamMath);

            // Render ulang rumus setiap kali Livewire memperbarui halaman (ganti filter).
            document.addEventListener('livewire:init', function() {
                Livewire.hook('morph.updated', function() {
                    typesetExamMath();
                });
            });
        </script>
    @endonce
</x-filament-panels::page>
