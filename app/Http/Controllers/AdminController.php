<?php

namespace App\Http\Controllers;

use App\Enums\ReportPriority;
use App\Enums\ReportStatus;
use App\Http\Controllers\Concerns\ServesPrivateFiles;
use App\Http\Requests\Reports\AdminReportFilterRequest;
use App\Http\Requests\Reports\BulkReportActionRequest;
use App\Http\Requests\Reports\UpdateReportStatusRequest;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ReportStatusChanged;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminController extends Controller
{
    use ServesPrivateFiles;

    private const MONTHLY_DISPLAY_CAP = 50;

    public function index(AdminReportFilterRequest $request): View
    {
        $filters = $request->validated();
        $today = today();

        $stats = [
            'total_records' => Report::count(),
            'new_this_month' => Report::whereMonth('created_at', $today->month)->whereYear('created_at', $today->year)->count(),
            'in_progress' => Report::whereIn('status', ReportStatus::openValues())->count(),
            'completed' => Report::where('status', ReportStatus::Resolved->value)->count(),
            'cancelled_by_user' => Report::where('status', ReportStatus::Cancelled->value)->where('cancelled_by_resident', true)->count(),
            'needs_attention' => Report::needsAttention()->count(),
        ];

        $pendingAccounts = User::pendingApproval()->latest()->get();
        $stats['pending_accounts'] = $pendingAccounts->count();

        $monthlyCounts = $this->monthlyCounts();

        $reports = Report::with(['user', 'updates'])
            ->when($request->boolean('trashed'), fn ($query) => $query->onlyTrashed())
            ->filtered($filters)
            ->sorted($filters['sort'] ?? null)
            ->paginate(10)
            ->withQueryString();

        $needsAttention = Report::needsAttention()
            ->with('user')
            ->latest('created_at')
            ->limit(5)
            ->get();

        return view('admin.index', compact('stats', 'monthlyCounts', 'reports', 'filters', 'needsAttention', 'pendingAccounts'));
    }

    public function export(AdminReportFilterRequest $request): StreamedResponse
    {
        $filters = $request->validated();
        $query = Report::with(['user', 'updates'])
            ->filtered($filters)
            ->sorted($filters['sort'] ?? null)
            ->reorder('id');

        $filename = 'bayanalert-report-archive-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, [
                'Reference', 'Report type', 'Category', 'Specific complaint', 'Additional details',
                'Status', 'Priority', 'Resident', 'Resident email', 'Barangay', 'Municipality',
                'Purok / Sitio', 'Landmark', 'Filed at', 'Last status update at', 'Cancellation source',
            ]);

            $query->chunk(500, function ($reports) use ($stream) {
                foreach ($reports as $report) {
                    $lastUpdate = $report->updates->first();
                    $row = [
                        $report->reference_code,
                        $report->type_label,
                        $report->category,
                        $report->subject,
                        $report->description,
                        $report->status_label,
                        $report->priority->label(),
                        $report->user?->name,
                        $report->user?->email,
                        $report->barangay,
                        $report->municipality,
                        $report->purok,
                        $report->landmark,
                        $report->created_at?->format('Y-m-d H:i:s'),
                        $lastUpdate?->created_at?->format('Y-m-d H:i:s'),
                        $report->status === ReportStatus::Cancelled
                            ? ($report->cancelled_by_resident ? 'Resident' : 'Staff')
                            : '',
                    ];

                    fputcsv($stream, array_map(fn ($value) => $this->safeCsvValue($value), $row));
                }
            });

            fclose($stream);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function updateStatus(UpdateReportStatusRequest $request, Report $report): RedirectResponse
    {
        $validated = $request->validated();
        $oldStatus = $report->status;
        $oldPriority = $report->priority;
        $status = ReportStatus::from($validated['status']);
        $priority = ReportPriority::from($validated['priority']);
        $changed = $oldStatus !== $status || $oldPriority !== $priority;

        DB::transaction(function () use ($request, $report, $validated, $status, $priority, $oldStatus, $oldPriority, $changed) {
            if ($changed) {
                $attributes = ['status' => $status, 'priority' => $priority];

                if ($status !== $oldStatus) {
                    $attributes['cancelled_by_resident'] = false;
                }

                $report->update($attributes);
            }

            $note = $validated['note'] ?? null;

            if ($changed || filled($note)) {
                $changes = [];

                if ($oldStatus !== $status) {
                    $changes[] = 'status: '.$status->label();
                }

                if ($oldPriority !== $priority) {
                    $changes[] = 'priority: '.$priority->label();
                }

                $report->updates()->create([
                    'user_id' => $request->user()->id,
                    'status' => $status->value,
                    'note' => $note ?: 'Updated by barangay staff ('.implode(', ', $changes).').',
                ]);
            }
        });

        if ($changed && $report->user_id !== $request->user()->id && $report->user->notify_status_changes) {
            $report->user->notify(new ReportStatusChanged($report->refresh(), $oldStatus, $oldPriority));
        }

        return back()->with('success', 'Report saved.');
    }

    public function bulk(BulkReportActionRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        if ($request->isDelete()) {
            $reports = Report::whereIn('id', $validated['report_ids'])->get();
            $reports->each->delete();

            return back()->with('success', $reports->count().' report(s) moved to the deleted archive.');
        }

        $status = $request->actionStatus();
        $count = 0;

        DB::transaction(function () use ($request, $validated, $status, &$count) {
            $reports = Report::with('user')->whereIn('id', $validated['report_ids'])->get();

            foreach ($reports as $report) {
                if ($report->status === $status) {
                    continue;
                }

                $oldStatus = $report->status;
                $attributes = ['status' => $status];

                if ($status === ReportStatus::Cancelled) {
                    $attributes['cancelled_by_resident'] = false;
                }

                $report->update($attributes);
                $report->updates()->create([
                    'user_id' => $request->user()->id,
                    'status' => $status->value,
                    'note' => $validated['note'] ?? 'Bulk update by barangay staff.',
                ]);

                if ($report->user_id !== $request->user()->id && $report->user->notify_status_changes) {
                    $report->user->notify(new ReportStatusChanged($report->refresh(), $oldStatus));
                }

                $count++;
            }
        });

        return back()->with('success', $count.' report(s) updated.');
    }

    public function approve(User $user): RedirectResponse
    {
        abort_unless($user->account_status === 'pending', 404);
        $user->update(['account_status' => 'approved']);

        return back()->with('success', $user->name.' can now sign in.');
    }

    public function reject(User $user): RedirectResponse
    {
        abort_unless($user->account_status === 'pending', 404);
        $user->update(['account_status' => 'rejected']);

        return back()->with('success', $user->name.' was rejected and cannot sign in.');
    }

    public function destroy(Request $request, Report $report): RedirectResponse
    {
        $this->authorize('delete', $report);
        $report->delete();

        return back()->with('success', 'Report moved to the deleted archive.');
    }

    public function restore(Report $report): RedirectResponse
    {
        $this->authorize('restore', $report);
        $report->restore();

        return back()->with('success', 'Report restored.');
    }

    public function identityDocument(User $user)
    {
        return $this->servePrivateImage($user->valid_id_photo_path);
    }

    private function monthlyCounts()
    {
        $monthExpression = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', created_at)"
            : "DATE_FORMAT(created_at, '%Y-%m')";

        $months = Report::query()
            ->selectRaw($monthExpression.' as month_key, COUNT(*) as received')
            ->selectRaw("SUM(CASE WHEN status IN ('awaiting_review', 'in_progress') THEN 1 ELSE 0 END) as in_progress")
            ->selectRaw("SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as completed")
            ->selectRaw("SUM(CASE WHEN status = 'cancelled' AND cancelled_by_resident = 1 THEN 1 ELSE 0 END) as cancelled_by_user")
            ->groupBy('month_key')
            ->orderByDesc('month_key')
            ->get()
            ->map(function ($month) {
                $start = Carbon::createFromFormat('Y-m', $month->month_key)->startOfMonth();

                return [
                    'label' => $start->format('F Y'),
                    'received' => (int) $month->received,
                    'in_progress' => (int) $month->in_progress,
                    'completed' => (int) $month->completed,
                    'cancelled_by_user' => (int) $month->cancelled_by_user,
                    'date_from' => $start->toDateString(),
                    'date_to' => $start->copy()->endOfMonth()->toDateString(),
                    'carried' => 0,
                ];
            });

        // Display rule: a month shows at most 50 reports; any overflow is
        // carried into the next (older) month so nothing is lost from view.
        $carry = 0;

        $months = $months->map(function (array $month) use (&$carry) {
            $total = $month['received'] + $carry;
            $shown = min(self::MONTHLY_DISPLAY_CAP, $total);
            $month['carried'] = $shown - $month['received'];
            $month['received'] = $shown;
            $carry = $total - $shown;

            return $month;
        });

        if ($carry > 0) {
            $months->push([
                'label' => 'Earlier reports',
                'received' => $carry,
                'in_progress' => 0,
                'completed' => 0,
                'cancelled_by_user' => 0,
                'date_from' => null,
                'date_to' => null,
                'carried' => $carry,
            ]);
        }

        return $months;
    }

    private function safeCsvValue(mixed $value): string
    {
        $value = (string) ($value ?? '');

        return preg_match('/^[\s]*[=+@\-]/u', $value) ? "'".$value : $value;
    }
}
