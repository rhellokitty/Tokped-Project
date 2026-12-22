<?php

namespace Database\Factories;

use App\Helpers\ImageHelper\ImageHelper;
use App\Models\Buyer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Model>
 */
class BuyerFactory extends Factory
{

    protected $model = Buyer::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $imageHelper = new ImageHelper();
        return [
            'user_id' => User::factory(),
            'profile_picture' => $imageHelper->storeAndResizeImage(
                $imageHelper->createDummyImageWithTextSizeAndPosition(250, 250, 'center', 'center', 'random', 'medium'),
                'store',
                250,
                250,
            ),
            'phone_number' => $this->faker->phoneNumber(),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Buyer $buyer) {
            if ($buyer->user && Role::where('name', 'buyer')->exists()) {
                $buyer->user->assignRole('buyer');
            }
        });
    }
}
