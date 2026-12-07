<?php

namespace App\Services;

use App\Models\PolicySetting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class PolicyService
{
    public function get(string $key, mixed $default = null, ?CarbonInterface $asOf = null): mixed
    {
        $date = ($asOf ?? now())->toDateString();

        $setting = PolicySetting::query()
            ->where('key', $key)
            ->where('is_active', true)
            ->whereDate('effective_date', '<=', $date)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->first();

        if (! $setting) {
            return $default;
        }

        return $setting->unwrappedValue();
    }

    public function getFloat(string $key, float $default = 0.0, ?CarbonInterface $asOf = null): float
    {
        return (float) $this->get($key, $default, $asOf);
    }

    public function getInt(string $key, int $default = 0, ?CarbonInterface $asOf = null): int
    {
        return (int) $this->get($key, $default, $asOf);
    }

    public function getBool(string $key, bool $default = false, ?CarbonInterface $asOf = null): bool
    {
        return (bool) $this->get($key, $default, $asOf);
    }

    /**
     * @param  array<string|int, mixed>  $default
     * @return array<string|int, mixed>
     */
    public function getArray(string $key, array $default = [], ?CarbonInterface $asOf = null): array
    {
        $val = $this->get($key, $default, $asOf);

        return is_array($val) ? $val : $default;
    }

    public function set(
        string $key,
        mixed $value,
        CarbonInterface|string $effectiveDate,
        string $group = 'general',
        ?string $label = null,
        ?string $boardResolutionNo = null,
        ?string $description = null,
        ?User $actor = null,
    ): PolicySetting {
        $dateString = $effectiveDate instanceof CarbonInterface
            ? $effectiveDate->toDateString()
            : $effectiveDate;

        $previous = PolicySetting::query()
            ->where('key', $key)
            ->where('is_active', true)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->first();

        $wrapped = is_array($value) && ! array_is_list($value) && array_key_exists('value', $value)
            ? $value
            : ['value' => $value];

        $setting = PolicySetting::query()
            ->where('key', $key)
            ->whereDate('effective_date', $dateString)
            ->first();

        $payload = [
            'group' => $group,
            'key' => $key,
            'effective_date' => $dateString,
            'label' => $label ?? $previous?->label ?? $key,
            'value_json' => $wrapped,
            'board_resolution_no' => $boardResolutionNo,
            'description' => $description ?? $previous?->description,
            'is_active' => true,
            'created_by' => $actor?->id,
        ];

        if ($setting) {
            $setting->update($payload);
        } else {
            $setting = PolicySetting::query()->create($payload);
        }

        AuditLogger::record(
            action: 'policy_setting.updated',
            actor: $actor,
            auditable: $setting,
            oldValues: $previous ? [
                'value_json' => $previous->value_json,
                'effective_date' => $previous->effective_date?->toDateString(),
                'board_resolution_no' => $previous->board_resolution_no,
            ] : null,
            newValues: [
                'value_json' => $setting->value_json,
                'effective_date' => $dateString,
                'board_resolution_no' => $boardResolutionNo,
            ],
        );

        return $setting;
    }

    /**
     * @return Collection<string, PolicySetting>
     */
    public function allActive(?CarbonInterface $asOf = null): Collection
    {
        $date = ($asOf ?? now())->toDateString();

        return PolicySetting::query()
            ->where('is_active', true)
            ->whereDate('effective_date', '<=', $date)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->get()
            ->unique('key')
            ->keyBy('key');
    }

    /**
     * @return array<string, mixed>
     */
    public function organizationHeader(): array
    {
        return [
            'name' => (string) $this->get('org.name', 'San Agustin DAVSUR Agriculture Cooperative'),
            'short_name' => (string) $this->get('org.short_name', 'SADACO'),
            'legacy_alias' => (string) $this->get('org.legacy_alias', 'San Agustin Farmers Cooperative (SAFCO)'),
            'cda_reg_no' => (string) $this->get('org.cda_reg_no', '9520-11018448'),
            'cda_amendment_no' => (string) $this->get('org.cda_amendment_no', '9520-11018448-1'),
            'office_address' => (string) $this->get('org.office_address', 'SADACO Office/Warehouse, Purok 5 (District 5), San Agustin, Digos City 8002, Davao del Sur'),
            'area_of_operation' => (string) $this->get('org.area_of_operation', 'Davao del Sur'),
        ];
    }
}
