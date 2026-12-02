<?php

declare(strict_types=1);

namespace App\Http\Requests\Tickets;

use App\DTOs\Tickets\IssueTicketData;
use App\Models\Branch;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize input fields prior to validation.
     */
    protected function prepareForValidation(): void
    {
        $rawPhone = $this->input('customer_phone');

        if (is_string($rawPhone)) {
            $normalizedPhone = preg_replace('/[\s\-\(\)]+/', '', trim($rawPhone)) ?? '';
            $this->merge([
                'customer_phone' => $normalizedPhone !== '' ? $normalizedPhone : null,
            ]);
        }

        $rawName = $this->input('customer_name');

        if (is_string($rawName)) {
            $trimmedName = trim($rawName);
            $this->merge([
                'customer_name' => $trimmedName !== '' ? $trimmedName : null,
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Branch|null $branch */
        $branch = $this->route('branch');

        return [
            'service_id' => [
                'required',
                'integer',
                Rule::exists('services', 'id')->where(static function (Builder $query) use ($branch): void {
                    $query->where('branch_id', $branch?->id ?? 0)
                        ->where('is_active', true);
                }),
            ],
            'customer_name' => [
                'nullable',
                'string',
                'max:100',
            ],
            'customer_phone' => [
                'nullable',
                'string',
                'max:20',
                'regex:/^\+?[0-9]{7,15}$/',
            ],
        ];
    }

    /**
     * Get custom validation error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'service_id.required' => 'يرجى اختيار الخدمة المطلوبة.',
            'service_id.exists' => 'الخدمة المختارة غير متاحة أو غير نشطة في هذا الفرع.',
            'customer_name.max' => 'يجب ألا يتجاوز اسم العميل 100 حرف.',
            'customer_phone.regex' => 'يرجى إدخال رقم هاتف صحيح.',
        ];
    }

    /**
     * Map validated customer inputs to a readonly IssueTicketData DTO.
     */
    public function toDto(): IssueTicketData
    {
        /** @var array{customer_name?: string|null, customer_phone?: string|null} $safe */
        $safe = $this->safe()->only(['customer_name', 'customer_phone']);

        return IssueTicketData::fromArray($safe);
    }
}
