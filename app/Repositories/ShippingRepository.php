<?php

namespace App\Repositories;

use App\interfaces\ShippingRepositoryInterface;
use Exception;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class ShippingRepository implements ShippingRepositoryInterface
{
    public function searchDestinations(
        string $search,
        int $limit = 10,
        int $offset = 0
    ): array {
        $response = $this->client()->get($this->url('/destination/domestic-destination'), [
            'search' => $search,
            'limit' => $limit,
            'offset' => $offset,
        ]);

        return $this->extractData($response, 'Gagal mengambil data tujuan pengiriman');
    }

    public function getProvinces(): array
    {
        $response = $this->client()->get($this->url('/destination/province'));

        return $this->extractData($response, 'Gagal mengambil data provinsi');
    }

    public function getCities(int $provinceId): array
    {
        $response = $this->client()->get($this->url("/destination/city/{$provinceId}"));

        return $this->extractData($response, 'Gagal mengambil data kota/kabupaten');
    }

    public function getDistricts(int $cityId): array
    {
        $response = $this->client()->get($this->url("/destination/district/{$cityId}"));

        return $this->extractData($response, 'Gagal mengambil data kecamatan');
    }

    public function calculateDomesticCost(
        int|string $origin,
        int|string $destination,
        int $weight,
        string $courier,
        string $price = 'lowest'
    ): array {
        if ($weight < 1) {
            throw new Exception('Berat pengiriman minimal 1 gram');
        }

        $response = $this->client()
            ->asForm()
            ->post($this->url('/calculate/domestic-cost'), [
                'origin' => $origin,
                'destination' => $destination,
                'weight' => $weight,
                'courier' => strtolower($courier),
                'price' => $price,
            ]);

        return $this->extractData($response, 'Gagal menghitung ongkos kirim dari RajaOngkir');
    }

    private function client(): PendingRequest
    {
        $apiKey = (string) config('rajaongkir.api_key');

        if ($apiKey === '') {
            throw new Exception('API key RajaOngkir belum dikonfigurasi');
        }

        return Http::withHeaders([
            'key' => $apiKey,
        ])->timeout(15);
    }

    private function url(string $path): string
    {
        return rtrim((string) config('rajaongkir.base_url'), '/') . $path;
    }

    private function extractData(Response $response, string $fallbackMessage): array
    {
        if (!$response->successful()) {
            $apiMessage = $response->json('meta.message');
            $detail = $apiMessage ?: $response->body();

            throw new Exception("{$fallbackMessage}. Status: {$response->status()}. Detail: {$detail}");
        }

        return $response->json('data') ?? [];
    }
}
