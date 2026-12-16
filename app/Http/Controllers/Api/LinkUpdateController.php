<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shortlink;
use App\Rules\NotReservedPath;
use App\Support\LinkMetadata;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class LinkUpdateController extends Controller
{
    public function update(Request $request)
    {
        $request->validate(['id' => ['required', 'string']]);

        $shortlink = Shortlink::ownedBy($request->user())
            ->where('id', $request->input('id'))
            ->first();

        if (! $shortlink) {
            return response()->json(['error' => 'Shortlink not found'], 404);
        }

        $validated = $request->validate($this->rules($request, $shortlink));

        $metadatas = $request->has('metadatas')
            ? LinkMetadata::normalize($validated['metadatas'] ?? [])
            : null;

        try {
            DB::transaction(function () use ($request, $shortlink, $validated, $metadatas) {
                $shortlink->update([
                    'short_code' => $validated['short_code'],
                    'target_url' => $validated['target_url'],
                    'short_url' => config('app.url') . '/' . $validated['short_code'],
                ]);

                // Replace the metadata only when the client sent it. Inside the
                // transaction, a failed insert no longer wipes the old rows.
                if ($metadatas !== null) {
                    $shortlink->metadatas()->delete();

                    foreach ($metadatas as $key => $value) {
                        $shortlink->metadatas()->create([
                            'user_id' => $request->user()->id,
                            'meta_key' => $key,
                            'meta_value' => $value,
                        ]);
                    }
                }

                $shortlink->update(['final_url' => $shortlink->destinationUrl()]);
            });

            return response()->json([
                'shortlink' => $shortlink->fresh()->toArray(),
                'metadatas' => $shortlink->metadatas()->get()->toArray(),
            ]);
        } catch (Exception $e) {
            Log::error('Unexpected error occurred while updating shortlink: ' . $e->getMessage());

            return response()->json(['error' => 'Failed to update shortlink.'], 500);
        }
    }

    private function rules(Request $request, Shortlink $shortlink): array
    {
        $shortCodeChanged = $request->input('short_code') !== $shortlink->short_code;

        return [
            'short_code' => [
                'required',
                'string',
                'min:3',
                'max:64',
                'alpha_dash:ascii',
                Rule::unique('shortlinks', 'short_code')->ignore($shortlink->id),
                // Existing links keep their code even if it has since become reserved.
                ...($shortCodeChanged ? [new NotReservedPath()] : []),
            ],
            'target_url' => ['required', 'url', 'max:2048'],
        ] + LinkMetadata::rules();
    }
}
