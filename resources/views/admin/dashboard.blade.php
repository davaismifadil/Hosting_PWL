@extends('layouts.app', ['title' => 'Kelola Pengguna - SISPRAK'])

@section('content')
@php
    $labelPeran = [
        'super_admin' => 'Super Admin',
        'dosen' => 'Dosen',
        'mahasiswa' => 'Mahasiswa',
        'asisten_dosen' => 'Asprak',
    ];
@endphp

<!-- Header -->
<div class="mb-6 flex flex-col md:flex-row md:items-end justify-between gap-4">
    <div>
        <div class="inline-flex items-center space-x-2 px-3 py-1 rounded-full bg-[#ffcc00]/20 border border-[#ffcc00]/40 text-slate-900 text-xs font-bold mb-2">
            <span class="w-2 h-2 rounded-full bg-[#ffcc00]"></span>
            <span>Dashboard Super Admin</span>
        </div>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Kelola Dosen &amp; Asprak</h1>
        <p class="text-sm text-slate-500 mt-1">Data tersinkron langsung dengan tabel <code class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">users</code> dan <code class="font-mono text-xs bg-slate-100 px-1.5 py-0.5 rounded">mata_kuliah</code> di database.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.dashboard') }}" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-900 text-[#ffcc00] border border-slate-900 transition">
            Dosen &amp; Asprak ({{ $total }})
        </a>
        <a href="{{ route('admin.matkul') }}" class="px-3.5 py-2 rounded-xl text-xs font-bold bg-white hover:bg-[#ffcc00]/20 text-slate-800 border border-slate-300 transition flex items-center space-x-1.5">
            <span>Monitoring Mata Kuliah ({{ $totalMatkul }})</span>
            @if ($matkulNonaktif > 0)
                <span class="px-1.5 py-0.5 rounded-full text-[10px] bg-rose-100 text-rose-700">{{ $matkulNonaktif }} nonaktif</span>
            @endif
        </a>
    </div>
</div>

<!-- Ringkasan Akun -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <p class="text-xs font-semibold text-slate-500">Total Akun Dikelola</p>
        <p class="text-3xl font-extrabold text-slate-900 mt-1">{{ $total }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-emerald-200 p-5 shadow-xs">
        <p class="text-xs font-semibold text-emerald-700">Akun Aktif</p>
        <p class="text-3xl font-extrabold text-emerald-700 mt-1">{{ $aktif }}</p>
    </div>
    <div class="bg-white rounded-2xl border border-rose-200 p-5 shadow-xs">
        <p class="text-xs font-semibold text-rose-700">Akun Nonaktif</p>
        <p class="text-3xl font-extrabold text-rose-700 mt-1">{{ $nonaktif }}</p>
    </div>
</div>

<!-- Pencarian dan Filter Akun -->
<form method="GET" action="{{ route('admin.dashboard') }}" class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs mb-6 grid grid-cols-1 md:grid-cols-5 gap-3">
    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama, username/NPM/NIP, atau prodi..."
           class="md:col-span-2 px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-xl text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#ffcc00] focus:border-[#ffcc00]">

    <select name="peran" class="px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#ffcc00] focus:border-[#ffcc00]">
        <option value="">Semua Peran (Dosen &amp; Asprak)</option>
        <option value="dosen" @selected(request('peran') === 'dosen')>Dosen</option>
        <option value="asisten_dosen" @selected(request('peran') === 'asisten_dosen')>Asprak (Asisten Dosen)</option>
    </select>

    <select name="status" class="px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-xl text-slate-900 focus:outline-none focus:ring-2 focus:ring-[#ffcc00] focus:border-[#ffcc00]">
        <option value="">Semua Status</option>
        <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
        <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
    </select>

    <div class="flex items-center space-x-2">
        <button type="submit" class="flex-1 px-4 py-2.5 bg-[#ffcc00] hover:bg-[#e6b800] text-slate-950 rounded-xl text-sm font-bold shadow-xs transition border border-[#e6b800]/50">
            Cari
        </button>
        <a href="{{ route('admin.dashboard') }}" class="px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-sm font-semibold border border-slate-300 transition">
            Reset
        </a>
    </div>
</form>

<!-- Tabel Pengguna -->
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-600 uppercase tracking-wide">
                <tr>
                    <th class="px-4 py-3">ID DB</th>
                    <th class="px-4 py-3">Nama Lengkap</th>
                    <th class="px-4 py-3">Username / NIP / NPM</th>
                    <th class="px-4 py-3">Prodi</th>
                    <th class="px-4 py-3">Peran (Database)</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse ($users as $u)
                    <tr class="hover:bg-slate-50/60">
                        <td class="px-4 py-3 font-mono text-xs text-slate-500">#{{ $u->id_user }}</td>
                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $u->nama_lengkap }}</td>
                        <td class="px-4 py-3 font-mono text-xs text-slate-600">{{ $u->username }}</td>
                        <td class="px-4 py-3 text-xs text-slate-600">{{ $u->prodi ?? '-' }}</td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-1">
                                @foreach ($u->getRolesList() as $r)
                                    <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-bold bg-[#ffcc00]/20 text-slate-900 border border-[#ffcc00]/40">
                                        {{ $labelPeran[$r] ?? $r }}
                                    </span>
                                @endforeach
                                @if (($u->kelas_asdos_count ?? 0) > 0)
                                    <span class="inline-block px-2 py-0.5 rounded-md text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                        {{ $u->kelas_asdos_count }} kelas asprak
                                    </span>
                                @endif
                            </div>
                            <p class="text-[10px] font-mono text-slate-400 mt-0.5">db: {{ $u->getRawRole() }}</p>
                        </td>
                        <td class="px-4 py-3">
                            @if ($u->isAktif())
                                <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                    <i class="fa-solid fa-circle-check text-[9px]"></i><span>Aktif</span>
                                </span>
                            @else
                                <span class="inline-flex items-center space-x-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-800 border border-rose-200">
                                    <i class="fa-solid fa-ban text-[9px]"></i><span>Nonaktif</span>
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            @if ((int) $u->id_user === (int) auth()->id())
                                <span class="text-xs text-slate-400 italic">Akun Anda</span>
                            @else
                                <form action="{{ route('admin.users.toggle', $u->id_user) }}" method="POST" class="inline"
                                      onsubmit="return confirm('{{ $u->isAktif() ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ addslashes($u->nama_lengkap) }}?');">
                                    @csrf
                                    @if ($u->isAktif())
                                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition">
                                            Nonaktifkan
                                        </button>
                                    @else
                                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 transition">
                                            Aktifkan
                                        </button>
                                    @endif
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-slate-500">Tidak ada pengguna yang cocok dengan pencarian.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    {{ $users->links() }}
</div>
@endsection