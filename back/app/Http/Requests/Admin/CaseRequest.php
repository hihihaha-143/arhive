<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $caseId = $this->route('case')?->id;
        $caseNumber = (string) $this->input('case_number');
        $volumeNo = (int) $this->input('volume_no', 1);

        return [
            'case_number' => ['required', 'string', 'max:64'],
            'volume_no' => [
                'required', 'integer', 'min:1', 'max:9999',
                Rule::unique('cases', 'volume_no')
                    ->where('case_number', $caseNumber)
                    ->whereNull('deleted_at')
                    ->ignore($caseId),
            ],
            'employee_fio' => ['required', 'string', 'max:255'],
            'employee_address' => ['nullable', 'string', 'max:255'],
            'employee_birth_date' => ['nullable', 'date'],
            'employee_position' => ['nullable', 'string', 'max:255'],
            'box_id' => ['nullable', 'integer', 'exists:boxes,id'],
            'archived_at' => ['required', 'date'],
            'retention_years' => ['nullable', 'integer', 'min:1', 'max:100', 'required_unless:is_permanent,1'],
            'is_permanent' => ['boolean'],
            'retention_basis' => ['nullable', 'string', 'max:255'],
            'pages_count' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'status' => ['required', Rule::in(array_keys(\App\Models\ArchiveCase::STATUSES))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'case_number.required' => 'Укажите номер дела.',
            'volume_no.unique' => 'У этого дела уже есть том с таким номером.',
            'employee_fio.required' => 'Укажите ФИО сотрудника.',
            'archived_at.required' => 'Укажите дату архивации.',
            'retention_years.required_unless' => 'Укажите срок хранения или отметьте «постоянно».',
            'retention_years.min' => 'Срок хранения должен быть больше нуля.',
            'pages_count.min' => 'Количество страниц не может быть отрицательным.',
            'box_id.exists' => 'Такой коробки нет.',
        ];
    }
}
