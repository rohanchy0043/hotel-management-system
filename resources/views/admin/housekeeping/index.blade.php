<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Housekeeping — StayEase</title>@vite(['resources/css/app.css','resources/js/app.js'])</head>
<body class="admin-body"><div class="admin-shell"><aside class="admin-side"><a class="brand" href="{{ route('home') }}"><span class="brand-mark">S</span><span>STAYEASE</span></a><p class="admin-label">Operations</p><nav class="admin-nav">@if(auth()->user()->hasRole('admin','manager','receptionist'))<a href="{{ route('admin.dashboard') }}">Front desk</a><a href="{{ route('admin.reservations.index') }}">Reservations</a><a href="{{ route('admin.guests.index') }}">Guests</a>@endif<a class="active" href="{{ route('admin.housekeeping.index') }}">Housekeeping</a><a href="{{ route('home') }}">View website</a></nav></aside>
<main class="admin-main">
    <div class="admin-top"><div><p class="eyebrow" style="margin-bottom:4px">Rooms & maintenance</p><h1>Housekeeping</h1></div></div>
    @if(session('status'))<div class="alert">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
    <section class="admin-panel" style="margin-bottom:16px"><h2>Open tasks</h2><div class="table-wrap"><table class="data-table"><thead><tr><th>Room</th><th>Task</th><th>Created</th><th>Assigned to</th><th>Status</th></tr></thead><tbody>
        @forelse($tasks as $task)<tr><td>{{ $task->room->number }} · {{ $task->room->name }}</td><td>{{ str_replace('_',' ',$task->task_type) }}@if($task->notes)<br>{{ $task->notes }}@endif</td><td>{{ $task->created_at->format('M j, H:i') }}</td><td>{{ $task->assignee?->name ?? 'Unassigned' }}</td><td><form method="POST" action="{{ route('admin.housekeeping.tasks.update',$task) }}">@csrf @method('PATCH')
            @if($canAssign)<select name="assigned_to"><option value="">Unassigned</option>@foreach($housekeepers as $staff)<option value="{{ $staff->id }}" @selected($task->assigned_to===$staff->id)>{{ $staff->name }}</option>@endforeach</select>@else<input type="hidden" name="assigned_to" value="{{ $task->assigned_to }}">@endif
            <select name="status"><option value="pending" @selected($task->status==='pending')>Pending</option><option value="in_progress" @selected($task->status==='in_progress')>In progress</option><option value="completed">Complete</option></select><button class="text-link">Save</button>
        </form></td></tr>@empty<tr><td colspan="5">No open tasks. Check-outs will create cleaning tasks automatically.</td></tr>@endforelse
    </tbody></table></div></section>
    <div class="admin-columns">
        <section class="admin-panel"><h2>Report a maintenance issue</h2><form method="POST" action="{{ route('admin.housekeeping.maintenance.store') }}" class="admin-form">@csrf
            <div class="field"><label for="room_id">Room</label><select id="room_id" name="room_id" required>@foreach($rooms as $room)<option value="{{ $room->id }}">{{ $room->number }} · {{ $room->name }}</option>@endforeach</select></div>
            <div class="field"><label for="title">Issue</label><input id="title" name="title" maxlength="120" required></div>
            <div class="field wide"><label for="description">Details</label><textarea id="description" name="description" rows="3"></textarea></div>
            <div class="wide"><button class="button" type="submit">Record issue</button></div>
        </form></section>
        <section class="admin-panel"><h2>Open maintenance requests</h2>@forelse($maintenanceRequests as $request)<div style="padding:12px 0;border-bottom:1px solid var(--line);font-size:12px"><strong>Room {{ $request->room->number }} · {{ $request->title }}</strong><br><span style="color:var(--muted)">{{ $request->description ?: 'No further details' }} · {{ $request->status }}</span><form method="POST" action="{{ route('admin.housekeeping.maintenance.update',$request) }}" style="margin-top:8px">@csrf @method('PATCH')<select name="status"><option value="open">Open</option><option value="in_progress" @selected($request->status==='in_progress')>In progress</option><option value="resolved">Resolved</option></select><button class="text-link">Update</button></form></div>@empty<p style="color:var(--muted);font-size:12px">No open maintenance requests.</p>@endforelse</section>
    </div>
</main></div></body></html>
