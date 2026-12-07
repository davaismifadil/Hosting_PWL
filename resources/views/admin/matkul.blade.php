@extends('layouts.app', ['title' => 'Monitoring Mata Kuliah - SISPRAK'])

@section('content')
<!-- Header -->
<div class="mb-6 flex flex-col md:flex-row md:items-end justify-between gap-4">
    <div>
        <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-[#ffcc00]/20 border border-[#ffcc00]/40 text-slate-900 text-xs font-bold mb-2">
            <span class="w-2 h-2 rounded-full bg-[#ffcc00]"></span>
            <span>Monitoring Kelas Dosen</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Daftar Mata Kuliah Praktikum</h1>
        <p class="text-sm text-slate-500 mt-1">Kelas aktif selama <strong>7 bulan</strong> sejak dibuat. Kelas yang melebihi 7 bulan otomatis nonaktif dan tidak dapat diakses.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.dashboard') }}" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-white hover:bg-[#ffcc00]/20 text-slate-800 border border-slate-300 transition">
            Dosen &amp; Asprak ({{ $totalUserDikelola }})
        </a>
        <a href="{{ route('admin.matkul') }}" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-900 text-[#ffcc00] border border-slate-900 transition flex items-center space-x-1.5">
            <span>Monitoring Mata Kuliah ({{ $totalMatkul }})</span>
            @if ($matkulNonaktif > 0)
                <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-rose-500 text-white">{{ $matkulNonaktif }} nonaktif</span>
            @endif
        </a>
    </div>
</div>

<!-- Ringkasan Mata Kuliah -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <p class="text-xs font-semibold text-slate-500">Total Mata Kuliah</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ $totalMatkul }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-emerald-200 p-5 shadow-xs">
        <p class="text-xs font-semibold text-emerald-700">Kelas Aktif (&le; 7 Bulan)</p>
        <p class="text-3xl font-extrabold text-emerald-700 mt-1">{{ $matkulAktif }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-rose-200 p-5 shadow-xs">
        <p class="text-xs font-semibold text-rose-700">Kelas Nonaktif (&gt; 7 Bulan)</p>
        <p class="text-3xl font-extrabold text-rose-700 mt-1">{{ $matkulNonaktif }}</p>
    </div>
</div>

<!-- Pencarian dan Filter Mata Kuliah -->
<form method="GET" action="{{ route('admin.matkul') }}" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs mb-6 grid grid-cols-1 md:grid-cols-5 gap-3">
    <input type="text" name="q_matkul" value="{{ request('q_matkul') }}" placeholder="Cari kode kelas, nama mata kuliah, atau nama dosen..."
           class="md:col-span-2 px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-xl text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#ffcc00] focus:border-[#ffcc00]">

    <select name="status_matkul" class="md:col-span-2 px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#ffcc00] focus:border-[#ffcc00]">
        <option value="">Semua Status Kelas</option>
        <option value="aktif" @selected(request('status_matkul') === 'aktif')>Aktif (&le; 7 Bulan)</option>
        <option value="nonaktif" @selected(request('status_matkul') === 'nonaktif')>Nonaktif (&gt; 7 Bulan)</option>
    </select>

    <div class="flex items-center space-x-2">
        <button type="submit" class="flex-1 px-4 py-2.5 bg-[#ffcc00] hover:bg-[#e6b800] text-slate-950 rounded-xl text-sm font-bold shadow-xs transition border border-[#e6b800]/50">
            Filter
        </button>
        <a href="{{ route('admin.matkul') }}" class="px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-sm font-semibold border border-slate-300 transition">
            Reset
        </a>
    </div>
</form>

<!-- Tabel Daftar Mata Kuliah -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-600 uppercase tracking-wide">
                <tr>
                    <th class="px-4 py-3">ID DB</th>
                    <th class="px-4 py-3">Mata Kuliah</th>
                    <th class="px-4 py-3">Dosen Pengampu</th>
                    <th class="px-4 py-3">Peserta &amp; Asprak</th>
                    <th class="px-4 py-3">Masa Aktif (7 Bulan)</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($matkuls as $mk)
                    @php $mkExpired = $mk->isKadaluarsa(); @endphp
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-4 py-3 font-mono text-xs text-slate-500">#{{ $mk->id_matkul }}</td>
                        <td class="px-4 py-3">
                            <div class="flex items-center space-x-2 mb-0.5">
                                <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-[#ffcc00]/20 text-slate-900 border border-[#ffcc00]/40">
                                    {{ $mk->kode_matkul }}
                                </span>
                                <span class="text-[11px] text-slate-500">{{ $mk->sks }} SKS</span>
                            </div>
                            <p class="font-semibold text-slate-900">{{ $mk->nama_matkul }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-xs font-semibold text-slate-800">{{ $mk->dosen->nama_lengkap ?? '-' }}</p>
                            <p class="text-[10px] font-mono text-slate-400">{{ $mk->dosen->username ?? '-' }}</p>
                        </td>
                        <td class="px-4 py-3 text-xs text-slate-600">
                            <span class="block"><strong class="text-slate-900">{{ $mk->total_praktikan }}</strong> Mahasiswa</span>
                            <span class="block text-[11px] text-slate-500"><strong class="text-slate-800">{{ $mk->total_asdos }}</strong> Asprak</span>
                        </td>
                        <td class="px-4 py-3 text-xs">
                            <p class="text-slate-700">Dibuat: <span class="font-mono">{{ $mk->created_at ? $mk->created_at->format('d M Y') : '-' }}</span></p>
                            <p class="{{ $mkExpired ? 'text-rose-700 font-semibold' : 'text-emerald-700 font-medium' }} mt-0.5">
                                Batas: <span class="font-mono">{{ $mk->getExpiresAt()->format('d M Y') }}</span>
                            </p>
                        </td>
                        <td class="px-4 py-3">
                            @if ($mkExpired)
                                <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-800 border border-rose-200">
                                    <i class="fa-solid fa-clock text-[9px]"></i><span>Nonaktif (&gt; 7 Bulan)</span>
                                </span>
                            @else
                                <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    <i class="fa-solid fa-circle-check text-[9px]"></i><span>Aktif</span>
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            <form action="{{ route('admin.matkul.delete', $mk->id_matkul) }}" method="POST" class="inline"
                                  onsubmit="return confirm('Hapus kelas {{ addslashes($mk->nama_matkul) }} ({{ addslashes($mk->kode_matkul) }}) beserta seluruh materi, tugas, dan nilainya?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition">
                                    Hapus Kelas
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-slate-500">Tidak ada mata kuliah yang cocok dengan filter.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    {{ $matkuls->links() }}
</div>
@endsection
