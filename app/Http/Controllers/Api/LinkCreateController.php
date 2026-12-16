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
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LinkCreateController extends Controller
{
    /**
     * Create a shortlink for the signed-in user. The route requires a signed-in
     * user with a verified email address (routes/api.php); there are no guest links.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate($this->rules());

        $metadatas = LinkMetadata::normalize($validated['metadatas'] ?? []);

        try {
            $shortlink = DB::transaction(function () use ($user, $validated, $metadatas) {
                $shortCode = ($validated['custom_short_code'] ?? null) ?? $this->generateUniqueShortCode();

                $shortlink = Shortlink::create([
                    'title' => $validated['title'] ?? null,
                    'user_id' => $user->id,
                    'short_code' => $shortCode,
                    'target_url' => $validated['target_url'],
                    'short_url' => config('app.url') . '/' . $shortCode,
                    'hash' => $this->generateUniqueHash(),
                    'is_active' => true,
                    'is_premium' => (bool) $user->subscribed(),
                    'expires_at' => null,
                ]);

                foreach ($metadatas as $key => $value) {
                    $shortlink->metadatas()->create([
                        'user_id' => $user->id,
                        'meta_key' => $key,
                        'meta_value' => $value,
                    ]);
                }

                $shortlink->update(['final_url' => $shortlink->destinationUrl()]);

                return $shortlink;
            });

            return response()->json($shortlink, 201);
        } catch (Exception $e) {
            Log::error('Unexpected error occurred while creating shortlink: ' . $e->getMessage());

            return response()->json(['error' => 'Failed to create shortlink.'], 500);
        }
    }

    private function rules(): array
    {
        return [
            'target_url' => ['required', 'url', 'max:2048'],
            'title' => ['nullable', 'string', 'max:255'],
            'custom_short_code' => [
                'nullable',
                'string',
                'min:3',
                'max:64',
                'alpha_dash:ascii',
                Rule::unique('shortlinks', 'short_code'),
                new NotReservedPath(),
            ],
        ] + LinkMetadata::rules();
    }

    private function generateUniqueShortCode(): string
    {
        do {
            $code = Str::lower(Str::random(8));
        } while (
            Shortlink::where('short_code', $code)->exists()
            || in_array($code, NotReservedPath::reservedPaths(), true)
        );

        return $code;
    }

    private function generateUniqueHash(): string
    {
        do {
            $hash = substr(hash_hmac('sha256', Str::uuid()->toString(), config('app.key')), 0, 16);
        } while (Shortlink::where('hash', $hash)->exists());

        return $hash;
    }
}
