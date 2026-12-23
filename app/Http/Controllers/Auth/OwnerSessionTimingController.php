<?php

namespace App\Http\Controllers\Auth;

use App\Support\OwnerSessionTiming;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class OwnerSessionTimingController
{
    public function status(Request $request): JsonResponse
    {
        return response()->json($this->validSnapshot($request));
    }

    public function extend(Request $request): JsonResponse
    {
        $this->validSnapshot($request);
        OwnerSessionTiming::renew($request->session());

        return $this->status($request);
    }

    /**
     * @return array{expires_at: int, remaining_seconds: int, warning_seconds: int}
     */
    private function validSnapshot(Request $request): array
    {
        // Laravel 13 also accepts a trusted request origin. Require the page's
        // token here so an old tab cannot act on a newer login on the same origin.
        $token = $request->header('X-CSRF-TOKEN');
        abort_unless(is_string($token) && hash_equals($request->session()->token(), $token), 419, 'Sign in again to continue.');

        $snapshot = OwnerSessionTiming::snapshot($request->session());
        abort_if($snapshot === null, 401, 'Sign in again to continue.');

        return $snapshot;
    }
}
