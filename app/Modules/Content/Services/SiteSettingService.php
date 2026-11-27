<?php

namespace App\Modules\Content\Services;

use App\Models\SiteSetting;
use Illuminate\Support\Collection;

class SiteSettingService
{
    public function get(string $key, ?string $default = null): ?string
    {
        return SiteSetting::where('key', $key)->value('value') ?? $default;
    }

    /**
     * @return Collection<string, string>
     */
    public function publicSettings(): Collection
    {
        return SiteSetting::where('is_public', true)->pluck('value', 'key');
    }

    /**
     * @return Collection<string, string>
     */
    public function allSettings(): Collection
    {
        return SiteSetting::query()->pluck('value', 'key');
    }

    /**
     * @param  array<string, string>  $values
     */
    public function updateMany(array $values): Collection
    {
        foreach ($values as $key => $value) {
            SiteSetting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        return $this->allSettings();
    }
}
