<?php

namespace App\Http\Resources\Api\V1;

use App\Services\CommunityPricingService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class RunningEventResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     */
    public function toArray(Request $request): array
    {
        $heroImg = $this->getHeroImageUrl();

        $categories = [];
        $pricing = app(CommunityPricingService::class);
        if ($this->relationLoaded('categories')) {
            foreach ($this->categories as $cat) {
                if ($cat->is_active === false) {
                    continue;
                }
                $price = $pricing->getCategoryPrice($cat);
                $activePrice = $price['type'] === 'regular' && $cat->price_regular === null
                    ? null : $price['price'];
                $categories[] = [
                    'id' => $cat->id,
                    'name' => $cat->name,
                    'distance' => $cat->distance_km ?? $cat->name,
                    'price' => $cat->price_regular ?? $cat->price,
                    'active_price' => $activePrice,
                    'early_bird_price' => $cat->price_early ?? $cat->early_bird_price,
                    'slot_quota' => $cat->quota,
                ];
            }
        }

        $link = trim((string) $this->external_registration_link);
        $external = filter_var($link, FILTER_VALIDATE_URL) && Str::startsWith($link, ['https://', 'http://']);
        $mode = $external ? 'external' : ($this->event_kind === 'managed' && $categories ? 'internal' : 'info');
        $state = match (true) {
            ($this->registration_close_at ?? $this->start_at)?->isPast() === true => 'closed',
            $this->registration_open_at?->isFuture() === true => 'soon',
            $mode === 'external' => 'external',
            $mode === 'internal' => 'open',
            default => 'info',
        };
        $type = $this->relationLoaded('raceType') ? strtolower((string) $this->raceType?->slug) : '';
        $prices = array_filter(array_column($categories, 'active_price'), 'is_numeric');

        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'timezone' => config('app.timezone'),
            'local_date' => $this->start_at?->toDateString(),
            'registration_mode' => $mode,
            'registration_state' => $state,
            'price_from' => $prices && $mode === 'internal' ? min($prices) : null,
            'terrain' => match (true) {
                str_contains($type, 'trail') => 'Trail',
                str_contains($type, 'road') => 'Jalan',
                default => null,
            },
            'facilities' => array_values(array_filter((array) $this->facilities, 'is_string')),
            'race_pack' => $this->rpc_location_address ?: $this->rpc_location_name,
            'short_description' => $this->short_description,
            'start_at' => optional($this->start_at)->toISOString(),
            'end_at' => optional($this->end_at)->toISOString(),
            'formatted_date' => optional($this->start_at)->translatedFormat('d M Y') ?: null,
            'city_name' => optional($this->city)->name ?: ($this->location_name ?: 'Indonesia'),
            'location_name' => $this->location_name,
            'location_address' => $this->location_address,
            'latitude' => $this->location_lat,
            'longitude' => $this->location_lng,
            'image' => $heroImg,
            'is_featured' => (bool) $this->is_featured,
            'status' => $this->status,
            'registration_open_at' => optional($this->registration_open_at)->toISOString(),
            'registration_close_at' => optional($this->registration_close_at)->toISOString(),
            'organizer_name' => $this->organizer_name ?: 'RuangLari',
            'external_registration_link' => $external ? $link : null,
            'web_url' => $this->slug ? route('events.show', $this->slug) : null,
            'categories' => $categories,
            'created_at' => optional($this->created_at)->toISOString(),
        ];
    }

    private function getHeroImageUrl(): ?string
    {
        $img = $this->hero_image_url ?: $this->hero_image;
        if (! $img) {
            return asset('ruanglari.webp');
        }
        if (Str::startsWith($img, ['http://', 'https://'])) {
            return $img;
        }

        return asset('storage/' . ltrim($img, '/'));
    }
}
