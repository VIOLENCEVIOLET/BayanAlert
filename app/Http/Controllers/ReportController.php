<?php

namespace App\Http\Controllers;

use App\Enums\ReportStatus;
use App\Http\Requests\Reports\ReportFilterRequest;
use App\Http\Requests\Reports\StoreReportRequest;
use App\Models\Report;
use App\Models\ReportPhoto;
use App\Models\User;
use App\Notifications\ReportCancelledByResident;
use App\Notifications\ReportFiled;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(ReportFilterRequest $request): View
    {
        $filters = $request->validated();
        $user = $request->user();

        $reports = $user->reports()
            ->with('updates')
            ->filtered($filters)
            ->sorted($filters['sort'] ?? null)
            ->paginate(10)
            ->withQueryString();

        $caseCounts = [
            'all' => $user->reports()->count(),
            'in_progress' => $user->reports()->whereIn('status', ReportStatus::openValues())->count(),
            'completed' => $user->reports()->where('status', ReportStatus::Resolved->value)->count(),
            'cancelled_by_user' => $user->reports()
                ->where('status', ReportStatus::Cancelled->value)
                ->where('cancelled_by_resident', true)
                ->count(),
        ];

        return view('reports.index', compact('reports', 'filters', 'caseCounts'));
    }

    public function create(): View
    {
        return view('reports.create', [
            'categories' => config('bayanalert.categories'),
            'specificComplaints' => config('bayanalert.specific_complaints'),
            'specificComplaintPriorities' => config('bayanalert.specific_complaint_priorities'),
            'barangays' => config('bayanalert.barangays'),
            'municipalities' => config('bayanalert.municipalities'),
            'landmarks' => config('bayanalert.landmarks'),
            'defaults' => [
                'is_anonymous' => request()->user()->default_is_anonymous,
                'wants_sms_updates' => request()->user()->default_wants_sms_updates,
            ],
        ]);
    }

    public function store(StoreReportRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $report = DB::transaction(function () use ($request, $validated) {
            $report = Report::create([
                'reference_code' => 'BA-'.now()->format('ymd').'-'.Str::upper(Str::random(5)),
                'user_id' => $request->user()->id,
                'type' => 'complaint',
                'category' => $validated['category'],
                'subject' => $request->resolvedSubject(),
                'description' => $validated['description'],
                'barangay' => $validated['barangay'] === 'Other' ? trim($validated['other_barangay']) : $validated['barangay'],
                'municipality' => $validated['municipality'] === 'Other' ? trim($validated['other_municipality']) : $validated['municipality'],
                'purok' => $validated['purok'] ?? null,
                'landmark' => ($validated['landmark'] ?? null) === 'Other'
                    ? trim($validated['other_landmark'])
                    : ($validated['landmark'] ?? null),
                'priority' => $request->resolvedPriority(),
                'status' => ReportStatus::AwaitingReview,
                'is_anonymous' => $request->boolean('is_anonymous'),
                'wants_sms_updates' => $request->boolean('wants_sms_updates'),
            ]);

            $report->updates()->create([
                'user_id' => $request->user()->id,
                'status' => ReportStatus::AwaitingReview->value,
                'note' => 'Report received and added to the barangay review queue.',
            ]);

            foreach ($request->file('photos', []) as $photo) {
                $path = $photo->store('reports', 'local');
                $report->photos()->create([
                    'path' => $path,
                    'original_name' => $photo->getClientOriginalName(),
                    'mime_type' => $photo->getMimeType() ?: 'application/octet-stream',
                    'size' => $photo->getSize(),
                ]);
            }

            return $report;
        });

        Notification::send(User::admins()->get(), new ReportFiled($report));

        return redirect()->route('reports.show', $report)
            ->with('success', 'Your report was submitted. Keep the reference code for follow-up.');
    }

    public function cancel(Request $request, Report $report): RedirectResponse
    {
        $this->authorize('cancel', $report);

        DB::transaction(function () use ($request, $report) {
            $report->update(['status' => ReportStatus::Cancelled, 'cancelled_by_resident' => true]);
            $report->updates()->create([
                'user_id' => $request->user()->id,
                'status' => ReportStatus::Cancelled->value,
                'note' => 'Report withdrawn by the resident.',
            ]);
        });

        User::admins()->get()
            ->reject(fn (User $admin) => $admin->id === $request->user()->id)
            ->each(fn (User $admin) => $admin->notify(new ReportCancelledByResident($report)));

        return back()->with('success', 'Your report has been cancelled.');
    }

    public function show(Request $request, Report $report): View
    {
        $user = $request->user();
        abort_if($report->trashed() && ! $user->isAdmin(), 404);
        $this->authorize('view', $report);

        $report->load(['user', 'photos', 'updates.user', 'messages.user']);

        return view('reports.show', [
            'report' => $report,
            'isAdmin' => $user->isAdmin(),
            'canCancel' => $user->can('cancel', $report),
            'canReply' => $user->can('reply', $report),
        ]);
    }

    public function photo(ReportPhoto $photo)
    {
        $photo->load('report');
        $this->authorize('view', $photo->report);

        $file = Storage::disk('local')->path($photo->path);
        abort_unless(is_file($file), 404);

        return response()->file($file, [
            'Content-Type' => $photo->mime_type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
