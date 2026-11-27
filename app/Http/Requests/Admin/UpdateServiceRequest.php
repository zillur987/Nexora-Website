<?php

namespace App\Http\Requests\Admin;

class UpdateServiceRequest extends BaseServiceRequest
{
    protected function ignoreId(): ?int
    {
        return $this->route('service')?->id;
    }
}
