<?php

namespace Database\Factories;

use App\Models\Label;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\User;

/**
 * @extends Factory<Label>
 */
class LabelFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'easypost_shipment_id' => 'shp_'.fake()->uuid(),
            'from_address' => ['name' => 'Sender', 'street1' => '417 Montgomery Street', 'city' => 'San Francisco', 'state' => 'CA', 'zip' => '94104', 'country' => 'US'],
            'to_address' => ['name' => 'Receiver', 'street1' => '179 N Harbor Dr', 'city' => 'Redondo Beach', 'state' => 'CA', 'zip' => '90277', 'country' => 'US'],
            'parcel' => ['weight' => 10, 'length' => 9, 'width' => 6, 'height' => 2],
            'carrier' => 'USPS',
            'service' => 'GroundAdvantage',
            'rate' => 6.34,
            'currency' => 'USD',
            'tracking_code' => fake()->numerify('94001################'),
            'label_url' => 'https://example.com/label.png',
        ];
    }
}
