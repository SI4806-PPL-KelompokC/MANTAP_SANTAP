<?php

namespace App\Http\Requests;

class AdminReportExportRequest extends AdminDashboardFilterRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['page']);

        return $rules;
    }
}
