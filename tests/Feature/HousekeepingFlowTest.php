<?php

namespace Tests\Feature;

use App\Models\HousekeepingTask;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HousekeepingFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_housekeeper_cannot_update_a_task_assigned_to_another_staff_member(): void
    {
        $housekeeper = $this->housekeeper('assigned-housekeeper@example.com');
        $otherHousekeeper = $this->housekeeper('other-housekeeper@example.com');
        $task = HousekeepingTask::create([
            'room_id' => Room::firstOrFail()->id,
            'assigned_to' => $otherHousekeeper->id,
            'task_type' => 'cleaning',
            'status' => 'pending',
        ]);

        $this->actingAs($housekeeper)
            ->patch(route('admin.housekeeping.tasks.update', $task), ['status' => 'completed'])
            ->assertForbidden();

        $this->assertSame('pending', $task->fresh()->status);
    }

    public function test_room_stays_unavailable_until_all_cleaning_tasks_are_complete(): void
    {
        $housekeeper = $this->housekeeper();
        $room = Room::firstOrFail();
        $room->update(['status' => 'cleaning']);
        $tasks = collect(['checkout_cleaning', 'cleaning'])->map(
            fn (string $taskType) => HousekeepingTask::create([
                'room_id' => $room->id,
                'assigned_to' => $housekeeper->id,
                'task_type' => $taskType,
                'status' => 'pending',
            ]),
        );

        $this->actingAs($housekeeper)
            ->patch(route('admin.housekeeping.tasks.update', $tasks[0]), ['status' => 'completed'])
            ->assertRedirect();
        $this->assertSame('cleaning', $room->fresh()->status);

        $this->patch(route('admin.housekeeping.tasks.update', $tasks[1]), ['status' => 'completed'])
            ->assertRedirect();
        $this->assertSame('available', $room->fresh()->status);
    }

    private function housekeeper(string $email = 'housekeeper@example.com'): User
    {
        $user = User::factory()->create(['email' => $email]);
        $user->role()->associate(Role::where('slug', 'housekeeping')->firstOrFail());
        $user->save();

        return $user;
    }
}
