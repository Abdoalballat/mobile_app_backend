<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** بيخدم الإنشاء (POST) والتعديل (PUT/PATCH). */
class SaveFieldRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $req = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'area_id'        => [$req, 'integer', 'exists:areas,id'],
            'name'           => [$req, 'string', 'max:150'],
            'description'    => ['nullable', 'string', 'max:2000'],
            'address'        => [$req, 'string', 'max:255'],
            'latitude'       => [$req, 'numeric', 'between:-90,90'],
            'longitude'      => [$req, 'numeric', 'between:-180,180'],
            'price_per_hour' => [$req, 'integer', 'min:100'],            // بالقروش
            'slot_minutes'   => ['sometimes', 'integer', 'in:30,60,90,120'],
            'status'         => ['sometimes', 'in:active,inactive'],

            'working_hours'                   => [$req, 'array', 'min:1', 'max:7'],
            'working_hours.*.day_of_week'     => ['required', 'integer', 'between:0,6', 'distinct'],
            'working_hours.*.open_time'       => ['required', 'date_format:H:i'],
            'working_hours.*.close_time'      => ['required', 'date_format:H:i'],
        ];
    }
}
