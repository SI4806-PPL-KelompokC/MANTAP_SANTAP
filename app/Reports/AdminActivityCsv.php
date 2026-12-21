<?php

namespace App\Reports;

use App\Queries\AdminActivityReport;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use RuntimeException;
use Throwable;

class AdminActivityCsv
{
    public const HEADER = ['Tanggal/Waktu (WIB)', 'Jenis', 'Referensi', 'Vendor', 'Status'];

    private const BATCH_SIZE = 500;

    public function __construct(private readonly AdminActivityReport $report) {}

    /** Caller owns the temporary resource and must close it after sending the response.
     * @return resource
     */
    public function prepare(AdminActivityFilter $filter)
    {
        $file = tmpfile();
        if ($file === false) {
            throw new RuntimeException('Cannot create temporary report.');
        }

        try {
            if (fwrite($file, "\xEF\xBB\xBF") !== 3) {
                throw new RuntimeException('Cannot write CSV encoding marker.');
            }
            $this->writeRow($file, self::HEADER);
            $base = $this->report->query($filter);
            // Use the existing connection/isolation; never change session timezone or global configuration.
            $base->getConnection()->transaction(function () use ($base, $file): void {
                $last = null;
                do {
                    $query = clone $base;
                    if ($last !== null) {
                        $this->after($query, $last);
                    }
                    $rows = $query->limit(self::BATCH_SIZE)->get();
                    foreach ($rows as $row) {
                        $this->writeRow($file, $this->columns($row));
                    }
                    $last = $rows->last();
                } while ($rows->count() === self::BATCH_SIZE);
            });
            if (! fflush($file) || ! rewind($file)) {
                throw new RuntimeException('Cannot finish temporary report.');
            }

            return $file;
        } catch (Throwable $exception) {
            fclose($file);
            throw $exception;
        }
    }

    /** Continue the existing total order without OFFSET, including nullable legacy timestamps. */
    private function after(Builder $query, object $last): void
    {
        $tie = static function (Builder $query) use ($last): void {
            $query->where('activity_type', '>', $last->activity_type)
                ->orWhere(function (Builder $query) use ($last): void {
                    $query->where('activity_type', $last->activity_type)->where('id', '<', $last->id);
                });
        };
        if ($last->event_at === null) {
            $query->whereNull('event_at')->where($tie);
        } else {
            $query->where(function (Builder $query) use ($last, $tie): void {
                $query->where('event_at', '<', $last->event_at)->orWhereNull('event_at')
                    ->orWhere(function (Builder $query) use ($last, $tie): void {
                        $query->where('event_at', $last->event_at)->where($tie);
                    });
            });
        }
    }

    private function columns(object $row): array
    {
        return [
            $row->event_at === null ? 'Tidak tercatat' : CarbonImmutable::parse($row->event_at, 'UTC')->setTimezone(AdminActivityFilter::TIMEZONE)->format('d/m/Y H:i:s'),
            AdminActivityFilter::types()[$row->activity_type],
            match ($row->activity_type) {
                'claims' => '#CLAIM-'.str_pad($row->reference, 5, '0', STR_PAD_LEFT),
                'submissions' => 'Pengajuan #'.$row->reference,
                default => $row->reference,
            },
            $row->vendor_name,
            AdminActivityFilter::statusesFor($row->activity_type)[$row->activity_status] ?? $row->activity_status,
        ];
    }

    /** Quote CSV syntax separately from spreadsheet formula protection, for every text column. */
    private function writeRow($file, array $columns): void
    {
        $columns = array_map(static function ($value): string {
            $value = (string) $value;

            // Include leading whitespace, Unicode separators and control/format characters.
            return preg_match('/^[\p{Z}\p{C}\s]*[=+\-@]/u', $value) === 1 ? "'".$value : $value;
        }, $columns);
        if (fputcsv($file, $columns, ',', '"', '', "\r\n") === false) {
            throw new RuntimeException('Cannot write CSV row.');
        }
    }
}
