<?php

namespace App\interfaces;

interface ProductRepositoryInterface
{
    public function getAll(
        ?string $search,
        ?string $productCategoryId,
        ?int $limit,
        bool $execute,
        ?bool $random = false
    );

    public function getAllPaginated(
        ?string $search,
        ?string $productCategoryId,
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
