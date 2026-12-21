@php
    $inputValue = fn ($name, $fallback) => is_string(old($name)) ? old($name) : $fallback;
    $selectedType = $inputValue('type', $activityFilter->type);
    $selectedStatus = $inputValue('status', $activityFilter->status);
    $retryUrl = route('dashboard', $activityFilter->parameters());
@endphp
<section class="mb-4" aria-labelledby="admin-activity-heading" dusk="admin-activity">
    <h2 class="h5 fw-bold" id="admin-activity-heading">Ringkasan aktivitas</h2>
    <form method="GET" action="{{ route('dashboard') }}" class="card mb-3" dusk="admin-activity-filter">
        <div class="card-body row g-3 align-items-end">
            @foreach(['start_date' => 'Tanggal Mulai', 'end_date' => 'Tanggal Akhir'] as $field => $label)
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="activity-{{ $field }}" class="form-label">{{ $label }} (WIB)</label>
                    <input type="date" id="activity-{{ $field }}" name="{{ $field }}" value="{{ $inputValue($field, $field === 'start_date' ? $activityFilter->startDate : $activityFilter->endDate) }}"
                        class="form-control @error($field) is-invalid @enderror" dusk="activity-{{ $field }}"
                        @error($field) aria-invalid="true" aria-describedby="activity-{{ $field }}-error" @enderror>
                    @error($field) <div class="invalid-feedback" id="activity-{{ $field }}-error">{{ $message }}</div> @enderror
                </div>
            @endforeach
            <div class="col-12 col-sm-6 col-lg-3">
                <label for="activity-type" class="form-label">Jenis Aktivitas</label>
                <select id="activity-type" name="type" class="form-select @error('type') is-invalid @enderror" dusk="activity-type"
                    @error('type') aria-invalid="true" aria-describedby="activity-type-error" @enderror>
                    @foreach(\App\Reports\AdminActivityFilter::types() as $type => $label)
                        <option value="{{ $type }}" @selected($selectedType === $type)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('type') <div class="invalid-feedback" id="activity-type-error">{{ $message }}</div> @enderror
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <label for="activity-status" class="form-label">Status Aktivitas</label>
                <select id="activity-status" name="status" class="form-select @error('status') is-invalid @enderror" dusk="activity-status"
                    @disabled($selectedType === 'all') @error('status') aria-invalid="true" aria-describedby="activity-status-error" @enderror>
                    <option value="">Semua status</option>
                    @foreach(['orders', 'claims', 'submissions'] as $statusType)
                        @foreach(\App\Reports\AdminActivityFilter::statusesFor($statusType) as $status => $label)
                            <option value="{{ $status }}" data-type="{{ $statusType }}" @selected($selectedType === $statusType && $selectedStatus === $status)
                                @disabled($selectedType !== $statusType) @if($selectedType !== $statusType) hidden @endif>{{ $label }}</option>
                        @endforeach
                    @endforeach
                </select>
                @error('status') <div class="invalid-feedback" id="activity-status-error">{{ $message }}</div> @enderror
            </div>
            <div class="col-12 d-flex flex-wrap gap-2">
                <button type="submit" class="btn btn-primary" dusk="activity-apply">Terapkan Filter</button>
                <a href="{{ route('dashboard') }}" class="btn btn-secondary" dusk="activity-reset">Reset Filter</a>
            </div>
            <p class="small text-secondary mb-0">Isi kedua tanggal atau kosongkan keduanya. Pilih jenis tertentu untuk menyaring status.</p>
        </div>
    </form>
    <p class="small text-secondary mb-1" dusk="activity-period">{{ $activityFilter->periodLabel() }}</p>
    <p class="small text-secondary">Kartu mengikuti periode saja; jenis dan status berlaku pada daftar laporan. Total mencakup semua status, termasuk dibatalkan. Angka menunjukkan jumlah catatan, bukan transaksi berhasil atau jumlah porsi.</p>
    @if($adminActivity === null)
        <div class="alert alert-danger" role="alert" dusk="admin-activity-error">
            Ringkasan aktivitas gagal dimuat. Silakan coba lagi.
            <a class="alert-link" href="{{ $retryUrl }}">Coba lagi</a>
        </div>
    @else
        <div class="row g-3" dusk="admin-activity-metrics">
            @foreach(['orders' => 'Total Pesanan', 'claims' => 'Total Klaim Donasi', 'pending' => 'Pengajuan Menunggu Validasi', 'listings' => 'Total Makanan Terdaftar'] as $key => $label)
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="card dashboard-stat h-100"><div class="card-body">
                        <h3 class="small text-secondary mb-2">{{ $label }}</h3>
                        <p class="h3 fw-bold mb-0" dusk="dashboard-count-{{ $key }}">{{ $adminActivity[$key] }}</p>
                    </div></div>
                </div>
            @endforeach
        </div>
        @if($adminActivity['orders'] === 0 && $adminActivity['claims'] === 0 && $adminActivity['listings'] === 0)
            <p class="text-secondary mt-3 mb-0" dusk="admin-activity-empty">{{ $activityFilter->startDate === null ? 'Belum ada aktivitas pesanan, klaim donasi, atau makanan terdaftar.' : 'Belum ada aktivitas pesanan, klaim donasi, atau makanan terdaftar pada periode ini.' }}</p>
        @endif
    @endif
</section>
<section class="card mb-4" aria-labelledby="admin-report-heading" dusk="admin-report">
    <div class="card-body">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <h2 class="h5 fw-bold mb-0" id="admin-report-heading">Laporan Aktivitas</h2>
            <a class="btn btn-primary" href="{{ route('admin.reports.export', $activityFilter->parameters()) }}" dusk="activity-export">Export CSV</a>
        </div>
        <p class="small text-secondary">CSV mencakup seluruh catatan sesuai filter yang sudah diterapkan, termasuk halaman lainnya.</p>
        <p class="small text-secondary" dusk="activity-report-scope">
            {{ \App\Reports\AdminActivityFilter::types()[$activityFilter->type] }} · {{ \App\Reports\AdminActivityFilter::statusesFor($activityFilter->type)[$activityFilter->status] ?? 'Semua status' }}.
            Status yang ditampilkan adalah status saat ini. Satu baris mewakili satu catatan pesanan, klaim, atau pengajuan.
        </p>
        @if($activityRows === null)
            <div class="alert alert-danger" role="alert" dusk="activity-report-error">Laporan aktivitas gagal dimuat. <a class="alert-link" href="{{ $retryUrl }}">Coba lagi</a></div>
        @elseif($activityRows->total() === 0)
            <p class="text-secondary" dusk="activity-report-empty">Tidak ada aktivitas yang sesuai dengan filter.</p>
        @else
            <p class="small text-secondary" dusk="activity-report-total">{{ $activityRows->total() }} catatan sesuai filter.</p>
            <div class="table-responsive">
                <table class="table align-middle" dusk="activity-report-table">
                    <caption class="visually-hidden">Daftar aktivitas sesuai filter, waktu dalam WIB</caption>
                    <thead><tr><th scope="col">Tanggal/Waktu WIB</th><th scope="col">Jenis</th><th scope="col">Referensi</th><th scope="col">Vendor</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                    @foreach($activityRows as $row)
                        <tr dusk="report-row-{{ $row->activity_type }}-{{ $row->id }}">
                            <td>{{ $row->event_at === null ? 'Tidak tercatat' : \Carbon\CarbonImmutable::parse($row->event_at, 'UTC')->setTimezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}</td>
                            <td>{{ \App\Reports\AdminActivityFilter::types()[$row->activity_type] }}</td>
                            <td>{{ match ($row->activity_type) { 'claims' => '#CLAIM-'.str_pad($row->reference, 5, '0', STR_PAD_LEFT), 'submissions' => 'Pengajuan #'.$row->reference, default => $row->reference } }}</td>
                            <td class="text-break">{{ $row->vendor_name }}</td>
                            <td>{{ \App\Reports\AdminActivityFilter::statusesFor($row->activity_type)[$row->activity_status] ?? $row->activity_status }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            @if($activityRows->hasPages())
                <div dusk="activity-pagination">{{ $activityRows->links('pagination::bootstrap-5') }}</div>
            @endif
        @endif
    </div>
</section>
<script>
    (() => {
        const form = document.querySelector('[dusk="admin-activity-filter"]');
        const type = form.querySelector('[name="type"]');
        const status = form.querySelector('[name="status"]');
        type.addEventListener('change', () => {
            status.value = '';
            status.disabled = type.value === 'all';
            for (const option of status.querySelectorAll('[data-type]')) {
                option.hidden = option.dataset.type !== type.value;
                option.disabled = option.hidden;
            }
        });
    })();
</script>
