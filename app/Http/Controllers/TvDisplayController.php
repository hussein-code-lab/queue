<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\Branches\GetBranchTvStateAction;
use App\Models\Branch;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TvDisplayController extends Controller
{
    /**
     * Display the branch TV screen after verifying the tv_access_token.
     */
    public function show(Request $request, Branch $branch, GetBranchTvStateAction $action): View
    {
        $providedToken = $this->resolveAndValidateToken($request, $branch);
        $tvState = $action->handle($branch);

        return view('tv.display', [
            'branch' => $branch,
            'tvState' => $tvState,
            'tvToken' => $providedToken,
        ]);
    }

    /**
     * Return the latest called ticket and last 4 called tickets as JSON for WebSocket reconnect sync.
     */
    public function state(Request $request, Branch $branch, GetBranchTvStateAction $action): JsonResponse
    {
        $this->resolveAndValidateToken($request, $branch);

        return response()->json($action->handle($branch)->toArray());
    }

    /**
     * Validate the provided token against the branch's tv_access_token in constant time.
     */
    private function resolveAndValidateToken(Request $request, Branch $branch): string
    {
        $providedToken = $request->string('token')->toString()
            ?: (string) $request->header('X-TV-Token', '');

        abort_unless(
            $providedToken !== '' && hash_equals($branch->tv_access_token, $providedToken),
            403,
            'رمز الوصول لشاشة العرض غير صالح.',
        );

        return $providedToken;
    }
}
