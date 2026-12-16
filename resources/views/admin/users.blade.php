@extends('layouts.app')

@section('title', 'Master Data Guru & Staff')

@section('content')
<div class="space-y-4" x-data="adminUsersManager()">
    <section class="rounded-3xl bg-white shadow-sm border border-slate-200 p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h1 class="text-lg font-extrabold text-slate-900">Data Guru, Staff, Kepegawaian &amp; Pimpinan</h1>
                <p class="text-xs text-slate-500">Tambah, edit biodata &amp; foto profil, atau reset kode QR login terenkripsi.</p>
            </div>
            @if(auth()->user()?->isAdmin())
                <div class="flex items-center gap-2">
                    <a href="{{ route('admin.qr-center') }}" class="px-3.5 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold">Cetak Kartu QR</a>
                    <a href="{{ route('admin.imports') }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold">Import CSV</a>
                </div>
            @endif
        </div>

        {{-- Form Tambah Warga Sekolah --}}
        <form method="POST" action="{{ route('admin.users.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 bg-slate-50 border border-slate-100 rounded-2xl p-4">
            @csrf
            <input type="text" name="nip" placeholder="NUPTK / ID Pegawai" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="text" name="name" required placeholder="Nama Lengkap *" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="email" name="email" placeholder="Email" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <select name="role" required class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                @foreach($assignableRoles as $role)
                    <option value="{{ $role->value }}">{{ $role->label() }}</option>
                @endforeach
            </select>
            <select name="employment_type" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs" title="Berlaku khusus akun Guru (GTY vs GTT)">
                @foreach($employmentTypes as $type)
                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                @endforeach
            </select>
            <select name="unit" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs" title="Unit Sekolah">
                <option value="">Unit (Opsional)</option>
                @foreach($units as $unit)
                    <option value="{{ $unit->value }}">{{ $unit->label() }}</option>
                @endforeach
            </select>
            <select name="gender" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                <option value="">Jenis Kelamin</option>
                <option value="L">Laki-laki</option>
                <option value="P">Perempuan</option>
            </select>
            <input type="text" name="phone" placeholder="No. HP / WhatsApp" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="text" name="address" placeholder="Alamat Lengkap" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="text" name="position" placeholder="Jabatan (misal: Guru Matematika)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="text" name="additional_duty" placeholder="Tugas Tambahan (misal: Wali Kelas)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <input type="text" name="subjects_text" placeholder="Mapel (pisahkan koma, untuk Guru)" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <select name="work_room_id" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
                <option value="">Ruangan Kerja (khusus Staff)</option>
                @foreach($rooms as $room)
                    <option value="{{ $room->id }}">{{ $room->code }} - {{ $room->name }}</option>
                @endforeach
            </select>
            <input type="text" name="work_shift" placeholder="Shift Kerja Staff" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs">
            <div class="sm:col-span-2 lg:col-span-3 flex items-center gap-2">
                <span class="text-[11px] font-semibold text-slate-500 shrink-0">Foto Profil:</span>
                <input type="file" name="photo" accept="image/*" class="text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-700 file:font-semibold">
            </div>
            <button type="submit" class="py-2 px-4 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold">+ Tambah &amp; Generate QR</button>
        </form>

        {{-- Filter Role & Unit --}}
        <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.users', array_filter(['unit' => $unitFilter])) }}" class="px-3 py-1.5 rounded-lg font-bold {{ $roleFilter === '' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600' }}">Semua Role</a>
                @foreach($roles as $role)
                    <a href="{{ route('admin.users', array_filter(['role' => $role->value, 'unit' => $unitFilter])) }}" class="px-3 py-1.5 rounded-lg font-bold {{ $roleFilter === $role->value ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $role->label() }}</a>
                @endforeach
            </div>
            <div class="flex flex-wrap gap-1.5">
                <a href="{{ route('admin.users', array_filter(['role' => $roleFilter])) }}" class="px-2.5 py-1.5 rounded-lg font-bold {{ $unitFilter === '' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600' }}">Semua Unit</a>
                @foreach($units as $unit)
                    <a href="{{ route('admin.users', array_filter(['role' => $roleFilter, 'unit' => $unit->value])) }}" class="px-2.5 py-1.5 rounded-lg font-bold {{ $unitFilter === $unit->value ? 'bg-emerald-600 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $unit->shortLabel() }}</a>
                @endforeach
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-xs text-left">
                <thead>
                <tr class="border-b border-slate-200 text-slate-400 uppercase">
                    <th class="py-2 pr-3">Nama &amp; NUPTK</th>
                    <th class="py-2 pr-3">Role</th>
                    <th class="py-2 pr-3">Jabatan / Mapel / Ruang Kerja</th>
                    <th class="py-2 pr-3">Status</th>
                    <th class="py-2 text-right">Aksi</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                @foreach($users as $item)
                    @php
                        $editPayload = [
                            'id' => $item->id,
                            'update_url' => route('admin.users.update', $item, false),
                            'nip' => $item->nip ?? '',
                            'name' => $item->name,
                            'email' => $item->email ?? '',
                            'role' => $item->role->value,
                            'employment_type' => $item->employment_type?->value ?? \App\Enums\EmploymentType::Tetap->value,
                            'unit' => $item->unit?->value ?? '',
                            'gender' => $item->gender ?? '',
                            'phone' => $item->phone ?? '',
                            'address' => $item->address ?? '',
                            'position' => $item->position ?? '',
                            'additional_duty' => $item->additional_duty ?? '',
                            'subjects_text' => implode(', ', $item->subjects ?? []),
                            'work_room_id' => $item->work_room_id ? (string) $item->work_room_id : '',
                            'work_shift' => $item->work_shift ?? '',
                            'is_active' => (bool) $item->is_active,
                            'avatar_url' => $item->avatar_url,
                            'has_photo' => (bool) $item->photo_path,
                        ];
                    @endphp
                    <tr>
                        <td class="py-2.5 pr-3">
                            <div class="flex items-center gap-2.5">
                                <img src="{{ $item->avatar_url }}" alt="{{ $item->name }}" class="w-9 h-9 rounded-full object-cover ring-2 ring-slate-100">
                                <div>
                                    <p class="font-bold text-slate-900">{{ $item->name }}</p>
                                    <p class="text-[11px] text-slate-400">{{ $item->nip ?? '-' }} &bull; {{ $item->phone ?? '-' }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="py-2.5 pr-3">
                            <span class="px-2 py-0.5 rounded-full font-bold bg-blue-50 text-blue-700">{{ $item->role->label() }}</span>
                            @if($item->isGuruTidakTetap())
                                <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">GTT</span>
                            @elseif($item->isGuru())
                                <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600">GTY</span>
                            @endif
                            @if($item->unit)
                                <span class="mt-1 inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">{{ $item->unit->label() }}</span>
                            @endif
                        </td>
                        <td class="py-2.5 pr-3">
                            <p class="font-semibold text-slate-800">{{ $item->position ?? '-' }}</p>
                            @if($item->additional_duty)
                                <p class="text-[11px] text-slate-500">Tugas: {{ $item->additional_duty }}</p>
                            @endif
                            @if(!empty($item->subjects))
                                <p class="text-[11px] text-indigo-600">Mapel: {{ implode(', ', $item->subjects) }}</p>
                            @endif
                            @if($item->workRoom)
                                <p class="text-[11px] text-emerald-700">Ruang Kerja: {{ $item->workRoom->name }}</p>
                            @endif
                        </td>
                        <td class="py-2.5 pr-3">
                            <span class="font-mono text-[11px] text-slate-500">v{{ $item->token_version }}</span>
                            <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-bold {{ $item->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="py-2.5 text-right">
                            @if(auth()->user()?->isAdmin() || ! $item->isAdmin())
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    @if($item->isGuruTidakTetap())
                                        <form method="POST" action="{{ route('assignments.special-attendance.toggle', $item) }}">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg font-bold {{ $item->todaySpecialAttendanceGrant ? 'bg-emerald-100 hover:bg-emerald-200 text-emerald-800' : 'bg-indigo-50 hover:bg-indigo-100 text-indigo-700' }}">
                                                {{ $item->todaySpecialAttendanceGrant ? 'Absen Khusus Aktif' : 'Absen Khusus' }}
                                            </button>
                                        </form>
                                    @endif
                                    <button type="button"
                                            @click='openEdit(@json($editPayload))'
                                            class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold">
                                        Edit &amp; Foto
                                    </button>
                                    <form method="POST" action="{{ route('admin.users.regenerate-qr', $item) }}">
                                        @csrf
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-amber-800 font-bold">Reset QR</button>
                                    </form>
                                    @if($item->id !== auth()->id())
                                        <form method="POST" action="{{ route('admin.users.destroy', $item) }}" onsubmit="return confirm('Hapus pengguna ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            @else
                                <span class="text-[11px] text-slate-400">Akun Admin</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Modal Edit Data & Foto Guru / Staff --}}
    <div x-show="editing !== null"
         x-cloak
         @keydown.escape.window="editing = null"
         @click.self="editing = null"
         class="fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-slate-200 overflow-hidden" x-if="editing">
            <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
                <div>
                    <p class="text-[11px] uppercase tracking-wider text-blue-300 font-bold">Edit Biodata &amp; Foto Profil (NUPTK)</p>
                    <h2 class="text-base font-extrabold" x-text="editing.name"></h2>
                </div>
                <button type="button" @click="editing = null" class="px-3 py-1 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold">Tutup</button>
            </div>

            <form method="POST" :action="editing.update_url" enctype="multipart/form-data" class="p-5 max-h-[80vh] overflow-y-auto space-y-4">
                @csrf
                @method('PUT')

                {{-- Preview Foto & Upload --}}
                <div class="flex flex-col sm:flex-row items-center gap-4 bg-slate-50 border border-slate-200 rounded-2xl p-4">
                    <img :src="previewPhotoUrl || editing.avatar_url" alt="Preview Foto" class="w-20 h-20 rounded-2xl object-cover ring-4 ring-white shadow">
                    <div class="flex-1 space-y-2 text-xs w-full">
                        <label class="block font-bold text-slate-700">Upload Foto Baru (JPG/PNG, maks. 2MB)</label>
                        <input type="file" name="photo" accept="image/*" @change="onPhotoSelected($event)"
                               class="w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:bg-blue-600 file:text-white file:font-bold">
                        <label x-show="editing.has_photo" class="inline-flex items-center gap-1.5 text-[11px] text-rose-600 font-semibold cursor-pointer">
                            <input type="checkbox" name="remove_photo" value="1" class="rounded border-slate-300">
                            Hapus foto saat ini (kembali ke avatar inisial)
                        </label>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">NUPTK / ID Pegawai</label>
                        <input type="text" name="nip" x-model="editing.nip" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="name" x-model="editing.name" required class="w-full rounded-xl border border-slate-200 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" x-model="editing.email" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Role *</label>
                        <select name="role" x-model="editing.role" required class="w-full rounded-xl border border-slate-200 px-3 py-2">
                            @foreach($assignableRoles as $role)
                                <option value="{{ $role->value }}">{{ $role->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div x-show="editing.role === 'guru'">
                        <label class="block font-bold text-slate-700 mb-1">Status Kepegawaian (Guru)</label>
                        <select name="employment_type" x-model="editing.employment_type" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                            @foreach($employmentTypes as $type)
                                <option value="{{ $type->value }}">{{ $type->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Unit Sekolah</label>
                        <select name="unit" x-model="editing.unit" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                            <option value="">-- Belum Ditentukan --</option>
                            @foreach($units as $unit)
                                <option value="{{ $unit->value }}">{{ $unit->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jenis Kelamin</label>
                        <select name="gender" x-model="editing.gender" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                            <option value="">-- Pilih --</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">No. Telepon / WhatsApp</label>
                        <input type="text" name="phone" x-model="editing.phone" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Jabatan</label>
                        <input type="text" name="position" x-model="editing.position" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Tugas Tambahan</label>
                        <input type="text" name="additional_duty" x-model="editing.additional_duty" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">Mata Pelajaran yang Diampu (pisahkan koma, untuk Guru)</label>
                        <input type="text" name="subjects_text" x-model="editing.subjects_text" placeholder="Contoh: Matematika, Pemrograman Web" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Ruangan Kerja (khusus Staff)</label>
                        <select name="work_room_id" x-model="editing.work_room_id" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                            <option value="">-- Tidak Ada --</option>
                            @foreach($rooms as $room)
                                <option value="{{ $room->id }}">{{ $room->code }} - {{ $room->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Shift Kerja Staff</label>
                        <input type="text" name="work_shift" x-model="editing.work_shift" class="w-full rounded-xl border border-slate-200 px-3 py-2">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-bold text-slate-700 mb-1">Alamat</label>
                        <textarea name="address" rows="2" x-model="editing.address" class="w-full rounded-xl border border-slate-200 px-3 py-2"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="inline-flex items-center gap-2 font-bold text-slate-700 cursor-pointer">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" x-model="editing.is_active" class="rounded border-slate-300">
                            Akun Aktif (dapat login &amp; absen)
                        </label>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="editing = null" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold shadow">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('adminUsersManager', () => ({
        editing: null,
        previewPhotoUrl: null,
        openEdit(user) {
            this.editing = { ...user };
            this.previewPhotoUrl = null;
        },
        onPhotoSelected(event) {
            const file = event.target.files?.[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (e) => {
                this.previewPhotoUrl = e.target.result;
            };
            reader.readAsDataURL(file);
        },
    }));
});
</script>
@endpush
@endsection
