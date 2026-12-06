<?php

namespace App\Http\Requests\Vendor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class DecideReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('returnRequest')->vendorOrder);
    }

    public function rules(): array
    {
        return ['approve' => ['required', 'boolean']];
    }
}
