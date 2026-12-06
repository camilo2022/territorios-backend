<?php

namespace App\Http\Requests;

use App\Models\Report;
use App\Services\ReportEngine;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Columnas y filtros de un reporte dinámico: solo se aceptan los que el reporte declara. */
class GenerateReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // el permiso del reporte lo revisa el controlador
    }

    public function rules(): array
    {
        return [
            'fields' => ['nullable', 'array'],
            'fields.*' => ['string', 'max:60'],
            'filters' => ['nullable', 'array'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return ['fields.array' => 'Las columnas deben ser una lista.', 'filters.array' => 'Los filtros deben ser un objeto.'];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $report = Report::find($this->route('id'));
            if (! $report) {
                return;
            }
            $columns = ReportEngine::columns($report);
            foreach ((array) $this->input('fields', []) as $key) {
                if (! isset($columns[$key])) {
                    $v->errors()->add('fields', "La columna «{$key}» no existe en este reporte.");
                }
            }
            $filters = $report->settings['filters'] ?? [];
            foreach (array_keys((array) $this->input('filters', [])) as $key) {
                if (! isset($filters[$key])) {
                    $v->errors()->add('filters', "El filtro «{$key}» no existe en este reporte.");
                }
            }
        });
    }
}
