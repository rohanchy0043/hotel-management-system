<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoomManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_can_save_room_rates_to_currency_precision(): void
    {
        $room = Room::firstOrFail();

        $this->actingAs($this->admin())
            ->put(route('admin.rooms.update', $room), $this->roomUpdateData($room, '150.99'))
            ->assertRedirect(route('admin.rooms.index'));

        $this->assertSame(150.99, (float) $room->fresh()->price_per_night);
    }

    public function test_admin_cannot_save_room_rates_with_fractional_cents(): void
    {
        $room = Room::firstOrFail();
        $originalRate = $room->getRawOriginal('price_per_night');

        $this->actingAs($this->admin())
            ->put(route('admin.rooms.update', $room), $this->roomUpdateData($room, '150.999'))
            ->assertSessionHasErrors('price_per_night');

        $this->assertSame((float) $originalRate, (float) $room->fresh()->getRawOriginal('price_per_night'));
    }

    /**
     * @return array<string, int|string|null>
     */
    private function roomUpdateData(Room $room, string $price): array
    {
        return [
            'room_type_id' => $room->room_type_id,
            'name' => $room->name,
            'number' => $room->number,
            'description' => $room->description,
            'capacity' => $room->capacity,
            'bed_type' => $room->bed_type,
            'price_per_night' => $price,
            'status' => $room->status,
            'is_active' => 1,
        ];
    }

    private function admin(): User
    {
        $user = User::factory()->create(['email' => 'room-admin@example.com']);
        $user->role()->associate(Role::where('slug', 'admin')->firstOrFail());
        $user->save();

        return $user;
    }
}
