<?php

namespace App\interfaces;

interface ProductRepositoryInterface
{
    public function getAll(
        ?string $search,
        ?string $productCategoryId,
        ?string $storeId,
        ?int $limit,
        bool $execute,
        ?bool $random = false
    );

    public function getAllPaginated(
        ?string $search,
        ?string $productCategoryId,
        ?string $storeId,
        ?int $rowPerPage,
    );

    public function getById(
        string
        $id
    );

    public function getBySlug(
        string
        $slug
    );

    public function create(
        array
        $data
    );

    public function update(
        string $id,
        array $data
    );

    public function delete(
        string $id
    );
}
