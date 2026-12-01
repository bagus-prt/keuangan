<?php

namespace App\Http\Requests\Admin;

use App\Enums\ApprovalStage;
use App\Reports\PaymentReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->name === 'Administrator Sistem';
    }

    public function rules(): array
    {
        $type = $this->input('type', 'requests');
        $fields = is_string($type) ? (PaymentReport::TYPES[$type][3] ?? []) : [];
        $isCustom = $this->input('period') === 'custom';

        $rules = [
            'type' => ['sometimes', 'string', Rule::in(array_keys(PaymentReport::TYPES))],
            'period' => ['sometimes', 'string', Rule::in(['today', 'month', 'previous', '3months', '6months', 'year', 'custom'])],
            'start' => [Rule::excludeIf(! $isCustom), 'required', 'date_format:Y-m-d'],
            'end' => [Rule::excludeIf(! $isCustom), 'required', 'date_format:Y-m-d', 'after_or_equal:start'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];

        $filterRules = [
            'region' => ['integer', Rule::exists('regions', 'id')],
            'project' => ['integer', Rule::exists('projects', 'id')],
            'request_type' => ['integer', Rule::exists('request_types', 'id')],
            'pm' => ['integer', Rule::exists('users', 'id')->where(
                fn ($query) => $query->whereIn('role_id', DB::table('roles')->select('id')->where('name', 'PM')),
            )],
            'status' => [Rule::in(array_keys(PaymentReport::STATUSES))],
            'stage' => [Rule::enum(ApprovalStage::class)],
            'reviewer' => ['integer', Rule::exists('users', 'id')],
            'decision' => [Rule::in(array_keys(PaymentReport::DECISIONS))],
            'group' => [Rule::in(['day', 'month', 'year'])],
        ];

        foreach ($fields as $field) {
            $rules[$field] = ['nullable', ...$filterRules[$field]];
        }

        return $rules;
    }

    public function filters(): array
    {
        $filters = array_filter($this->safe()->except('page'), static fn ($value) => $value !== null);

        return $filters + ['type' => 'requests', 'period' => 'month', 'group' => 'month'];
    }
}
