<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

class LinkMetadata
{
    /**
     * Validation rules for a "metadatas" array of {meta_key, meta_value} rows.
     */
    public static function rules(): array
    {
        return [
            'metadatas' => ['nullable', 'array', 'max:50'],
            'metadatas.*.meta_key' => ['nullable', 'string', 'max:255'],
            'metadatas.*.meta_value' => ['nullable', 'string', 'max:2048'],
        ];
    }

    /**
     * Drop incomplete rows (e.g. untouched UTM fields) and reject duplicate keys.
     *
     * @return array<string, string> meta_key => meta_value
     */
    public static function normalize(array $metadatas): array
    {
        $result = [];

        foreach ($metadatas as $meta) {
            $key = trim((string) ($meta['meta_key'] ?? ''));
            $value = (string) ($meta['meta_value'] ?? '');

            if ($key === '' || $value === '') {
                continue;
            }

            if (array_key_exists($key, $result)) {
                throw ValidationException::withMessages([
                    'metadatas' => "The parameter \"{$key}\" is listed more than once.",
                ]);
            }

            $result[$key] = $value;
        }

        return $result;
    }
}
