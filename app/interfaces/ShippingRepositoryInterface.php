<?php

namespace App\interfaces;

interface ShippingRepositoryInterface
{
    public function searchDestinations(
        string $search,
        int $limit = 10,
        int $offset = 0
    ): array;

    public function getProvinces(): array;

    public function getCities(int $provinceId): array;

    public function getDistricts(int $cityId): array;

    public function calculateDomesticCost(
        int|string $origin,
        int|string $destination,
        int $weight,
        string $courier,
        string $price = 'lowest'
    ): array;
}
