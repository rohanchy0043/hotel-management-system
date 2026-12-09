<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\Role;
use App\Models\Room;
use App\Models\User;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewModerationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_can_publish_and_hide_a_review_from_a_completed_stay(): void
    {
        $guest = User::factory()->create();
        $guest->role()->associate(Role::where('slug', 'guest')->firstOrFail());
        $guest->save();
        $reservation = app(BookingService::class)->create(
            $guest,
            Room::firstOrFail()->id,
            today()->subDays(3)->toDateString(),
            today()->subDay()->toDateString(),
            1,
        );
        $reservation->update(['status' => 'checked_out']);
        $this->actingAs($guest)
            ->post(route('reviews.store'), [
                'reservation_id' => $reservation->id,
                'rating' => 5,
                'body' => 'The room was restful and the service thoughtful.',
            ]);
        $review = Review::firstOrFail();
        $admin = User::factory()->create();
        $admin->role()->associate(Role::where('slug', 'admin')->firstOrFail());
        $admin->save();

        $this->actingAs($admin)
            ->get(route('admin.reviews.index'))
            ->assertOk()
            ->assertSee($review->body)
            ->assertSee('Pending review');

        $this->patch(route('admin.reviews.update', $review), ['is_published' => 1])
            ->assertRedirect();
        $this->assertDatabaseHas('reviews', ['id' => $review->id, 'is_published' => true]);
        $this->get(route('home'))->assertSee($review->body);

        $this->patch(route('admin.reviews.update', $review), ['is_published' => 0])
            ->assertRedirect();
        $this->assertDatabaseHas('reviews', ['id' => $review->id, 'is_published' => false]);
        $this->get(route('home'))->assertDontSee($review->body);
    }

    public function test_guest_cannot_access_review_moderation(): void
    {
        $guest = User::factory()->create();
        $guest->role()->associate(Role::where('slug', 'guest')->firstOrFail());
        $guest->save();

        $this->actingAs($guest)
            ->get(route('admin.reviews.index'))
            ->assertForbidden();
    }
}
