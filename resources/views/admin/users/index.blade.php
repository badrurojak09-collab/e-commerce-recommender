@extends('layouts.admin')

@section('title', 'Kelola Pengguna')

@section('content')
    <div class="page-head">
        <div>
            <h1>Kelola Pengguna</h1>
            <p class="muted">{{ $users->count() }} pengguna terdaftar (semua peran).</p>
        </div>
        <div class="page-actions">
            <a class="btn btn-sm" href="{{ route('admin.peran.index') }}">Kelola Peran</a>
        </div>
    </div>

    <div class="grid grid-2">
        <div class="card form-card">
            <h2>Tambah User Baru</h2>
            <form method="post" action="{{ route('admin.pengguna.store') }}">
                @csrf

                <label class="field-label" for="user_name">Nama</label>
                <input class="input" type="text" id="user_name" name="name" value="{{ old('name') }}" required maxlength="150">

                <label class="field-label" for="user_email">Email</label>
                <input class="input" type="email" id="user_email" name="email" value="{{ old('email') }}" required maxlength="150">

                <label class="field-label" for="user_password">Password</label>
                <input class="input" type="password" id="user_password" name="password" required>

                <label class="field-label" for="user_role">Peran</label>
                <select class="input" id="user_role" name="role" required>
                    @foreach($roles as $role)
                        <option value="{{ $role->name }}" @selected(old('role') === $role->name)>{{ $role->label }}</option>
                    @endforeach
                </select>
                <p class="muted small">Peran baru dapat ditambahkan di halaman Kelola Peran.</p>

                <label class="field-label" for="user_phone">Nomor HP (opsional)</label>
                <input class="input" type="text" id="user_phone" name="phone" value="{{ old('phone') }}" maxlength="30">

                <button class="btn btn-primary btn-block mt-2" type="submit">Tambah User</button>
            </form>
        </div>

        <div class="table-wrap card">
            <table class="table">
                <thead>
                <tr>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th>Status</th>
                    <th>Terdaftar</th>
                </tr>
                </thead>
                <tbody>
                @forelse($users as $user)
                    <tr>
                        <td><strong>{{ $user->name }}</strong></td>
                        <td>{{ $user->email }}</td>
                        <td><span class="chip">{{ $user->roleLabel() }}</span></td>
                        <td>
                            <span class="badge {{ $user->is_active ? 'badge-completed' : 'badge-cancelled' }}">
                                {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td class="muted small">{{ $user->created_at?->format('d M Y') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">Belum ada pengguna.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
