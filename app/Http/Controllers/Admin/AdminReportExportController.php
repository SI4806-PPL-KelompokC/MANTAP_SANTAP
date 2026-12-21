<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminReportExportRequest;
use App\Reports\AdminActivityCsv;
use App\Reports\AdminActivityFilter;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AdminReportExportController extends Controller
{
    public function __invoke(AdminReportExportRequest $request, AdminActivityCsv $csv): StreamedResponse|RedirectResponse
    {
        $filter = AdminActivityFilter::fromValidated($request->validated());
        try {
            $file = $csv->prepare($filter);
        } catch (Throwable $exception) {
            report($exception);

            return redirect()->route('dashboard', $filter->parameters())
                ->with('error', 'Ekspor laporan gagal. Silakan coba lagi melalui tombol Export CSV.');
        }

        $filename = 'santap-laporan-aktivitas-'.CarbonImmutable::now(AdminActivityFilter::TIMEZONE)->format('Y-m-d').'.csv';

        return response()->streamDownload(static function () use ($file): void {
            try {
                fpassthru($file);
            } finally {
                fclose($file);
            }
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }
}
