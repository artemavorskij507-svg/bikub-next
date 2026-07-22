<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Rewards\CustomerRewardsReadModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Authenticated, customer-owned, read-only rewards endpoint. */
final class AccountRewardsApiController extends Controller
{
    public function index(Request $request, CustomerRewardsReadModel $readModel): JsonResponse
    {
        return response()->json(['data' => $readModel->forUser($request->user())]);
    }
}
