<?php

declare(strict_types=1);

namespace App\Http\Requests\Tickets;

use App\Enums\TicketStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTicketStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in(['serving', 'completed', 'skipped', 'cancelled', 'recall']),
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
            'status.required' => 'يرجى تحديد الحالة الجديدة للتذكرة.',
            'status.in' => 'الحالة المحددة غير صالحة.',
        ];
    }

    /**
     * Determine whether the requested operation is a ticket recall.
     */
    public function isRecall(): bool
    {
        return $this->validated('status') === 'recall';
    }

    /**
     * Resolve the target TicketStatus enum case for non-recall transitions.
     */
    public function targetStatus(): TicketStatus
    {
        if ($this->isRecall()) {
            return TicketStatus::Called;
        }

        return TicketStatus::from((string) $this->validated('status'));
    }
}
