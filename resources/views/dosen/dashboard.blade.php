@extends('layouts.app', ['title' => 'Dashboard Dosen - SISPRAK'])

@section('content')
@php
    $totalMatkul = $matkulList->count();
    $matkulAktifCount = $matkulList->filter(fn ($m) => $m->isAktif())->count();
    $matkulNonaktifCount = $totalMatkul - $matkulAktifCount;
    $totalMhs = $matkulList->sum('total_praktikan');
    $totalAsdos = $matkulList->sum('total_asdos');
    $totalPending = $pendingAsprakRequests->count();
@endphp

<!-- Header Dashboard -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6">
    <div>
        <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-[#ffcc00]/20 border border-[#ffcc00]/40 text-slate-900 text-xs font-bold mb-2">
            <span class="w-2 h-2 rounded-full bg-[#ffcc00]"></span>
            <span>Dashboard Dosen Pengampu</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Selamat Datang, {{ $user->nama_lengkap }}</h1>
        <p class="text-sm text-slate-500 mt-1">Kelola mata kuliah praktikum, monitoring penilaian asisten, dan supervisi aktivitas akademik.</p>
    </div>
    <div class="shrink-0 flex items-center space-x-3">
        <button onclick="openModal('modalCreateMatkul')" 
                class="px-4 py-2.5 bg-[#ffcc00] hover:bg-[#e6b800] text-slate-950 rounded-xl text-sm font-bold shadow-xs hover:shadow transition flex items-center space-x-2 border border-[#e6b800]/50">
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Buat Mata Kuliah Baru</span>
        </button>
    </div>
</div>

<!-- Banner Aktivitas & Identitas Aksen Kuning -->
<div class="mb-6 rounded-2xl bg-gradient-to-r from-amber-50/80 via-white to-white border border-[#ffcc00]/40 p-5 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div class="flex items-start sm:items-center space-x-3.5">
        <div class="w-11 h-11 rounded-xl bg-[#ffcc00] text-slate-950 flex items-center justify-center text-lg font-bold shadow-xs shrink-0 border border-[#e6b800]/60">
            <i class="fa-solid fa-clipboard-check"></i>
        </div>
        <div>
            <div class="flex items-center space-x-2">
                <h3 class="text-sm font-extrabold text-slate-900">Aktivitas Perkuliahan & Supervisi</h3>
                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#ffcc00]/25 text-slate-900 border border-[#ffcc00]/40">Semester Berjalan</span>
            </div>
            <p class="text-xs text-slate-600 mt-0.5 leading-relaxed">Awasi jalannya praktikum mandiri, pantau input nilai dari asisten dosen, dan berikan catatan supervisi per materi/tugas.</p>
        </div>
    </div>
    <div class="flex items-center space-x-3 shrink-0 pt-2 md:pt-0 border-t md:border-t-0 border-slate-100 text-xs">
        <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 font-semibold text-slate-700 flex items-center space-x-1.5 shadow-2xs">
            <i class="fa-solid fa-book-open text-amber-600"></i>
            <span>{{ $totalMatkul }} Mata Kuliah</span>
        </span>
        <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 font-semibold text-slate-700 flex items-center space-x-1.5 shadow-2xs">
            <i class="fa-solid fa-users text-amber-600"></i>
            <span>{{ $totalMhs }} Mahasiswa</span>
        </span>
    </div>
</div>

<!-- Kartu Ringkasan Metrik (4 Kolom) -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center justify-between hover:border-[#ffcc00]/50 transition">
        <div>
            <p class="text-xs font-semibold text-slate-500">Mata Kuliah Praktikum</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalMatkul }}</p>
            <span class="text-[11px] text-slate-400">
                {{ $matkulAktifCount }} aktif{{ $matkulNonaktifCount > 0 ? ", {$matkulNonaktifCount} nonaktif" : '' }}
            </span>
        </div>
        <div class="w-11 h-11 rounded-xl bg-[#ffcc00]/20 text-slate-900 flex items-center justify-center text-lg border border-[#ffcc00]/40">
            <i class="fa-solid fa-book-open"></i>
        </div>
    </div>

    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center justify-between hover:border-[#ffcc00]/50 transition">
        <div>
            <p class="text-xs font-semibold text-slate-500">Total Praktikan</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalMhs }}</p>
            <span class="text-[11px] text-slate-400">Mahasiswa terdaftar</span>
        </div>
        <div class="w-11 h-11 rounded-xl bg-[#ffcc00]/15 text-slate-900 flex items-center justify-center text-lg border border-[#ffcc00]/30">
            <i class="fa-solid fa-users"></i>
        </div>
    </div>

    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center justify-between hover:border-emerald-300 transition">
        <div>
            <p class="text-xs font-semibold text-slate-500">Asisten Dosen Aktif</p>
            <p class="text-2xl font-extrabold text-slate-900 mt-1">{{ $totalAsdos }}</p>
            <span class="text-[11px] text-slate-400">Asdos bertugas</span>
        </div>
        <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center text-lg border border-emerald-200">
            <i class="fa-solid fa-user-gear"></i>
        </div>
    </div>

    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center justify-between hover:border-amber-300 transition">
        <div>
            <p class="text-xs font-semibold text-slate-500">Permintaan Pending</p>
            <p class="text-2xl font-extrabold {{ $totalPending > 0 ? 'text-amber-700' : 'text-slate-900' }} mt-1">
                {{ $totalPending }}
            </p>
            <span class="text-[11px] text-slate-400">Calon asisten baru</span>
        </div>
        <div class="w-11 h-11 rounded-xl {{ $totalPending > 0 ? 'bg-amber-100 text-amber-800 border border-amber-200' : 'bg-slate-50 text-slate-400 border border-slate-100' }} flex items-center justify-center text-lg">
            <i class="fa-solid fa-user-clock"></i>
        </div>
    </div>
</div>

<!-- Section: Pengajuan Asisten Dosen Menunggu Persetujuan -->
@if ($pendingAsprakRequests->isNotEmpty())
<div class="mb-6 bg-white border border-amber-200 rounded-2xl p-5 shadow-xs">
    <div class="flex items-center justify-between mb-4 pb-3 border-b border-amber-100">
        <div class="flex items-center space-x-2.5">
            <i class="fa-solid fa-bell text-amber-500"></i>
            <h2 class="text-sm font-bold text-slate-900">
                Pengajuan Asisten Dosen Menunggu Persetujuan ({{ $totalPending }})
            </h2>
        </div>
        <span class="text-xs font-bold text-amber-800 bg-[#ffcc00]/20 px-2.5 py-0.5 rounded-full border border-[#ffcc00]/50">
            Perlu Tindakan
        </span>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
        @foreach ($pendingAsprakRequests as $req)
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 flex flex-col justify-between">
                <div>
                    <span class="px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-[#ffcc00]/20 text-slate-900 border border-[#ffcc00]/40 uppercase">
                        {{ $req->mataKuliah->kode_matkul }}
                    </span>
                    <h3 class="text-sm font-bold text-slate-900 mt-2">{{ $req->asisten->nama_lengkap }}</h3>
                    <p class="text-xs text-slate-500 font-mono mt-0.5">NPM: {{ $req->asisten->username }}</p>
                    <p class="text-xs text-slate-600 mt-1.5">Kelas: {{ $req->mataKuliah->nama_matkul }}</p>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-200 flex items-center gap-2">
                    <form action="{{ route('dosen.asprak.acc', $req->id_asisten_matkul) }}" method="POST" class="flex-1">
                        @csrf
                        <button type="submit" class="w-full py-1.5 px-3 bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg text-xs font-semibold transition flex items-center justify-center space-x-1.5">
                            <i class="fa-solid fa-check text-[10px]"></i>
                            <span>Setujui (ACC)</span>
                        </button>
                    </form>
                    <form action="{{ route('dosen.asprak.reject', $req->id_asisten_matkul) }}" method="POST" class="flex-1" onsubmit="return confirm('Tolak pengajuan asisten ini?');">
                        @csrf
                        <button type="submit" class="w-full py-1.5 px-3 bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 rounded-lg text-xs font-semibold transition flex items-center justify-center space-x-1.5">
                            <i class="fa-solid fa-xmark text-[10px]"></i>
                            <span>Tolak</span>
                        </button>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif

<!-- Section: Daftar Kelas Mata Kuliah -->
<div>
    <div class="flex items-center justify-between mb-4">
        <div>
            <h2 class="text-lg font-bold text-slate-900">Mata Kuliah Praktikum</h2>
            <p class="text-xs text-slate-500">Klik pada kotak kelas untuk langsung masuk ke forum materi dan diskusi.</p>
        </div>
        <span class="text-xs font-semibold text-slate-500 bg-slate-100 px-2.5 py-1 rounded-lg border border-slate-200">{{ $totalMatkul }} kelas terdaftar</span>
    </div>

    @if ($matkulList->isEmpty())
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center">
            <div class="w-12 h-12 rounded-xl bg-[#ffcc00]/20 text-slate-900 flex items-center justify-center mx-auto mb-3 border border-[#ffcc00]/40">
                <i class="fa-solid fa-book-open text-xl"></i>
            </div>
            <h3 class="text-sm font-semibold text-slate-800">Belum Ada Mata Kuliah</h3>
            <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">Anda belum membuat kelas praktikum. Klik tombol di bawah untuk membuat kelas pertama Anda.</p>
            <button onclick="openModal('modalCreateMatkul')" class="mt-4 px-4 py-2 bg-[#ffcc00] hover:bg-[#e6b800] text-slate-950 rounded-xl text-xs font-bold transition border border-[#e6b800]/40">
                + Buat Mata Kuliah Baru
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
                                {{ $isExpired ? 'Berakhir pada' : 'Aktif s/d' }} {{ $matkul->getExpiresAt()->format('d M Y') }} (batas 7 bulan)
                            </span>
                        </p>

                        <!-- Informasi Terstruktur: Dosen, Mahasiswa, & Asisten -->
                        <div class="mt-4 pt-3.5 border-t border-slate-100 space-y-2.5">
                            <!-- Info Dosen Pengampu -->
                            <div class="flex items-center space-x-2.5 text-xs">
                                <div class="w-6 h-6 rounded-lg bg-amber-50 border border-amber-200/80 text-amber-800 flex items-center justify-center shrink-0 text-[11px]">
                                    <i class="fa-solid fa-chalkboard-user"></i>
                                </div>
                                <div class="truncate">
                                    <span class="text-[10px] text-slate-400 block font-medium leading-none">Dosen Pengampu</span>
                                    <span class="font-semibold text-slate-800 leading-snug truncate">{{ $user->nama_lengkap }}</span>
                                </div>
                            </div>

                            <!-- Info Ringkas: Praktikan & Asisten -->
                            <div class="flex items-center justify-between text-xs text-slate-600 bg-slate-50 rounded-xl px-3 py-2 border border-slate-100">
                                <span class="flex items-center space-x-2">
                                    <i class="fa-solid fa-users text-amber-600 text-xs"></i>
                                    <span class="font-medium text-slate-700"><strong class="font-bold text-slate-900">{{ $matkul->total_praktikan }}</strong> Mahasiswa</span>
                                </span>
                                <span class="flex items-center space-x-1.5 text-slate-600">
                                    <i class="fa-solid fa-user-gear text-slate-400 text-xs"></i>
                                    <span><strong class="font-bold text-slate-900">{{ $matkul->total_asdos }}</strong> Asdos</span>
                                </span>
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

                    <!-- Tombol Kelola Penilaian & Monitoring -->
                    <div class="mt-4 pt-3.5 border-t border-slate-100" onclick="event.stopPropagation()">
                        @if ($isExpired)
                            <span class="w-full py-2.5 px-4 bg-slate-100 text-slate-400 rounded-xl text-xs font-bold text-center flex items-center justify-center space-x-2 border border-slate-200 cursor-not-allowed">
                                <i class="fa-solid fa-lock text-[12px]"></i>
                                <span>Kelas Nonaktif (&gt; 7 Bulan)</span>
                            </span>
                        @else
                            <a href="{{ route('dosen.monitoring', $matkul->id_matkul) }}" 
                               class="w-full py-2.5 px-4 bg-[#ffcc00] hover:bg-[#e6b800] text-slate-950 rounded-xl text-xs font-bold text-center transition flex items-center justify-center space-x-2 border border-[#e6b800]/50 shadow-2xs hover:shadow-xs">
                                <i class="fa-solid fa-chart-line text-[12px]"></i>
                                <span>Kelola & Monitoring Praktikum</span>
                            </a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<!-- Modal: Buat Mata Kuliah Baru -->
<div id="modalCreateMatkul" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4 hidden">
    <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-xl border border-slate-200">
        <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
            <h3 class="text-base font-bold text-slate-900">Buat Mata Kuliah Praktikum</h3>
            <button onclick="closeModal('modalCreateMatkul')" class="text-slate-400 hover:text-slate-600 p-1">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <form action="{{ route('dosen.matkul.create') }}" method="POST" class="space-y-4">
            @csrf

            <div>
                <label for="kode_matkul" class="block text-xs font-semibold text-slate-700 mb-1">Kode Mata Kuliah</label>
                <input type="text" id="kode_matkul" name="kode_matkul" required placeholder="Contoh: PRAK-PBO-01" 
                       class="w-full px-3.5 py-2 text-sm bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-[#ffcc00] focus:border-[#ffcc00] focus:outline-none uppercase font-mono">
                <p class="text-[11px] text-slate-500 mt-1">Kode ini akan digunakan praktikan & asdos untuk bergabung.</p>
            </div>

            <div>
                <label for="nama_matkul" class="block text-xs font-semibold text-slate-700 mb-1">Nama Mata Kuliah</label>
                <input type="text" id="nama_matkul" name="nama_matkul" required placeholder="Contoh: Pemrograman Berorientasi Objek" 
                       class="w-full px-3.5 py-2 text-sm bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-[#ffcc00] focus:border-[#ffcc00] focus:outline-none">
            </div>

            <div>
                <label for="sks" class="block text-xs font-semibold text-slate-700 mb-1">Bobot SKS</label>
                <input type="number" id="sks" name="sks" required min="1" max="6" value="3" 
                       class="w-full px-3.5 py-2 text-sm bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-[#ffcc00] focus:border-[#ffcc00] focus:outline-none">
            </div>

            <div>
                <label for="deskripsi" class="block text-xs font-semibold text-slate-700 mb-1">Deskripsi Praktikum (Opsional)</label>
                <textarea id="deskripsi" name="deskripsi" rows="3" placeholder="Informasi singkat silabus praktikum..." 
                          class="w-full px-3.5 py-2 text-sm bg-white border border-slate-300 rounded-xl focus:ring-2 focus:ring-[#ffcc00] focus:border-[#ffcc00] focus:outline-none"></textarea>
                <p class="text-[11px] text-amber-800 bg-[#ffcc00]/15 border border-[#ffcc00]/30 rounded-lg px-2.5 py-1.5 mt-2">
                    <i class="fa-solid fa-clock mr-1"></i> Setiap mata kuliah aktif selama <strong>7 bulan</strong> sejak dibuat dan akan nonaktif otomatis setelah melewati batas waktu tersebut.
                </p>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end space-x-2">
                <button type="button" onclick="closeModal('modalCreateMatkul')" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 text-xs font-bold bg-[#ffcc00] hover:bg-[#e6b800] text-slate-950 rounded-xl shadow-xs transition border border-[#e6b800]/40">
                    Simpan & Buat Kelas
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
