<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class StoreDealRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'importer_id' => ['required', 'integer', 'exists:importers,id'],
            'exporter_id' => ['required', 'integer', 'exists:exporters,id'],
            'amount_cny_fen' => ['required', 'integer', 'min:1', 'max:100000000000'],
        ];
    }
}
