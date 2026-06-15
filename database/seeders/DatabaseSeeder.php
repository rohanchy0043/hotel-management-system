<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\Hotel;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'guest' => 'Guest',
            'admin' => 'Administrator',
            'manager' => 'Manager',
            'receptionist' => 'Receptionist',
            'housekeeping' => 'Housekeeping',
        ] as $slug => $name) {
            Role::firstOrCreate(['slug' => $slug], ['name' => $name]);
        }
        $permissions = [];
        foreach ([
            'manage-rooms' => 'Manage rooms',
            'manage-reservations' => 'Manage reservations',
            'record-payments' => 'Record payments',
            'manage-housekeeping' => 'Manage housekeeping',
            'view-reports' => 'View reports',
            'manage-staff' => 'Manage staff',
        ] as $slug => $name) {
            $permissions[$slug] = Permission::firstOrCreate(['slug' => $slug], ['name' => $name]);
        }
        Role::where('slug', 'admin')->firstOrFail()->permissions()->sync(array_map(
            fn (Permission $permission) => $permission->id,
            array_values($permissions),
        ));
        foreach ([
            'manager' => ['manage-rooms', 'manage-reservations', 'record-payments', 'manage-housekeeping', 'view-reports'],
            'receptionist' => ['manage-reservations', 'record-payments'],
            'housekeeping' => ['manage-housekeeping'],
        ] as $roleSlug => $permissionSlugs) {
            Role::where('slug', $roleSlug)->firstOrFail()->permissions()->sync(array_map(
                fn (string $slug) => $permissions[$slug]->id,
                $permissionSlugs,
            ));
        }

        $this->call(DemoAccountsSeeder::class);

        $hotel = Hotel::firstOrCreate(['slug' => 'stayease-kathmandu'], [
            'name' => 'StayEase Kathmandu',
            'description' => 'A considered city retreat, shaped by quiet comfort and the character of Kathmandu.',
            'email' => 'hello@stayease.example',
            'phone' => '+977 1 555 0142',
            'address' => 'Thamel, Kathmandu',
            'city' => 'Kathmandu',
            'country' => 'Nepal',
            'hero_image' => 'https://images.unsplash.com/photo-1611892440504-42a792e24d32?auto=format&fit=crop&w=2200&q=85',
        ]);
        DB::table('hotel_settings')->updateOrInsert(
            ['hotel_id' => $hotel->id, 'key' => 'tax_percent'],
            ['value' => '10', 'created_at' => now(), 'updated_at' => now()],
        );

        $types = [];
        foreach ([
            ['name' => 'Deluxe Room', 'slug' => 'deluxe', 'description' => 'A restful room with warm natural finishes and a private balcony.'],
            ['name' => 'Garden Suite', 'slug' => 'suite', 'description' => 'A generous suite with a separate sitting area and garden views.'],
            ['name' => 'Heritage Room', 'slug' => 'heritage', 'description' => 'Thoughtful local details meet modern comfort in this quiet retreat.'],
        ] as $data) {
            $types[$data['slug']] = RoomType::firstOrCreate(['slug' => $data['slug']], $data);
        }

        $amenities = [];
        foreach (['High-speed Wi-Fi', 'Private balcony', 'Air conditioning', 'Rain shower', 'Room service', 'Garden view'] as $name) {
            $slug = str($name)->slug()->toString();
            $amenities[$slug] = Amenity::firstOrCreate(['slug' => $slug], ['name' => $name]);
        }
        foreach (['High-speed Wi-Fi', 'Restaurant', 'Swimming pool', 'Private parking', 'Room service', 'Air conditioning', 'Breakfast service'] as $name) {
            $slug = str($name)->slug()->toString();
            $amenity = Amenity::firstOrCreate(['slug' => $slug], ['name' => $name]);
            $hotel->amenities()->syncWithoutDetaching([$amenity->id]);
        }

        $inventory = [
            ['number' => '101', 'name' => 'Courtyard Deluxe', 'type' => 'deluxe', 'capacity' => 2, 'bed' => 'King', 'price' => 145, 'image' => 'photo-1611892440504-42a792e24d32', 'image2' => 'photo-1600210492486-724fe5c67fb0', 'amenities' => ['high-speed-wi-fi', 'private-balcony', 'rain-shower']],
            ['number' => '102', 'name' => 'Garden Suite', 'type' => 'suite', 'capacity' => 3, 'bed' => 'King', 'price' => 220, 'image' => 'photo-1590490360182-c33d57733427', 'image2' => 'photo-1616486338812-3dadae4b4ace', 'amenities' => ['high-speed-wi-fi', 'garden-view', 'room-service', 'air-conditioning']],
            ['number' => '201', 'name' => 'Heritage King', 'type' => 'heritage', 'capacity' => 2, 'bed' => 'King', 'price' => 175, 'image' => 'photo-1616486338812-3dadae4b4ace', 'image2' => 'photo-1600607687939-ce8a6c25118c', 'amenities' => ['high-speed-wi-fi', 'rain-shower', 'air-conditioning']],
        ];

        foreach ($inventory as $item) {
            $room = Room::firstOrCreate(['number' => $item['number']], [
                'room_type_id' => $types[$item['type']]->id,
                'name' => $item['name'],
                'description' => 'A quietly considered stay with natural textures, generous light and everything you need to settle in.',
                'capacity' => $item['capacity'],
                'bed_type' => $item['bed'],
                'price_per_night' => $item['price'],
                'cover_image' => 'https://images.unsplash.com/'.$item['image'].'?auto=format&fit=crop&w=1400&q=82',
            ]);
            $room->amenities()->syncWithoutDetaching(array_map(
                fn (string $slug) => $amenities[$slug]->id,
                $item['amenities'],
            ));
            $room->images()->firstOrCreate(
                ['path' => 'https://images.unsplash.com/'.$item['image2'].'?auto=format&fit=crop&w=1400&q=82'],
                ['alt_text' => $room->name.' interior detail', 'sort_order' => 1],
            );
        }
    }
}
