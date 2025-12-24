<?php

namespace App\interfaces;

interface ProductImageRepositoryInterface
{

    public function create(
        array
        $data
    );

    public function delete(
        string
        $id
    );
}
