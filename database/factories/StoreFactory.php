<?php

namespace Database\Factories;

use App\Helpers\ImageHelper\ImageHelper;
use App\Models\Role;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Store>
 */
class StoreFactory extends Factory
{

    protected $model = Store::class;


    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $imageHelper = new ImageHelper();
        $name = 'PT ' . ucfirst($this->faker->word()) . ' ' . ucfirst($this->faker->word());

        return [
            'user_id' => User::factory(),
            'name' => $name,
            'username' => Str::slug($name) . '-s' . rand(100000, 999999),
            'logo' => $imageHelper->storeAndResizeImage(
                $imageHelper->createDummyImageWithTextSizeAndPosition(250, 250, 'center', 'center', 'random', 'medium'),
                'store',
                250,
                250,
            ),
            'about' => $this->faker->paragraph(),
            'phone' => $this->faker->phoneNumber(),
            'address_id' => $this->faker->numberBetween(1, 100),
            'city' => $this->faker->city(),
            'address' => $this->faker->streetAddress(),
            'postal_code' => $this->faker->postcode(),
            'is_verified' => $this->faker->boolean(70),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Store $store) {
            if ($store->user && Role::where('name', 'store')->exists()) {
                $store->user->assignRole('store');
            }
        });
    }
}
