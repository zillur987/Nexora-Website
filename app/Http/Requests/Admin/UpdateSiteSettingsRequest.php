<?php

namespace App\Http\Requests\Admin;

use App\Services\Cms\SiteSettingService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSiteSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return app(SiteSettingService::class)->rulesFor((string) $this->route('group'));
    }
}
