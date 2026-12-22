<?php

namespace App\Http\Controllers;

use App\Helpers\ResponseHelper;
use App\Http\Requests\ShippingCostRequest;
use App\Http\Requests\ShippingDestinationRequest;
use App\interfaces\ShippingRepositoryInterface;
use Exception;

class ShippingController extends Controller
{
    private const DEFAULT_COURIERS = 'jne:sicepat:ide:sap:jnt:ninja:tiki:lion:anteraja:pos';

    private ShippingRepositoryInterface $shippingRepository;

    public function __construct(ShippingRepositoryInterface $shippingRepository)
    {
        $this->shippingRepository = $shippingRepository;
    }

    public function searchDestinations(ShippingDestinationRequest $request)
    {
        $validated = $request->validated();

        try {
            $destinations = $this->shippingRepository->searchDestinations(
                $validated['search'],
                (int) ($validated['limit'] ?? 10),
                (int) ($validated['offset'] ?? 0)
            );

            return ResponseHelper::jsonResponse(true, 'Data Lokasi Pengiriman Berhasil Diambil', $destinations, 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    public function getProvinces()
    {
        try {
            $provinces = $this->shippingRepository->getProvinces();

            return ResponseHelper::jsonResponse(true, 'Data Provinsi Berhasil Diambil', $provinces, 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    public function getCities(int $provinceId)
    {
        try {
            $cities = $this->shippingRepository->getCities($provinceId);

            return ResponseHelper::jsonResponse(true, 'Data Kota/Kabupaten Berhasil Diambil', $cities, 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    public function getDistricts(int $cityId)
    {
        try {
            $districts = $this->shippingRepository->getDistricts($cityId);

            return ResponseHelper::jsonResponse(true, 'Data Kecamatan Berhasil Diambil', $districts, 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }

    public function calculateCost(ShippingCostRequest $request)
    {
        $validated = $request->validated();

        try {
            $costs = $this->shippingRepository->calculateDomesticCost(
                $validated['origin'],
                $validated['destination'],
                (int) $validated['weight'],
                $validated['courier'] ?? self::DEFAULT_COURIERS,
                $validated['price'] ?? 'lowest'
            );

            return ResponseHelper::jsonResponse(true, 'Data Ongkos Kirim Berhasil Diambil', $costs, 200);
        } catch (Exception $e) {
            return ResponseHelper::jsonResponse(false, $e->getMessage(), null, 500);
        }
    }
}
