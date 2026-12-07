@extends('layouts.app', ['title' => 'Dashboard Asisten Dosen - SISPRAK'])

@section('content')
@php
    $totalMatkul = $matkulList->count();
    $totalMhs = $matkulList->sum('total_praktikan');
    $totalPending = $pendingRequests->count();
@endphp

<!-- Header Dashboard -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
    <div>
        <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-[#ffcc00]/20 border border-[#ffcc00]/40 text-slate-900 text-xs font-bold mb-2">
            <span class="w-2 h-2 rounded-full bg-[#ffcc00]"></span>
            <span>Dashboard Asisten Praktikum</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Selamat Datang, {{ $user->nama_lengkap }}</h1>
        <p class="text-sm text-slate-500 mt-1">Kelola kelas praktikum binaan, input penilaian mahasiswa, dan koordinasi modul dengan dosen pengampu.</p>
    </div>
    <div class="shrink-0">
        <button onclick="openModal('modalGabungPraktikumAsdos')" 
                class="px-4 py-2.5 bg-[#ffcc00] hover:bg-[#e6b800] text-slate-950 rounded-xl text-sm font-bold shadow-xs hover:shadow transition flex items-center space-x-2 border border-[#e6b800]/50">
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Gabung Praktikum</span>
        </button>
    </div>
</div>

<!-- Banner Aktivitas & Identitas Aksen Kuning -->
<div class="mb-6 rounded-2xl bg-gradient-to-r from-amber-50/80 via-white to-white border border-[#ffcc00]/40 p-5 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div class="flex items-start sm:items-center space-x-3.5">
        <div class="w-11 h-11 rounded-xl bg-[#ffcc00] text-slate-950 flex items-center justify-center text-lg font-bold shadow-xs shrink-0 border border-[#e6b800]/60">
            <i class="fa-solid fa-bolt"></i>
        </div>
        <div>
            <div class="flex items-center space-x-2">
                <h3 class="text-sm font-extrabold text-slate-900">Aktivitas Praktikum & Penilaian</h3>
                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#ffcc00]/25 text-slate-900 border border-[#ffcc00]/40">Aktif Semester Ini</span>
            </div>
            <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">Pantau forum diskusi modul, tanggapi tugas praktikan, dan lakukan penilaian berkala secara terstruktur dan transparan.</p>
        </div>
    </div>
    <div class="flex items-center space-x-3 shrink-0 pt-2 md:pt-0 border-t md:border-t-0 border-slate-100 text-xs">
        <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 font-semibold text-slate-700 flex items-center space-x-1.5 shadow-2xs">
            <i class="fa-solid fa-chalkboard-user text-amber-600"></i>
            <span>{{ $totalMatkul }} Kelas Binaan</span>
        </span>
        <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 font-semibold text-slate-700 flex items-center space-x-1.5 shadow-2xs">
            <i class="fa-solid fa-users text-amber-600"></i>
            <span>{{ $totalMhs }} Praktikan</span>
        </span>
    </div>
</div>

<!-- Kartu Ringkasan Metrik (3 Kolom) -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center justify-between hover:border-[#ffcc00]/50 transition">
        <div>
            <p class="text-xs font-semibold text-slate-500">Kelas Praktikum Binaan</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalMatkul }}</p>
            <span class="text-[11px] text-slate-400">Terdaftar sebagai asisten</span>
        </div>
        <div class="w-11 h-11 rounded-xl bg-[#ffcc00]/20 text-slate-900 flex items-center justify-center text-lg border border-[#ffcc00]/40">
            <i class="fa-solid fa-chalkboard-user"></i>
        </div>
    </div>

    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center justify-between hover:border-[#ffcc00]/50 transition">
        <div>
            <p class="text-xs font-semibold text-slate-500">Total Praktikan Binaan</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalMhs }}</p>
            <span class="text-[11px] text-slate-400">Mahasiswa terdaftar</span>
        </div>
        <div class="w-11 h-11 rounded-xl bg-[#ffcc00]/15 text-slate-900 flex items-center justify-center text-lg border border-[#ffcc00]/30">
            <i class="fa-solid fa-users"></i>
        </div>
    </div>

    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center justify-between hover:border-amber-300 transition">
        <div>
            <p class="text-xs font-semibold text-slate-500">Permintaan Menunggu ACC</p>
            <p class="text-2xl font-extrabold {{ $totalPending > 0 ? 'text-amber-700' : 'text-slate-900' }} mt-1">{{ $totalPending }}</p>
            <span class="text-[11px] text-slate-400">Menunggu verifikasi dosen</span>
        </div>
        <div class="w-11 h-11 rounded-xl {{ $totalPending > 0 ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-slate-50 text-slate-400 border border-slate-100' }} flex items-center justify-center text-lg">
            <i class="fa-solid fa-clock-rotate-left"></i>
        </div>
    </div>
</div>

<!-- Status Pengajuan Menunggu ACC Dosen -->
@if ($pendingRequests->isNotEmpty())
<div class="mb-6 bg-white border border-amber-200 rounded-2xl p-5 shadow-xs">
    <div class="flex items-center space-x-2.5 mb-3 pb-2 border-b border-amber-100">
        <i class="fa-solid fa-clock text-amber-500"></i>
        <h2 class="text-sm font-bold text-slate-900">Pengajuan Menunggu Persetujuan Dosen ({{ $totalPending }})</h2>
    </div>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
        @foreach ($pendingRequests as $p)
            <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50 flex items-center justify-between">
                <div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-[#ffcc00]/25 text-slate-900 border border-[#ffcc00]/40 uppercase">
                        {{ $p->mataKuliah->kode_matkul }}
                    </span>
                    <h3 class="text-xs font-bold text-slate-900 mt-1">{{ $p->mataKuliah->nama_matkul }}</h3>
                    <p class="text-[11px] text-slate-500">Dosen: {{ $p->mataKuliah->dosen->nama_lengkap ?? 'Dosen' }}</p>
                </div>
                <span class="text-[10px] font-semibold text-amber-800 bg-amber-50 px-2 py-1 rounded border border-amber-200 shrink-0">
                    Menunggu ACC
                </span>
            </div>
        @endforeach
    </div>
</div>
@endif

<!-- Daftar Kelas Praktikum Binaan -->
<div>
    <div class="flex items-center justify-between mb-4">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Kelas Praktikum Binaan</h2>
            <p class="text-xs text-slate-500">Klik pada kotak kelas untuk langsung masuk ke forum materi dan diskusi.</p>
        </div>
        <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200">{{ $totalMatkul }} kelas aktif</span>
    </div>

    @if ($matkulList->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center">
            <div class="w-12 h-12 rounded-xl bg-[#ffcc00]/20 text-slate-900 flex items-center justify-center mx-auto mb-3 border border-[#ffcc00]/40">
                <i class="fa-solid fa-chalkboard text-xl"></i>
            </div>
            <h3 class="text-sm font-semibold text-slate-800">Belum Bergabung ke Praktikum</h3>
            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Minta Kode Gabung ke Dosen Pengampu lalu klik tombol di bawah untuk mengajukan diri sebagai asisten.</p>
            <button onclick="openModal('modalGabungPraktikumAsdos')" class="mt-4 px-4 py-2 bg-[#ffcc00] hover:bg-[#e6b800] text-slate-950 rounded-xl text-xs font-bold transition border border-[#e6b800]/40">
                + Gabung Praktikum
            </button>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @foreach ($matkulList as $matkul)
                @php $isExpired = $matkul->isKadaluarsa(); @endphp
                <div @if (! $isExpired) onclick="window.location='{{ route('forum.index', $matkul->id_matkul) }}'" @endif
                     class="bg-white rounded-2xl border {{ $isExpired ? 'border-rose-200 bg-slate-50/70 opacity-85' : 'border-slate-200 hover:border-[#ffcc00] hover:shadow-lg hover:shadow-amber-500/10 cursor-pointer' }} transition-all duration-200 p-5 flex flex-col justify-between group relative overflow-hidden">
                    
                    <!-- Aksen Garis Atas Card -->
                    <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r {{ $isExpired ? 'from-rose-500 via-rose-400 to-transparent' : 'from-[#ffcc00] via-[#e6b800] to-transparent opacity-80 group-hover:opacity-100' }} transition-opacity"></div>

                    <div>
                        <!-- Header Card: Kode Praktikum sebagai Badge & SKS -->
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <div class="flex items-center space-x-2">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-mono font-bold {{ $isExpired ? 'bg-slate-200 text-slate-600 border border-slate-300' : 'bg-[#ffcc00]/25 text-slate-950 border border-[#ffcc00]/60 shadow-2xs' }} tracking-wider">
                                    {{ $matkul->kode_matkul }}
                                </span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-lg text-xs font-semibold text-slate-600 bg-slate-100 border border-slate-200/80">
                                    {{ $matkul->sks }} SKS
                                </span>
                            </div>
                            @if ($isExpired)
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200 shrink-0">
                                    Nonaktif (&gt; 7 Bulan)
                                </span>
                            @else
                                <span class="text-[11px] font-semibold text-slate-400 group-hover:text-amber-800 flex items-center space-x-1 transition">
                                    <span>Forum</span>
                                    <i class="fa-solid fa-arrow-right text-[10px] group-hover:translate-x-0.5 transition-transform"></i>
                                </span>
                            @endif
                        </div>

                        <!-- Nama Mata Praktikum Lebih Dominan -->
                        <h3 class="text-lg font-extrabold {{ $isExpired ? 'text-slate-600' : 'text-slate-900 group-hover:text-amber-800' }} leading-snug transition tracking-tight">
                            {{ $matkul->nama_matkul }}
                        </h3>

                        @if (!empty($matkul->deskripsi))
                            <p class="text-xs text-slate-500 mt-1 line-clamp-2 leading-relaxed">{{ $matkul->deskripsi }}</p>
                        @endif

                        <!-- Info Masa Aktif 7 Bulan -->
                        <p class="text-[11px] mt-2 font-medium {{ $isExpired ? 'text-rose-600' : 'text-emerald-700' }} flex items-center space-x-1.5">
                            <i class="fa-regular {{ $isExpired ? 'fa-calendar-xmark' : 'fa-calendar-check' }}"></i>
                            <span>
                                {{ $isExpired ? 'Berakhir pada' : 'Aktif s/d' }} {{ $matkul->getExpiresAt()->format('d M Y') }}
                            </span>
                        </p>

                        <!-- Informasi Terstruktur: Dosen & Jumlah Mahasiswa -->
                        <div class="mt-4 pt-3.5 border-t border-slate-100 space-y-2.5">
                            <!-- Info Dosen Pengampu -->
                            <div class="flex items-center space-x-2.5 text-xs">
                                <div class="w-6 h-6 rounded-lg bg-amber-50 border border-amber-200/80 text-amber-800 flex items-center justify-center shrink-0 text-[11px]">
                                    <i class="fa-solid fa-chalkboard-user"></i>
                                </div>
                                <div class="truncate">
                                    <span class="text-[10px] text-slate-400 block font-medium leading-none">Dosen Pengampu</span>
                                    <span class="font-semibold text-slate-800 leading-snug truncate">{{ $matkul->dosen->nama_lengkap ?? 'Dosen Pengampu' }}</span>
                                </div>
                            </div>

                            <!-- Info Jumlah Mahasiswa Praktikan -->
                            <div class="flex items-center justify-between text-xs text-slate-600 bg-slate-50 rounded-xl px-3 py-2 border border-slate-100">
                                <span class="flex items-center space-x-2">
                                    <i class="fa-solid fa-users text-amber-600 text-xs"></i>
                                    <span class="font-medium text-slate-700"><strong class="font-bold text-slate-900">{{ $matkul->total_praktikan }}</strong> Mahasiswa Praktikan</span>
                                </span>
                                @if ($isExpired)
                                    <span class="text-[10px] font-semibold text-rose-700 bg-rose-50 px-2 py-0.5 rounded border border-rose-200">
                                        Nonaktif
                                    </span>
                                @else
                                    <span class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                                        Aktif
                                    </span>
                                @endif
                            </div>

                            <!-- Kode Gabung Box -->
                            <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between text-xs" onclick="event.stopPropagation()">
                                <div>
                                    <span class="text-[10px] font-semibold text-slate-400 block">Kode Gabung Praktikan:</span>
                                    <span class="font-mono text-xs font-bold {{ $isExpired ? 'text-slate-400 line-through' : 'text-slate-900' }} tracking-wider">{{ $matkul->kode_gabung }}</span>
                                </div>
                                @if (! $isExpired)
                                    <button type="button" onclick="event.stopPropagation(); copyCode('{{ $matkul->kode_gabung }}', this)" 
                                            class="p-1.5 text-slate-500 hover:text-amber-800 hover:bg-white rounded-lg border border-transparent hover:border-slate-200 transition" 
                                            title="Salin Kode Gabung">
                                        <i class="fa-regular fa-copy text-xs"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Tombol Kelola Penilaian -->
                    <div class="mt-4 pt-3.5 border-t border-slate-100" onclick="event.stopPropagation()">
                        @if ($isExpired)
                            <span class="w-full py-2.5 px-4 bg-slate-100 text-slate-400 rounded-xl text-xs font-bold text-center flex items-center justify-center space-x-2 border border-slate-200 cursor-not-allowed">
                                <i class="fa-solid fa-lock text-[12px]"></i>
                                <span>Kelas Nonaktif (&gt; 7 Bulan)</span>
                            </span>
                        @else
                            <a href="{{ route('asprak.penilaian', $matkul->id_matkul) }}" 
                               class="w-full py-2.5 px-4 bg-[#ffcc00] hover:bg-[#e6b800] text-slate-950 rounded-xl text-xs font-bold text-center transition flex items-center justify-center space-x-2 border border-[#e6b800]/50 shadow-2xs hover:shadow-xs">
                                <i class="fa-solid fa-pen-to-square text-[12px]"></i>
                                <span>Kelola Penilaian</span>
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<!-- Modal: Gabung Praktikum Sebagai Asdos -->
<div id="modalGabungPraktikumAsdos" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4 hidden">
    <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-slate-200">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
            <h3 class="text-base font-bold text-slate-900">Gabung Praktikum (Asisten)</h3>
            <button onclick="closeModal('modalGabungPraktikumAsdos')" class="text-slate-400 hover:text-slate-600 p-1">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <form action="{{ route('asprak.gabung') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="kode_gabung" class="block text-xs font-semibold text-slate-700 mb-1">Kode Gabung Praktikum</label>
                <input type="text" id="kode_gabung" name="kode_gabung" required placeholder="Contoh: PRAK-PBO-01" 
                       class="w-full px-3.5 py-2 text-sm bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-[#ffcc00] focus:border-[#ffcc00] focus:outline-none uppercase font-mono">
                <p class="text-[11px] text-slate-500 mt-1">Masukkan kode kelas praktikum yang diberikan oleh Dosen Pengampu.</p>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end space-x-2">
                <button type="button" onclick="closeModal('modalGabungPraktikumAsdos')" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#ffcc00] hover:bg-[#e6b800] text-slate-950 rounded-xl shadow-xs transition border border-[#e6b800]/40">
                    Kirim Permohonan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
