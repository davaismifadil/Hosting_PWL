@extends('layouts.app', ['title' => 'Monitoring: ' . $matkul->nama_matkul . ' - SISPRAK'])

@section('content')
<!-- Navigasi Balik & Header -->
<div class="mb-6">
    <a href="{{ route('dosen.dashboard') }}" class="inline-flex items-center space-x-1.5 text-xs font-semibold text-slate-500 hover:text-amber-800 mb-2 transition">
        <i class="fa-solid fa-arrow-left text-[11px]"></i>
        <span>Kembali ke Dashboard Dosen</span>
    </a>

    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2 mb-1">
                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-[#ffcc00]/20 text-slate-900 border border-[#ffcc00]/40">
                    {{ $matkul->kode_matkul }}
                </span>
                <span class="text-xs text-slate-500">&bull; {{ $matkul->sks }} SKS</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">{{ $matkul->nama_matkul }}</h1>
            <p class="text-xs text-slate-500 mt-0.5 flex items-center space-x-2">
                <span>Kode Gabung: <strong class="font-mono text-slate-700">{{ $matkul->kode_gabung }}</strong></span>
                <button type="button" onclick="copyCode('{{ $matkul->kode_gabung }}', this)" 
                        class="p-1 text-slate-400 hover:text-amber-700 transition" title="Salin Kode">
                    <i class="fa-regular fa-copy text-xs"></i>
                </button>
            </p>
        </div>

        <div class="flex items-center space-x-2">
            <button onclick="openModal('modalSupervisi')" 
                    class="px-3.5 py-2 text-xs font-bold bg-[#ffcc00] hover:bg-[#e6b800] text-slate-950 rounded-xl shadow-xs transition flex items-center space-x-1.5 border border-[#e6b800]/40">
                <i class="fa-solid fa-clipboard-check"></i>
                <span>Beri Catatan Supervisi</span>
            </button>
            <a href="{{ route('forum.index', $matkul->id_matkul) }}" 
               class="px-3.5 py-2 text-xs font-semibold bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 rounded-xl shadow-xs transition flex items-center space-x-1.5">
                <i class="fa-solid fa-comments text-slate-400"></i>
                <span>Forum Kelas</span>
            </a>
        </div>
    </div>
</div>

<!-- Info Asisten Dosen Terdaftar & Bobot Penilaian Praktikum -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-6">
    <!-- 1. Asisten Dosen Terdaftar (List Vertikal ke Bawah: Nama, NPM, Prodi) -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-100">
                <div class="flex items-center space-x-2">
                    <div class="w-7 h-7 rounded-lg bg-[#ffcc00]/20 text-slate-900 flex items-center justify-center text-xs border border-[#ffcc00]/30">
                        <i class="fa-solid fa-user-gear"></i>
                    </div>
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide">Asisten Dosen Terdaftar</h3>
                </div>
                <span class="px-2.5 py-0.5 text-[10px] font-bold rounded-full bg-slate-100 text-slate-600">
                    {{ $asprakList->count() }} Asisten
                </span>
            </div>

            <div class="space-y-2.5">
                @forelse ($asprakList as $item)
                    @php $asdos = $item->asisten; @endphp
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between gap-3">
                        <div class="flex items-center space-x-3 min-w-0">
                            <div class="w-9 h-9 rounded-xl bg-[#ffcc00] text-slate-950 border border-[#e6b800]/40 flex items-center justify-center font-bold text-xs shrink-0 shadow-2xs">
                                {{ strtoupper(substr($asdos->nama_lengkap ?? 'A', 0, 1)) }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 truncate">{{ $asdos->nama_lengkap ?? '-' }}</p>
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500 mt-0.5">
                                    <span class="font-mono text-slate-600">
                                        <i class="fa-solid fa-id-card text-[10px] text-slate-400 mr-1"></i>NPM: {{ $asdos->username ?? '-' }}
                                    </span>
                                    <span class="text-slate-300">&bull;</span>
                                    <span class="text-amber-800 font-medium">
                                        <i class="fa-solid fa-graduation-cap text-[10px] text-amber-600 mr-1"></i>Prodi: {{ $asdos->prodi ?? 'S1 Sistem Informasi' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                            Aktif
                        </span>
                    </div>
                @empty
                    <div class="p-4 text-center text-xs text-slate-500 rounded-xl bg-slate-50 border border-dashed border-slate-200">
                        <i class="fa-solid fa-user-xmark text-slate-400 text-base mb-1 block"></i>
                        Belum ada asisten dosen yang terdaftar di kelas ini.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- 2. Bobot Penilaian Praktikum -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex flex-col justify-between">
        <div>
            <div class="flex items-center justify-between mb-3 pb-2 border-b border-slate-100">
                <div class="flex items-center space-x-2">
                    <div class="w-7 h-7 rounded-lg bg-[#ffcc00]/20 text-slate-900 flex items-center justify-center text-xs border border-[#ffcc00]/30">
                        <i class="fa-solid fa-sliders"></i>
                    </div>
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide">Bobot Penilaian Praktikum</h3>
                </div>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#ffcc00]/25 text-slate-950 border border-[#ffcc00]/40">
                    Total: 100%
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 text-xs font-medium">
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 flex flex-col justify-between">
                    <span class="text-[11px] text-slate-500 font-semibold">Absensi</span>
                    <span class="text-base font-bold text-slate-900 mt-1">{{ $bobot->persentase_absensi }}%</span>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 flex flex-col justify-between">
                    <span class="text-[11px] text-slate-500 font-semibold">Tugas</span>
                    <span class="text-base font-bold text-slate-900 mt-1">{{ $bobot->persentase_tugas }}%</span>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 flex flex-col justify-between">
                    <span class="text-[11px] text-slate-500 font-semibold">Quiz</span>
                    <span class="text-base font-bold text-slate-900 mt-1">{{ $bobot->persentase_quiz }}%</span>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 flex flex-col justify-between">
                    <span class="text-[11px] text-slate-500 font-semibold">UTS</span>
                    <span class="text-base font-bold text-slate-900 mt-1">{{ $bobot->persentase_uts }}%</span>
                </div>
                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200/70 flex flex-col justify-between">
                    <span class="text-[11px] text-slate-500 font-semibold">UAS</span>
                    <span class="text-base font-bold text-slate-900 mt-1">{{ $bobot->persentase_uas }}%</span>
                </div>
                <div class="p-2.5 rounded-xl bg-emerald-50 border border-emerald-200/70 flex flex-col justify-between">
                    <span class="text-[11px] text-emerald-700 font-semibold">Status Bobot</span>
                    <span class="text-base font-bold text-emerald-800 mt-1 flex items-center space-x-1">
                        <i class="fa-solid fa-circle-check text-xs"></i>
                        <span>100% Pas</span>
                    </span>
                </div>
            </div>
        </div>

        <p class="text-[11px] text-slate-400 mt-3 pt-2 border-t border-slate-100 flex items-center space-x-1.5">
            <i class="fa-solid fa-circle-info text-[10px] text-amber-600"></i>
            <span>Konfigurasi bobot komponen penilaian praktikum dikelola bersama asisten dosen.</span>
        </p>
    </div>
</div>

<!-- Section: Metrik Kinerja Koreksi Asisten Dosen -->
<div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs mb-6">
    <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
        <div class="flex items-center space-x-2">
            <i class="fa-solid fa-chart-pie text-amber-600"></i>
            <h2 class="text-sm font-bold text-slate-900">Kinerja Koreksi & Tugas Asisten Dosen</h2>
        </div>
        <span class="text-xs font-semibold text-slate-600">
            Penyelesaian Koreksi: <strong>{{ $kinerjaAsdos['persentase_selesai'] }}%</strong>
        </span>
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
            <p class="text-xs text-slate-500">Tugas Terbit</p>
            <p class="text-lg font-bold text-slate-900 mt-0.5">{{ $kinerjaAsdos['total_tugas'] }}</p>
        </div>
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
            <p class="text-xs text-slate-500">Total Terkumpul</p>
            <p class="text-lg font-bold text-slate-900 mt-0.5">{{ $kinerjaAsdos['total_dikumpulkan'] }}</p>
        </div>
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
            <p class="text-xs text-slate-500">Sudah Dikoreksi</p>
            <p class="text-lg font-bold text-emerald-600 mt-0.5">{{ $kinerjaAsdos['total_dinilai'] }}</p>
        </div>
        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
            <p class="text-xs text-slate-500">Menunggu Koreksi</p>
            <p class="text-lg font-bold {{ $kinerjaAsdos['total_belum_dinilai'] > 0 ? 'text-amber-700' : 'text-slate-900' }} mt-0.5">
                {{ $kinerjaAsdos['total_belum_dinilai'] }}
            </p>
        </div>
    </div>
</div>

<!-- Section: Catatan Supervisi Dosen -->
<div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs mb-6">
    <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
        <div class="flex items-center space-x-2">
            <i class="fa-solid fa-list-check text-amber-600"></i>
            <h2 class="text-sm font-bold text-slate-900">Catatan Supervisi untuk Asisten Dosen</h2>
        </div>
        <button onclick="openModal('modalSupervisi')" class="text-xs font-bold text-amber-800 hover:text-amber-950">
            + Tambah Catatan
        </button>
    </div>

    @if ($supervisiList->isEmpty())
        <p class="text-xs text-slate-500 py-3 text-center">Belum ada catatan supervisi yang dikirimkan ke asisten dosen.</p>
    @else
        <div class="space-y-3">
            @foreach ($supervisiList as $sup)
                <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50">
                    <div class="flex items-start justify-between gap-3 mb-1.5">
                        <h3 class="text-sm font-bold text-slate-900">{{ $sup->judul }}</h3>
                        <div class="flex items-center space-x-2 shrink-0">
                            @if ($sup->status === 'selesai')
                                <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">Selesai</span>
                            @elseif ($sup->status === 'dibaca')
                                <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-[#ffcc00]/25 text-amber-950 border border-[#ffcc00]/40">Dibaca</span>
                            @else
                                <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-amber-50 text-amber-700 border border-amber-200">Terkirim</span>
                            @endif

                            <form action="{{ route('dosen.supervisi.delete', [$sup->id_supervisi, $matkul->id_matkul]) }}" method="POST" onsubmit="return confirm('Hapus catatan supervisi ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-slate-400 hover:text-rose-600 p-1" title="Hapus">
                                    <i class="fa-regular fa-trash-can text-xs"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                    <p class="text-xs text-slate-700 whitespace-pre-line">{{ $sup->catatan }}</p>

                    @if ($sup->tanggapan_asdos)
                        <div class="mt-3 p-3 rounded-lg bg-white border border-slate-200 text-xs text-slate-600">
                            <span class="font-bold text-slate-800 block mb-0.5">Tanggapan Asdos:</span>
                            <p class="whitespace-pre-line">{{ $sup->tanggapan_asdos }}</p>
                        </div>
                    @endif

                    <span class="text-[10px] text-slate-400 block mt-2">{{ $sup->created_at->format('d M Y, H:i') }}</span>
                </div>
            @endforeach
        </div>
    @endif
</div>

<!-- Section: Rekapitulasi Nilai Praktikan (Tabel Bersih) -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs mb-6 overflow-hidden">
    <div class="p-5 border-b border-slate-100 flex items-center justify-between">
        <div>
            <h2 class="text-base font-bold text-slate-900">Rekapitulasi Nilai Seluruh Praktikan</h2>
            <p class="text-xs text-slate-500 mt-0.5">Daftar akumulasi nilai akhir dari 5 komponen yang diinput oleh asisten dosen.</p>
        </div>
        <span class="text-xs font-semibold text-slate-600 bg-slate-100 px-2.5 py-1 rounded-lg">
            {{ $rekapNilai->count() }} Mahasiswa
        </span>
    </div>

    @if ($rekapNilai->isEmpty())
        <p class="text-xs text-slate-500 py-10 text-center">Belum ada praktikan yang bergabung di kelas ini.</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead class="bg-slate-50 text-slate-600 font-bold border-b border-slate-200">
                    <tr>
                        <th class="py-3 px-4">No</th>
                        <th class="py-3 px-4">NPM</th>
                        <th class="py-3 px-4">Nama Lengkap</th>
                        <th class="py-3 px-3 text-center">Absensi</th>
                        <th class="py-3 px-3 text-center">Tugas</th>
                        <th class="py-3 px-3 text-center">Quiz</th>
                        <th class="py-3 px-3 text-center">UTS</th>
                        <th class="py-3 px-3 text-center">UAS</th>
                        <th class="py-3 px-4 text-center">Nilai Akhir</th>
                        <th class="py-3 px-3 text-center">Mutu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($rekapNilai as $idx => $mhs)
                        <tr class="hover:bg-slate-50 transition">
                            <td class="py-3 px-4 text-slate-400 font-mono">{{ $idx + 1 }}</td>
                            <td class="py-3 px-4 font-mono font-semibold text-slate-800">{{ $mhs->npm }}</td>
                            <td class="py-3 px-4 font-semibold text-slate-900">{{ $mhs->nama_lengkap }}</td>
                            <td class="py-3 px-3 text-center text-slate-600">{{ number_format($mhs->nilai_absensi, 1) }}</td>
                            <td class="py-3 px-3 text-center text-slate-600">{{ number_format($mhs->nilai_tugas, 1) }}</td>
                            <td class="py-3 px-3 text-center text-slate-600">{{ number_format($mhs->nilai_quiz, 1) }}</td>
                            <td class="py-3 px-3 text-center text-slate-600">{{ number_format($mhs->nilai_uts, 1) }}</td>
                            <td class="py-3 px-3 text-center text-slate-600">{{ number_format($mhs->nilai_uas, 1) }}</td>
                            <td class="py-3 px-4 text-center font-bold text-slate-900">
                                {{ $mhs->nilai_akhir_total !== null ? number_format($mhs->nilai_akhir_total, 2) : '-' }}
                            </td>
                            <td class="py-3 px-3 text-center">
                                @if ($mhs->huruf_matkul)
                                    @php
                                        $badgeColor = match(substr($mhs->huruf_matkul, 0, 1)) {
                                            'A' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'B' => 'bg-[#ffcc00]/20 text-amber-950 border-[#ffcc00]/50',
                                            'C' => 'bg-amber-50 text-amber-800 border-amber-200',
                                            default => 'bg-rose-50 text-rose-700 border-rose-200',
                                        };
                                    @endphp
                                    <span class="px-2 py-0.5 rounded text-[11px] font-bold border {{ $badgeColor }}">
                                        {{ $mhs->huruf_matkul }} ({{ number_format($mhs->bobot_matkul, 1) }})
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<!-- Modal: Beri Catatan Supervisi -->
<div id="modalSupervisi" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
            <h3 class="text-base font-bold text-slate-900">Kirim Catatan Supervisi</h3>
            <button onclick="closeModal('modalSupervisi')" class="text-slate-400 hover:text-slate-600 p-1">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <form action="{{ route('dosen.supervisi.add') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" name="id_matkul" value="{{ $matkul->id_matkul }}">

            <div>
                <label for="judul" class="block text-xs font-semibold text-slate-700 mb-1">Judul / Pokok Bimbingan</label>
                <input type="text" id="judul" name="judul" required placeholder="Contoh: Percepatan koreksi modul pertemuan 2" 
                       class="w-full px-3.5 py-2 text-sm bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-[#ffcc00] focus:border-[#ffcc00] focus:outline-none">
            </div>

            <div>
                <label for="catatan" class="block text-xs font-semibold text-slate-700 mb-1">Instruksi & Catatan Detail</label>
                <textarea id="catatan" name="catatan" rows="4" required placeholder="Tuliskan arahan supervisi untuk asisten dosen..." 
                          class="w-full px-3.5 py-2 text-sm bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-[#ffcc00] focus:border-[#ffcc00] focus:outline-none"></textarea>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end space-x-2">
                <button type="button" onclick="closeModal('modalSupervisi')" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#ffcc00] hover:bg-[#e6b800] text-slate-950 rounded-xl shadow-xs transition border border-[#e6b800]/40">
                    Kirim Supervisi
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
