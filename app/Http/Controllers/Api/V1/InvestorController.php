<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexInvestorsRequest;
use App\Http\Resources\InvestorResource;
use App\Services\InvestorService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class InvestorController extends Controller
{
    public function __construct(
        private readonly InvestorService $investors,
    ) {}

    public function index(IndexInvestorsRequest $request): AnonymousResourceCollection|StreamedResponse
    {
        if ($request->wantsCsv()) {
            return response()->streamDownload(
                fn () => $this->investors->writeCsv('php://output'),
                'investors.csv',
                ['Content-Type' => 'text/csv; charset=utf-8'],
            );
        }

        return InvestorResource::collection($this->investors->paginate($request->perPage()));
    }
}
