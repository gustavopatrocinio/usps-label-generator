<?php

namespace App\Services;

use App\Exceptions\EasyPostException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class EasyPostService
{
    private const BASE_URL = 'https://api.easypost.com/v2';

    public function createUspsLabel(array $from, array $to, array $parcel): array
    {
        $shipment = $this->createShipment($from, $to, $parcel);
        $rate = $this->cheapestUspsRate($shipment);
        $bought = $this->buyRate($shipment['id'], $rate['id']);

        // Trace of the paid shipment, in case saving it fails afterwards.
        Log::info('EasyPost label purchased', ['shipment_id' => $shipment['id']]);

        $labelUrl = $bought['postage_label']['label_url'] ?? null;

        if (! $labelUrl) {
            throw new EasyPostException('EasyPost did not return a label URL.');
        }

        return [
            'easypost_shipment_id' => $shipment['id'],
            'carrier' => $rate['carrier'],
            'service' => $rate['service'],
            'rate' => $rate['rate'],
            'currency' => $rate['currency'],
            'tracking_code' => $bought['tracking_code'] ?? null,
            'label_url' => $labelUrl,
        ];
    }

    private function createShipment(array $from, array $to, array $parcel): array
    {
        $response = $this->client()->post('/shipments', [
            'shipment' => [
                'from_address' => $from,
                'to_address' => $to,
                'parcel' => $parcel,
            ],
        ]);

        $shipment = $this->handle($response);

        if (empty($shipment['id'])) {
            throw new EasyPostException('Unexpected response from EasyPost.');
        }

        return $shipment;
    }

    private function cheapestUspsRate(array $shipment): array
    {
        $rate = collect($shipment['rates'] ?? [])
            ->where('carrier', 'USPS')
            ->sortBy(fn (array $r) => (float) $r['rate'])
            ->first();

        if (! $rate) {
            $detail = $shipment['messages'][0]['message'] ?? null;

            Log::warning('EasyPost returned no USPS rates', [
                'shipment_id' => $shipment['id'],
                'detail' => $detail,
            ]);

            throw new EasyPostException(trim('No USPS rates available for this shipment. '.$detail));
        }

        return $rate;
    }

    private function buyRate(string $shipmentId, string $rateId): array
    {
        $response = $this->client()->post("/shipments/{$shipmentId}/buy", [
            'rate' => ['id' => $rateId],
        ]);

        return $this->handle($response);
    }

    private function client(): PendingRequest
    {
        $key = config('services.easypost.api_key');

        if (! $key) {
            // Configuration problem, not a user-facing error: let it surface as a 500.
            throw new RuntimeException('EasyPost API key is not configured.');
        }

        return Http::baseUrl(self::BASE_URL)
            ->withBasicAuth($key, '')
            ->acceptJson()
            ->asJson()
            ->connectTimeout(10)
            ->timeout(30);
    }

    private function handle(Response $response): array
    {
        if ($response->failed()) {
            $message = $response->json('error.message') ?? 'EasyPost request failed.';

            Log::warning('EasyPost request failed', [
                'status' => $response->status(),
                'message' => $message,
            ]);

            throw new EasyPostException(is_string($message) ? $message : 'EasyPost request failed.');
        }

        $json = $response->json();

        if (! is_array($json)) {
            throw new EasyPostException('Unexpected response from EasyPost.');
        }

        return $json;
    }
}
