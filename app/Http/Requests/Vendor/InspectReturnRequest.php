<?php

namespace App\Http\Requests\Vendor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class InspectReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('update', $this->route('returnRequest')->vendorOrder);
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'list', 'min:1'],
            'items.*' => ['required', 'array:return_item_id,batches'],
            'items.*.return_item_id' => ['required', 'integer', 'min:1', 'distinct'],
            'items.*.batches' => ['present', 'array', 'list'],
            'items.*.batches.*' => ['required', 'array:batch_id,qty'],
            'items.*.batches.*.batch_id' => ['required', 'integer', 'min:1'],
            'items.*.batches.*.qty' => ['required', 'integer', 'min:1'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            foreach ($validator->validated()['items'] as $index => $item) {
                $batchIds = array_column($item['batches'], 'batch_id');
                if (count($batchIds) !== count(array_unique($batchIds))) {
                    $validator->errors()->add("items.$index.batches", 'Mỗi lô chỉ được chọn một lần cho mỗi dòng hàng trả.');
                }
            }
        }];
    }

    public function restockPlan(): array
    {
        $plan = [];
        foreach ($this->validated('items') as $item) {
            $plan[(int) $item['return_item_id']] = [];
            foreach ($item['batches'] as $batch) {
                $plan[(int) $item['return_item_id']][(int) $batch['batch_id']] = (int) $batch['qty'];
            }
        }

        return $plan;
    }
}
