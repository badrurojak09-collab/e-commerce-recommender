@extends('layouts.admin')

@section('title', 'Kelola Peran')

@section('content')
    <div class="page-head">
        <div>
            <h1>Kelola Peran</h1>
            <p class="muted">Tambah peran baru bila dibutuhkan ke depannya.</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-sm" href="{{ route('admin.pengguna.index') }}">Kelola Pengguna</a>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card form-card">
            <h2>Tambah Peran Baru</h2>
            <form method="post" action="{{ route('admin.peran.store') }}">
                @csrf

                <label class="field-label" for="role_label">Nama Peran</label>
                <input class="input" type="text" id="role_label" name="label" value="{{ old('label') }}" required maxlength="100" placeholder="Contoh: Kasir">

                <label class="field-label" for="role_name">Kode Peran (opsional)</label>
                <input class="input" type="text" id="role_name" name="name" value="{{ old('name') }}" maxlength="50" placeholder="kasir">
                <p class="muted small">Kosongkan untuk dibuat otomatis dari nama peran.</p>

                <label class="field-label" for="role_description">Deskripsi</label>
                <textarea class="input" id="role_description" name="description" rows="2" maxlength="255">{{ old('description') }}</textarea>

                <button class="btn btn-primary btn-block mt-2" type="submit">Tambah Peran</button>
            </form>
        </div>

        <div class="table-wrap card">
            <table class="table">
                <thead>
                <tr>
                    <th>Nama Peran</th>
                    <th>Kode</th>
                    <th>Jumlah User</th>
                    <th>Tipe</th>
                </tr>
                </thead>
                <tbody>
                @forelse($roles as $role)
                    <tr>
                        <td>
                            <strong>{{ $role->label }}</strong>
                            @if($role->description)
                                <div class="muted small">{{ $role->description }}</div>
                            @endif
                        </td>
                        <td><code>{{ $role->name }}</code></td>
                        <td>{{ $role->users_count }}</td>
                        <td>
                            <span class="badge {{ $role->is_system ? 'badge-processed' : 'badge-completed' }}">
                                {{ $role->is_system ? 'Sistem' : 'Kustom' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">Belum ada peran.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
