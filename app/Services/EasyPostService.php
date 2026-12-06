<?php

namespace App\Services;

use App\Exceptions\EasyPostException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EasyPostService
{
    private const BASE_URL = 'https://api.easypost.com/v2';

    public function createUspsLabel(array $from, array $to, array $parcel): array
    {
        $shipment = $this->createShipment($from, $to, $parcel);
        $rate = $this->cheapestUspsRate($shipment['rates'] ?? []);
        $bought = $this->buyRate($shipment['id'], $rate['id']);

        $labelUrl = $bought['postage_label']['label_url'] ?? null;

        if (! $labelUrl) {
            throw new EasyPostException('EasyPost did not return a label URL.');
        }

        return [
            'easypost_shipment_id' => $bought['id'],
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

        return $this->handle($response);
    }

    private function cheapestUspsRate(array $rates): array
    {
        $rate = collect($rates)
            ->where('carrier', 'USPS')
            ->sortBy(fn (array $r) => (float) $r['rate'])
            ->first();

        if (! $rate) {
            throw new EasyPostException('No USPS rates available for this shipment.');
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
            throw new EasyPostException('EasyPost API key is not configured.');
        }

        return Http::baseUrl(self::BASE_URL)
            ->withBasicAuth($key, '')
            ->acceptJson()
            ->asJson()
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

        return $response->json();
    }
}