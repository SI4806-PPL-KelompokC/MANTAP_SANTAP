<?php

namespace App\Http\Requests;

use App\Reports\AdminActivityFilter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminDashboardFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        // /dashboard remains available to every authenticated role. Only Admin validates/uses reporting filters.
        return $this->user() !== null;
    }

    public function validationData(): array
    {
        return $this->query->all();
    }

    public function rules(): array
    {
        if ($this->user()->role !== 'admin') {
            return [];
        }
        $type = $this->query('type', 'all');

        return [
            'start_date' => ['bail', 'nullable', 'required_with:end_date', 'string', 'date_format:Y-m-d'],
            'end_date' => ['bail', 'nullable', 'required_with:start_date', 'string', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'type' => ['nullable', 'string', Rule::in(array_keys(AdminActivityFilter::types()))],
            'status' => ['nullable', 'string', Rule::in(array_keys(AdminActivityFilter::statusesFor(is_string($type) ? $type : '')))],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'start_date.required_with' => 'Tanggal Mulai dan Tanggal Akhir wajib diisi berpasangan.',
            'end_date.required_with' => 'Tanggal Mulai dan Tanggal Akhir wajib diisi berpasangan.',
            'start_date.date_format' => 'Tanggal Mulai harus berupa tanggal valid dengan format YYYY-MM-DD.',
            'end_date.date_format' => 'Tanggal Akhir harus berupa tanggal valid dengan format YYYY-MM-DD.',
            'end_date.after_or_equal' => 'Tanggal Akhir tidak boleh sebelum Tanggal Mulai.',
            'type.in' => 'Jenis aktivitas tidak valid.',
            'status.in' => 'Status tidak sesuai dengan jenis aktivitas. Pilih jenis tertentu sebelum memilih status.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        // Avoid redirecting back to an invalid GET URL; old input and errors are flashed normally.
        return route('dashboard');
    }
}
