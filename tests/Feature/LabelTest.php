<?php

namespace Tests\Feature;

use App\Models\Label;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Illuminate\Http\Client\ConnectionException;


class LabelTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        $address = fn (string $name) => [
            'name' => $name,
            'street1' => '417 Montgomery Street',
            'street2' => '',
            'city' => 'San Francisco',
            'state' => 'CA',
            'zip' => '94104',
            'phone' => '',
        ];

        return array_replace_recursive([
            'from' => $address('Sender'),
            'to' => $address('Receiver'),
            'parcel' => ['weight' => 10, 'length' => 9, 'width' => 6, 'height' => 2],
        ], $overrides);
    }

    private function fakeEasyPost(): void
    {
        Http::fake([
            'api.easypost.com/v2/shipments/shp_123/buy' => Http::response([
                'id' => 'shp_123',
                'tracking_code' => 'TRK123',
                'postage_label' => ['label_url' => 'https://example.com/label.png'],
            ]),
            'api.easypost.com/v2/shipments' => Http::response([
                'id' => 'shp_123',
                'rates' => [
                    ['id' => 'rate_1', 'carrier' => 'USPS', 'service' => 'Priority', 'rate' => '9.50', 'currency' => 'USD'],
                    ['id' => 'rate_2', 'carrier' => 'USPS', 'service' => 'GroundAdvantage', 'rate' => '6.34', 'currency' => 'USD'],
                    ['id' => 'rate_3', 'carrier' => 'UPS', 'service' => 'Ground', 'rate' => '3.00', 'currency' => 'USD'],
                ],
            ]),
        ]);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/labels')->assertRedirect('/login');
    }

    public function test_it_buys_the_cheapest_usps_rate_and_stores_the_label(): void
    {
        $this->fakeEasyPost();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/labels', $this->payload([
            'from' => ['country' => 'CA'], // must be ignored, country is forced to US
        ]));

        $label = Label::first();
        $response->assertRedirect(route('labels.show', $label));

        $this->assertSame($user->id, $label->user_id);
        $this->assertSame('GroundAdvantage', $label->service);
        $this->assertSame('TRK123', $label->tracking_code);
        $this->assertSame('US', $label->from_address['country']);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/shp_123/buy')
            && $request['rate']['id'] === 'rate_2');
    }

    public function test_it_rejects_non_us_addresses_and_does_not_call_easypost(): void
    {
        Http::fake();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/labels', $this->payload(['to' => ['state' => 'ON', 'zip' => 'M5V 2T6']]))
            ->assertSessionHasErrors(['to.state', 'to.zip']);

        Http::assertNothingSent();
        $this->assertDatabaseCount('labels', 0);
    }

    public function test_it_does_not_store_a_label_when_easypost_fails(): void
    {
        Http::fake([
            'api.easypost.com/*' => Http::response(['error' => ['message' => 'Address not found']], 422),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/labels', $this->payload())
            ->assertSessionHasErrors('easypost');

        $this->assertDatabaseCount('labels', 0);
    }

    public function test_users_only_see_their_own_labels(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        Label::factory()->count(2)->for($owner)->create();
        $otherLabel = Label::factory()->for($other)->create();

        $this->actingAs($other)->get('/labels')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Labels/Index')
                ->has('labels.data', 1));

        $this->actingAs($other)->get(route('labels.show', $otherLabel))->assertOk();
    }

    public function test_a_user_cannot_view_someone_elses_label(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $label = Label::factory()->for($owner)->create();

        $this->actingAs($intruder)->get(route('labels.show', $label))->assertNotFound();
    }

    public static function invalidPayloads(): array
    {
        return [
            'missing from street' => [['from' => ['street1' => '']], 'from.street1'],
            'missing destination city' => [['to' => ['city' => '']], 'to.city'],
            'invalid state' => [['to' => ['state' => 'XX']], 'to.state'],
            'short zip' => [['from' => ['zip' => '123']], 'from.zip'],
            'zero weight' => [['parcel' => ['weight' => 0]], 'parcel.weight'],
            'weight over limit' => [['parcel' => ['weight' => 2000]], 'parcel.weight'],
            'negative length' => [['parcel' => ['length' => -1]], 'parcel.length'],
            'non numeric width' => [['parcel' => ['width' => 'abc']], 'parcel.width'],
        ];
    }

    #[DataProvider('invalidPayloads')]
    public function test_it_rejects_invalid_input(array $overrides, string $errorKey): void
    {
        Http::fake();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/labels', $this->payload($overrides))
            ->assertSessionHasErrors($errorKey);

        Http::assertNothingSent();
        $this->assertDatabaseCount('labels', 0);
    }

    public function test_it_handles_an_easypost_connection_failure(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $user = User::factory()->create();

        $this->actingAs($user)->post('/labels', $this->payload())->assertSessionHasErrors('easypost');

        $this->assertDatabaseCount('labels', 0);
    }

    public function test_it_fails_when_no_usps_rates_are_available(): void
    {
        Http::fake([
            'api.easypost.com/v2/shipments' => Http::response([
                'id' => 'shp_123',
                'rates' => [['id' => 'rate_3', 'carrier' => 'UPS', 'service' => 'Ground', 'rate' => '3.00', 'currency' => 'USD']],
            ]),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->post('/labels', $this->payload())->assertSessionHasErrors('easypost');

        Http::assertSentCount(1); // the purchase was never attempted
        $this->assertDatabaseCount('labels', 0);
    }

    public function test_guests_cannot_create_or_view_labels(): void
    {
        $label = Label::factory()->create();

        $this->post('/labels', $this->payload())->assertRedirect('/login');
        $this->get(route('labels.show', $label))->assertRedirect('/login');
    }
}