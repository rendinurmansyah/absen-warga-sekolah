<?php

namespace App\Http\Controllers;

use App\Enums\LeaveType;
use App\Models\LeaveReport;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaveReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $reports = $user->leaveReports()
            ->orderByDesc('date')
            ->limit(20)
            ->get();

        $waNumber = $this->normalizeWaNumber(Setting::getValue('wa_target_number', '6281234567890'));
        $schoolName = Setting::getValue('school_name', 'Sekolah');

        return view('leave.index', [
            'user' => $user,
            'reports' => $reports,
            'leaveTypes' => LeaveType::cases(),
            'waNumber' => $waNumber,
            'schoolName' => $schoolName,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date'],
            'type' => ['required', Rule::enum(LeaveType::class)],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('leave-attachments', 'public');
        }

        $report = LeaveReport::create([
            'user_id' => $request->user()->id,
            'date' => $validated['date'],
            'type' => $validated['type'],
            'reason' => $validated['reason'],
            'attachment_path' => $attachmentPath,
            'status' => 'reported',
        ]);

        return redirect()
            ->route('leave.index')
            ->with('success', 'Laporan ketidakhadiran tersimpan. Tekan tombol WhatsApp di bawah untuk mengirim konfirmasi.')
            ->with('last_leave_id', $report->id);
    }

    public function markWaSent(Request $request, LeaveReport $leaveReport): JsonResponse
    {
        if ($leaveReport->user_id !== $request->user()->id && ! $request->user()->isAdmin()) {
            abort(403);
        }

        $leaveReport->update(['wa_sent_at' => now()]);

        return response()->json(['success' => true]);
    }

    private function normalizeWaNumber(?string $number): string
    {
        $digits = preg_replace('/\D+/', '', (string) $number) ?: '6281234567890';
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return $digits;
    }
}
