<?php

declare(strict_types=1);

namespace App\Services\Import;

use Illuminate\Support\LazyCollection;
use League\Csv\Exception as CsvException;
use League\Csv\Reader;

final class CsvReader
{
    public const array HEADER = ['investor_id', 'name', 'age', 'investment_amount', 'investment_date'];

    public function structureError(string $path): ?string
    {
        try {
            $reader = $this->open($path);

            if ($reader->getHeader() !== self::HEADER) {
                return 'The file must have the header: '.collect(self::HEADER)->implode(',').'.';
            }

            if ($reader->first() === []) {
                return 'The file must contain at least one data row.';
            }
        } catch (CsvException) {
            return 'The file must have the header: '.collect(self::HEADER)->implode(',').'.';
        }

        return null;
    }

    /**
     * Keys are the 1-based line numbers in the file, so rejected rows can be traced back.
     */
    public function rows(string $path): LazyCollection
    {
        return LazyCollection::make(function () use ($path) {
            foreach ($this->open($path)->getRecords() as $offset => $record) {
                yield $offset + 1 => $record;
            }
        });
    }

    private function open(string $path): Reader
    {
        $reader = Reader::from($path, 'r');
        $reader->setHeaderOffset(0);

        return $reader;
    }
}
