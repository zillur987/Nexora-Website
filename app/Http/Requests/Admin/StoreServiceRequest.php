<?php

namespace App\Http\Requests\Admin;

class StoreServiceRequest extends BaseServiceRequest
{
    protected function ignoreId(): ?int
    {
        return null;
    }
}
