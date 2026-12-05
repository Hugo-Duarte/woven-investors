<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ImportErrorResource;
use App\Models\Import;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

final class ImportErrorController extends Controller
{
    public function index(Import $import): AnonymousResourceCollection
    {
        return ImportErrorResource::collection(
            $import->errors()->orderBy('line')->orderBy('id')->cursorPaginate(100),
        );
    }
}
