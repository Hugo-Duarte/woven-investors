<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Dto\InvestorRowDto;
use App\Dto\RowErrorDto;
use App\Enums\ImportStatus;
use App\Models\Import;
use App\Models\ImportError;
use App\Models\Investment;
use App\Models\Investor;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class InvestorImportService
{
    public function __construct(
        private readonly CsvReader $reader,
        private readonly InvestorRowParser $parser,
    ) {}

    public function create(UploadedFile $file): Import
    {
        return Import::create([
            'original_filename' => $file->getClientOriginalName(),
            'path' => $file->store('imports'),
        ]);
    }

    public function process(Import $import): void
    {
        $startedAt = CarbonImmutable::now();

        $import->errors()->delete();
        $import->update([
            'status' => ImportStatus::Processing,
            'rows_total' => 0,
            'rows_imported' => 0,
            'rows_rejected' => 0,
            'started_at' => $startedAt,
            'finished_at' => null,
        ]);

        Log::info('Investor import started', ['file' => $import->original_filename]);

        $seen = collect();

        $this->reader->rows(Storage::path($import->path))
            ->chunk(config('imports.chunk_size'))
            ->each(fn (Enumerable $records) => $this->processChunk($import, $records, $seen));

        $import->update([
            'status' => $import->rows_rejected > 0 ? ImportStatus::CompletedWithErrors : ImportStatus::Completed,
            'finished_at' => CarbonImmutable::now(),
        ]);

        Log::info('Investor import finished', [
            'rows_total' => $import->rows_total,
            'rows_imported' => $import->rows_imported,
            'rows_rejected' => $import->rows_rejected,
            'duration_ms' => (int) $startedAt->diffInMilliseconds(CarbonImmutable::now()),
        ]);
    }

    public function fail(Import $import, ?Throwable $exception): void
    {
        $import->update([
            'status' => ImportStatus::Failed,
            'finished_at' => CarbonImmutable::now(),
        ]);

        Log::error('Investor import failed', ['exception' => $exception?->getMessage()]);
    }

    private function processChunk(Import $import, Enumerable $records, Collection $seen): void
    {
        $rows = collect();
        $errors = collect();

        $records->each(function (array $record, int $line) use ($rows, $errors, $seen): void {
            $result = $this->parser->parse($record, $line);

            if ($result instanceof RowErrorDto) {
                $errors->push($result);

                return;
            }

            $key = $result->externalId.'|'.$result->investmentDate->toDateString();

            if ($seen->has($key)) {
                $errors->push(new RowErrorDto(
                    line: $line,
                    externalId: (string) $result->externalId,
                    reason: "Duplicate investor_id and investment_date; first seen on line {$seen->get($key)}.",
                ));

                return;
            }

            $seen->put($key, $line);
            $rows->push($result);
        });

        DB::transaction(function () use ($import, $records, $rows, $errors): void {
            $this->upsertInvestors($rows);
            $this->upsertInvestments($import, $rows);
            $this->recordErrors($import, $errors);

            $import->incrementEach([
                'rows_total' => $records->count(),
                'rows_imported' => $rows->count(),
                'rows_rejected' => $errors->count(),
            ]);
        });
    }

    private function upsertInvestors(Collection $rows): void
    {
        if ($rows->isEmpty()) {
            return;
        }

        $latest = $rows->groupBy('externalId')
            ->map(fn (Collection $investorRows): InvestorRowDto => $investorRows->sortByDesc(
                fn (InvestorRowDto $row): string => $row->investmentDate->toDateString(),
            )->first());

        $storedDates = Investor::query()
            ->whereIn('external_id', $latest->keys())
            ->pluck('details_as_of', 'external_id')
            ->map(fn (CarbonImmutable $date): string => $date->toDateString());

        $investors = $latest
            ->reject(fn (InvestorRowDto $row, int $externalId): bool => $storedDates->get($externalId, '') > $row->investmentDate->toDateString())
            ->map(fn (InvestorRowDto $row): array => [
                'external_id' => $row->externalId,
                'name' => $row->name,
                'age' => $row->age,
                'details_as_of' => $row->investmentDate->toDateString(),
            ])
            ->values();

        Investor::upsert($investors->all(), ['external_id'], ['name', 'age', 'details_as_of']);
    }

    private function upsertInvestments(Import $import, Collection $rows): void
    {
        if ($rows->isEmpty()) {
            return;
        }

        $investorIds = Investor::query()
            ->whereIn('external_id', $rows->pluck('externalId')->unique())
            ->pluck('id', 'external_id');

        $investments = $rows->map(fn (InvestorRowDto $row): array => [
            'investor_id' => $investorIds->get($row->externalId),
            'import_id' => $import->id,
            'amount' => $row->amount,
            'investment_date' => $row->investmentDate->toDateString(),
        ]);

        Investment::upsert($investments->all(), ['investor_id', 'investment_date'], ['amount', 'import_id']);
    }

    private function recordErrors(Import $import, Collection $errors): void
    {
        if ($errors->isEmpty()) {
            return;
        }

        ImportError::fillAndInsert($errors->map(fn (RowErrorDto $error): array => [
            'import_id' => $import->id,
            'line' => $error->line,
            'external_id' => $error->externalId,
            'reason' => $error->reason,
        ])->all());
    }
}
