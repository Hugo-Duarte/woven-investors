<?php

declare(strict_types=1);

namespace App\Services;

use App\Http\Resources\InvestorResource;
use App\Models\Investor;
use Illuminate\Contracts\Pagination\CursorPaginator;
use League\Csv\EscapeFormula;
use League\Csv\Writer;

final class InvestorService
{
    public const array CSV_HEADER = ['investor_id', 'name', 'age', 'investments_count', 'total_investment_amount'];

    public function paginate(int $perPage): CursorPaginator
    {
        return Investor::query()->withInvestmentTotals()->orderBy('id')->cursorPaginate($perPage)->withQueryString();
    }

    public function writeCsv(string $path): void
    {
        $writer = Writer::from($path, 'w');
        $writer->addFormatter(new EscapeFormula);
        $writer->insertOne(self::CSV_HEADER);

        Investor::query()->withInvestmentTotals()->lazyById(1000)->each(
            fn (Investor $investor) => $writer->insertOne(
                collect(InvestorResource::make($investor)->resolve())->only(self::CSV_HEADER)->values()->all(),
            ),
        );
    }
}
