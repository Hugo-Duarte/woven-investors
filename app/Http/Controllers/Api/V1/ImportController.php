<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreImportRequest;
use App\Http\Resources\ImportResource;
use App\Jobs\ProcessInvestorImport;
use App\Models\Import;
use App\Services\Import\InvestorImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Context;
use Symfony\Component\HttpFoundation\Response;

final class ImportController extends Controller
{
    public function __construct(
        private readonly InvestorImportService $imports,
    ) {}

    public function store(StoreImportRequest $request): JsonResponse
    {
        $import = $this->imports->create($request->file('file'));

        Context::add('import_id', $import->id);

        ProcessInvestorImport::dispatch($import);

        return ImportResource::make($import->refresh())
            ->response()
            ->setStatusCode(Response::HTTP_ACCEPTED)
            ->header('Location', route('imports.show', $import));
    }

    public function show(Import $import): ImportResource
    {
        return ImportResource::make($import);
    }
}
