<?php

namespace App\Modules\Promotions\Services;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Collection;

class BannerManagementService
{
    /**
     * @return Collection<int, Banner>
     */
    public function active(): Collection
    {
        return Banner::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * @return Collection<int, Banner>
     */
    public function all(): Collection
    {
        return Banner::query()->orderBy('sort_order')->get();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Banner
    {
        return Banner::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Banner $banner, array $data): Banner
    {
        $banner->update($data);

        return $banner;
    }

    public function delete(Banner $banner): void
    {
        $banner->delete();
    }
}
