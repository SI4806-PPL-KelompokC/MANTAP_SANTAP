<?php

namespace App\Reports;

use App\Models\DonationClaim;
use App\Models\FoodListing;
use App\Models\Order;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

final readonly class AdminActivityFilter
{
    public const TIMEZONE = 'Asia/Jakarta';

    public function __construct(
        public ?string $startDate = null,
        public ?string $endDate = null,
        public string $type = 'all',
        public ?string $status = null,
    ) {}

    /** Only pass values validated by AdminDashboardFilterRequest. */
    public static function fromValidated(array $values): self
    {
        return new self(
            $values['start_date'] ?? null,
            $values['end_date'] ?? null,
            ($values['type'] ?? null) ?: 'all',
            $values['status'] ?? null,
        );
    }

    public static function types(): array
    {
        return ['all' => 'Semua jenis', 'orders' => 'Pesanan', 'claims' => 'Klaim Donasi', 'submissions' => 'Pengajuan Makanan'];
    }

    public static function statusesFor(string $type): array
    {
        return match ($type) {
            'orders' => array_intersect_key(Order::ORDER_STATUS_LABELS, array_flip(Order::ORDER_STATUSES)),
            'claims' => collect(DonationClaim::STATUSES)->mapWithKeys(fn ($status) => [$status => DonationClaim::statusMeta($status)['label']])->all(),
            'submissions' => array_intersect_key(['pending' => 'Menunggu Validasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'], array_flip(FoodListing::APPROVAL_STATUSES)),
            default => [],
        };
    }

    public function startUtc(): ?CarbonImmutable
    {
        return $this->startDate === null ? null : CarbonImmutable::createFromFormat('!Y-m-d', $this->startDate, self::TIMEZONE)->utc();
    }

    public function endUtc(): ?CarbonImmutable
    {
        return $this->endDate === null ? null : CarbonImmutable::createFromFormat('!Y-m-d', $this->endDate, self::TIMEZONE)->addDay()->utc();
    }

    public function applyPeriod(Builder $query, string $column): Builder
    {
        if ($this->startDate !== null && $this->endDate !== null) {
            // Bind UTC wall strings using the approved existing MySQL session convention.
            // Do not SET time_zone, convert columns, or apply a historical +/-7h correction.
            $query->where($column, '>=', $this->startUtc()->format('Y-m-d H:i:s'))
                ->where($column, '<', $this->endUtc()->format('Y-m-d H:i:s'));
        }

        return $query;
    }

    public function parameters(): array
    {
        return array_filter(['start_date' => $this->startDate, 'end_date' => $this->endDate,
            'type' => $this->type === 'all' ? null : $this->type, 'status' => $this->status], fn ($value) => $value !== null && $value !== '');
    }

    public function periodLabel(): string
    {
        return $this->startDate === null ? 'Seluruh periode.' : 'Periode: '.CarbonImmutable::parse($this->startDate)->format('d/m/Y').'–'.CarbonImmutable::parse($this->endDate)->format('d/m/Y').' WIB.';
    }
}
