<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Staff and roles — StayEase</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body class="admin-body"><div class="admin-shell"><aside class="admin-side"><a class="brand" href="{{ route('home') }}"><span class="brand-mark">S</span><span>STAYEASE</span></a><p class="admin-label">Administration</p><nav class="admin-nav"><a href="{{ route('admin.dashboard') }}">Overview</a><a class="active" href="{{ route('admin.staff.index') }}">Staff and roles</a><a href="{{ route('admin.reservations.index') }}">Reservations</a><a href="{{ route('admin.rooms.index') }}">Rooms</a></nav></aside>
<main class="admin-main"><div class="admin-top"><div><p class="eyebrow" style="margin-bottom:4px">Access control</p><h1>Staff and roles</h1></div></div>
    <div class="alert">Staff access is invitation-only. New staff must set a password and verify their email before using administration.</div>
    @if(session('status'))<div class="alert">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
    <form class="admin-panel admin-form" method="POST" action="{{ route('admin.staff.store') }}" style="margin-bottom:20px">
        @csrf
        <div class="field"><label for="name">Staff name</label><input id="name" name="name" value="{{ old('name') }}" required maxlength="255"></div>
        <div class="field"><label for="email">Staff email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="255"></div>
        <div class="field"><label for="phone">Phone (optional)</label><input id="phone" name="phone" value="{{ old('phone') }}" maxlength="40"></div>
        <div class="field"><label for="role_id">Staff role</label><select id="role_id" name="role_id" required>@foreach($roles->where('slug', '!=', 'guest') as $role)<option value="{{ $role->id }}" @selected(old('role_id')==$role->id)>{{ $role->name }}</option>@endforeach</select></div>
        <div class="wide"><button class="button" type="submit">Create staff account and send invitation</button></div>
    </form>
    <section class="admin-panel"><div class="table-wrap"><table class="data-table"><thead><tr><th>Account</th><th>Email verified</th><th>Current role</th><th>Set role</th></tr></thead><tbody>
        @forelse($users as $user)<tr><td>{{ $user->name }}<br><span style="color:var(--muted)">{{ $user->email }}</span></td><td>{{ $user->hasVerifiedEmail() ? 'Verified' : 'Not verified' }}</td><td>{{ $user->role?->name ?? 'No role' }}</td><td><form method="POST" action="{{ route('admin.staff.role.update',$user) }}">@csrf @method('PATCH')<select name="role_id" aria-label="Role for {{ $user->name }}">@foreach($roles as $role)<option value="{{ $role->id }}" @selected($user->role_id===$role->id)>{{ $role->name }}</option>@endforeach</select><button class="text-link">Save</button></form></td></tr>@empty<tr><td colspan="4">No accounts are registered yet.</td></tr>@endforelse
    </tbody></table></div>{{ $users->links('pagination::simple-tailwind') }}</section>
</main></div></body></html>
