<?php

namespace App\Http\Requests\NotificationType;

use App\Models\NotificationTypeRecipient;
use Illuminate\Validation\Rule;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Contracts\Validation\Validator;

class NotificationTypeUpdateRequest extends FormRequest
{
    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Error de validación.',
            'attributes' => $this->attributes(),
            'errors' => $validator->errors()
        ], 422));
    }

    public function authorize(): bool
    {
        return app(PermissionService::class)->authorize($this->user(), $this->permissions());
    }

    public function permissions(): array
    {
        return ['notification_types.update'];
    }

    public function rules(): array
    {
        return [
            'active' => ['sometimes', 'boolean'],
            'recipients' => ['nullable', 'array'],
            'recipients.*.type' => ['required', Rule::in(NotificationTypeRecipient::KINDS)],
            'recipients.*.id' => ['required', 'integer'],
        ];
    }

    public function attributes(): array
    {
        return ['recipients' => 'destinatarios'];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'array' => 'El campo :attribute debe ser una lista.',
            'date' => 'El campo :attribute debe ser una fecha.',
        ];
    }
}
