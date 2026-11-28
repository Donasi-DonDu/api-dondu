<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWithdrawalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'campaign_id' => ['required', 'integer', 'exists:campaigns,id'],
            'amount' => ['required', 'numeric', 'min:10000'],
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'max:50'],
            'bank_account_name' => ['required', 'string', 'max:150'],
            'purpose_note' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'campaign_id.required' => trans('withdrawal.campaign_id_required'),
            'campaign_id.exists' => trans('withdrawal.campaign_id_exists'),
            'amount.required' => trans('withdrawal.amount_required'),
            'amount.numeric' => trans('withdrawal.amount_numeric'),
            'amount.min' => trans('withdrawal.amount_min'),
            'bank_name.required' => trans('withdrawal.bank_name_required'),
            'bank_account_number.required' => trans('withdrawal.bank_account_number_required'),
            'bank_account_name.required' => trans('withdrawal.bank_account_name_required'),
            'purpose_note.required' => trans('withdrawal.purpose_note_required'),
            'purpose_note.min' => trans('withdrawal.purpose_note_min'),
        ];
    }
}
