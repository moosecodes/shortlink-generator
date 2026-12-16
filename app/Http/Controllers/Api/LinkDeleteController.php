<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Shortlink;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LinkDeleteController extends Controller
{
    public function index(Request $request, $id)
    {
        try {
            $shortlink = $this->findShortlinkById($request, $id);
            $shortlink->delete();

            return response()->json(['message' => 'Shortlink deleted successfully']);
        } catch (ModelNotFoundException $e) {
            return response()->json(['error' => 'Shortlink not found'], 404);
        } catch (Exception $e) {
            Log::error('Unexpected error occurred while deleting shortlink: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to delete shortlink.'], 500);
        }
    }

    private function findShortlinkById(Request $request, $shortCode)
    {
        return Shortlink::ownedBy($request->user())
            ->where('short_code', $shortCode)
            ->firstOrFail();
    }
}
