<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerAddress extends Model
{
    protected $fillable = ['user_id', 'label', 'name', 'phone', 'country', 'region', 'emirate', 'city', 'postcode', 'address_line', 'building', 'is_default'];

    /** "Dubai" / "California, United States": the emirate or state/region, and the country when needed. */
    public function regionName(?string $locale = null): string
    {
        return \App\Support\Countries::place($this->country, $this->emirate, $this->region, $locale);
    }

    protected $attributes = [
        'label' => null,
        'building' => null,
        'is_default' => true,
    ];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public const MAX_PER_CUSTOMER = 10;

    /** Same place, ignoring spacing and capitals — used to avoid saving duplicates at checkout. */
    public function matches(array $data): bool
    {
        $norm = fn ($v) => mb_strtolower(preg_replace('/\s+/', ' ', trim((string) $v)));

        return strtoupper((string) ($this->country ?: 'AE')) === strtoupper((string) ($data['country'] ?? 'AE'))
            && $norm($this->region) === $norm($data['region'] ?? null)
            && $this->emirate === ($data['emirate'] ?? null)
            && $norm($this->city) === $norm($data['city'] ?? '')
            && $norm($this->address_line) === $norm($data['address_line'] ?? '')
            && $norm($this->building) === $norm($data['building'] ?? '');
    }

    /** Make this the only default address of its customer. */
    public function makeDefault(): void
    {
        static::query()->where('user_id', $this->user_id)->whereKeyNot($this->id)->update(['is_default' => false]);
        $this->forceFill(['is_default' => true])->save();
    }

    /** Data the checkout form's address picker needs. */
    public function toCheckoutArray(): array
    {
        return $this->only(['id', 'label', 'name', 'phone', 'country', 'region', 'emirate', 'city', 'postcode', 'address_line', 'building']);
    }
}
