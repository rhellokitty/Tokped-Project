<?php

namespace App\interfaces;

interface ProductReviewRepositoryInterface
{
    public function getAll(
        ?string $search,
        ?string $productId,
        ?int $limit,
        bool $execute
    );

    public function getById(string $id);

    public function create(array $data);
}
