<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shortlink;
use App\Models\User;
use App\Rules\NotReservedPath;
use App\Support\LinkMetadata;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class LinkCreateController extends Controller
{
    private const GUEST_LINK_DAYS = 30;

    /**
     * Create a shortlink. Serves both the authenticated "create link" page and
     * the public landing-page form; guests get a basic link with no owner,
     * custom short code or metadata.
     */
    public function index(Request $request)
    {
        $user = $request->user() ?? Auth::guard('sanctum')->user();

        $validated = $request->validate($this->rules($user));

        $metadatas = $user ? LinkMetadata::normalize($validated['metadatas'] ?? []) : [];

        try {
            $shortlink = DB::transaction(function () use ($user, $validated, $metadatas) {
                $shortCode = ($user ? ($validated['custom_short_code'] ?? null) : null)
                    ?? $this->generateUniqueShortCode();

                $shortlink = Shortlink::create([
                    'title' => $user ? ($validated['title'] ?? null) : null,
                    'user_id' => $user?->id,
                    'short_code' => $shortCode,
                    'target_url' => $validated['target_url'],
                    'short_url' => config('app.url') . '/' . $shortCode,
                    'hash' => $this->generateUniqueHash(),
                    'is_active' => true,
                    'is_premium' => (bool) $user?->subscribed(),
                    // Guest links are temporary; links in an account don't expire.
                    'expires_at' => $user ? null : now()->addDays(self::GUEST_LINK_DAYS),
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

    private function rules(?User $user): array
    {
        $rules = [
            'target_url' => ['required', 'url', 'max:2048'],
        ];

        if ($user) {
            $rules += [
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

        return $rules;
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
