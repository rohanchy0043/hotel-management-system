<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\HousekeepingTask;
use App\Models\MaintenanceRequest;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HousekeepingController extends Controller
{
    public function index(): View
    {
        return view('admin.housekeeping.index', [
            'tasks' => HousekeepingTask::with(['room', 'assignee'])->whereIn('status', ['pending', 'in_progress'])
                ->when(auth()->user()->hasRole('housekeeping'), fn ($query) => $query->where('assigned_to', auth()->id()))
                ->orderBy('created_at')->get(),
            'maintenanceRequests' => MaintenanceRequest::with(['room', 'reporter'])->whereIn('status', ['open', 'in_progress'])
                ->latest()->get(),
            'rooms' => Room::where('is_active', true)->orderBy('number')->get(),
            'housekeepers' => User::whereHas('role', fn ($query) => $query->where('slug', 'housekeeping'))->orderBy('name')->get(),
            'canAssign' => auth()->user()->hasRole('admin', 'manager'),
        ]);
    }

    public function update(Request $request, HousekeepingTask $task): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,in_progress,completed'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
        ]);
        if ($data['assigned_to'] ?? null) {
            $isHousekeeper = User::whereKey($data['assigned_to'])
                ->whereHas('role', fn ($query) => $query->where('slug', 'housekeeping'))
                ->exists();
            if (! $isHousekeeper) {
                throw ValidationException::withMessages(['assigned_to' => 'Choose a housekeeping team member.']);
            }
        }
        DB::transaction(function () use ($request, $task, $data) {
            $lockedTask = HousekeepingTask::with('room')->lockForUpdate()->findOrFail($task->id);
            if ($request->user()->hasRole('housekeeping') && $lockedTask->assigned_to !== $request->user()->id) {
                abort(403);
            }

            $updates = [
                'status' => $data['status'],
                'completed_at' => $data['status'] === 'completed' ? now() : null,
            ];
            if ($request->user()->hasRole('admin', 'manager')) {
                $updates['assigned_to'] = $data['assigned_to'] ?? null;
            }
            $lockedTask->update($updates);
            if ($data['status'] === 'completed'
                && in_array($lockedTask->task_type, ['cleaning', 'checkout_cleaning'], true)
                && $lockedTask->room->status === 'cleaning'
                && ! $lockedTask->room->housekeepingTasks()->whereIn('status', ['pending', 'in_progress'])->exists()) {
                $lockedTask->room->update(['status' => 'available']);
            }
            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'housekeeping.status_changed',
                'subject_type' => HousekeepingTask::class,
                'subject_id' => $lockedTask->id,
                'metadata' => ['status' => $data['status']],
            ]);
        });

        return back()->with('status', 'Housekeeping task updated.');
    }

    public function reportMaintenance(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($request, $data) {
            $room = Room::lockForUpdate()->findOrFail($data['room_id']);
            $requestRecord = MaintenanceRequest::create([
                ...$data,
                'reported_by' => $request->user()->id,
            ]);
            $room->update(['status' => 'maintenance']);
            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'maintenance.reported',
                'subject_type' => MaintenanceRequest::class,
                'subject_id' => $requestRecord->id,
                'metadata' => ['room' => $room->number],
            ]);
        });

        return back()->with('status', 'Maintenance request recorded; the room is marked for maintenance.');
    }

    public function updateMaintenance(Request $request, MaintenanceRequest $maintenanceRequest): RedirectResponse
    {
        $status = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved'],
        ])['status'];

        DB::transaction(function () use ($request, $maintenanceRequest, $status) {
            $record = MaintenanceRequest::with('room')->lockForUpdate()->findOrFail($maintenanceRequest->id);
            $record->update(['status' => $status]);
            if ($status === 'resolved'
                && $record->room->status === 'maintenance'
                && ! $record->room->maintenanceRequests()->whereIn('status', ['open', 'in_progress'])->exists()) {
                $occupied = $record->room->reservations()
                    ->where('status', 'checked_in')
                    ->whereDate('check_in', '<=', today())
                    ->whereDate('check_out', '>', today())
                    ->exists();
                $record->room->update(['status' => $occupied ? 'occupied' : 'available']);
            }
            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'maintenance.status_changed',
                'subject_type' => MaintenanceRequest::class,
                'subject_id' => $record->id,
                'metadata' => ['status' => $status],
            ]);
        });

        return back()->with('status', 'Maintenance request updated.');
    }
}
