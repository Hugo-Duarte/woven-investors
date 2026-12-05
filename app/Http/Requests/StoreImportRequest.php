<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\Import\CsvReader;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class StoreImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:csv', 'mimes:csv,txt', 'max:'.config('imports.max_upload_kb')],
        ];
    }

    public function after(CsvReader $reader): array
    {
        return [
            function (Validator $validator) use ($reader): void {
                if ($validator->errors()->has('file')) {
                    return;
                }

                $error = $reader->structureError($this->file('file')->getRealPath());

                if ($error !== null) {
                    $validator->errors()->add('file', $error);
                }
            },
        ];
    }
}
