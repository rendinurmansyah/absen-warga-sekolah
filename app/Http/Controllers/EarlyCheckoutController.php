<?php

namespace App\Http\Controllers;

use App\Enums\EarlyCheckoutReasonType;
use App\Enums\EarlyCheckoutStatus;
use App\Models\EarlyCheckoutRequest;
use App\Services\WebPushService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class EarlyCheckoutController extends Controller
{
    public function __construct(private WebPushService $webPushService) {}

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $todayAttendance = $user->attendances()->whereDate('date', today())->first();

        if (! $todayAttendance || ! $todayAttendance->check_in_at) {
            return back()->withErrors([
                'early_checkout' => 'Pengajuan izin pulang lebih awal hanya dapat dilakukan setelah Anda melakukan scan absen masuk hari ini.',
            ]);
        }

        if ($todayAttendance->check_out_at !== null || (int) $todayAttendance->scan_count >= 2) {
            return back()->withErrors([
                'early_checkout' => 'Anda sudah melakukan scan absen pulang hari ini.',
            ]);
        }

        $existingActive = EarlyCheckoutRequest::query()
            ->where('user_id', $user->id)
            ->whereDate('date', today())
            ->whereIn('status', [EarlyCheckoutStatus::Pending->value, EarlyCheckoutStatus::Approved->value])
            ->first();

        if ($existingActive) {
            return back()->withErrors([
                'early_checkout' => $existingActive->status === EarlyCheckoutStatus::Approved
                    ? 'Izin pulang lebih awal Anda hari ini sudah disetujui. Silakan lakukan scan QR pulang.'
                    : 'Anda sudah memiliki pengajuan izin pulang lebih awal yang sedang menunggu persetujuan.',
            ]);
        }

        $validated = $request->validate([
            'reason_type' => ['required', Rule::enum(EarlyCheckoutReasonType::class)],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        $attachmentPath = $request->hasFile('attachment')
            ? $request->file('attachment')->store('early-checkout-attachments', 'public')
            : null;

        EarlyCheckoutRequest::create([
            'user_id' => $user->id,
            'attendance_id' => $todayAttendance->id,
            'date' => today()->toDateString(),
            'reason_type' => $validated['reason_type'],
            'reason' => trim($validated['reason']),
            'attachment_path' => $attachmentPath,
            'status' => EarlyCheckoutStatus::Pending,
        ]);

        return redirect()
            ->route('leave.index', ['tab' => 'pulang-awal'])
            ->with('success', 'Pengajuan izin pulang lebih awal berhasil dikirim. Tunggu persetujuan Kurikulum / Staf Kepegawaian sebelum scan QR pulang.');
    }

    public function cancel(Request $request, EarlyCheckoutRequest $earlyCheckoutRequest): RedirectResponse
    {
        if ($earlyCheckoutRequest->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($earlyCheckoutRequest->status !== EarlyCheckoutStatus::Pending) {
            return back()->withErrors([
                'early_checkout' => 'Hanya pengajuan yang masih menunggu persetujuan yang dapat dibatalkan.',
            ]);
        }

        if ($earlyCheckoutRequest->attachment_path) {
            Storage::disk('public')->delete($earlyCheckoutRequest->attachment_path);
        }

        $earlyCheckoutRequest->delete();

        return redirect()
            ->route('leave.index', ['tab' => 'pulang-awal'])
            ->with('success', 'Pengajuan izin pulang lebih awal berhasil dibatalkan.');
    }

    public function approve(Request $request, EarlyCheckoutRequest $earlyCheckoutRequest): RedirectResponse
    {
        if ($earlyCheckoutRequest->status !== EarlyCheckoutStatus::Pending) {
            return back()->withErrors([
                'early_checkout' => 'Pengajuan izin pulang ini sudah diproses sebelumnya.',
            ]);
        }

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:255'],
        ]);

        $earlyCheckoutRequest->update([
            'status' => EarlyCheckoutStatus::Approved,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_note' => trim((string) ($validated['review_note'] ?? '')) ?: null,
        ]);

        $this->notifyRequester(
            $earlyCheckoutRequest,
            'Izin Pulang Lebih Awal Disetujui',
            'Pengajuan izin pulang Anda disetujui oleh '.$request->user()->name.'. Silakan scan QR Gerbang untuk absen pulang.'
        );

        return back()->with('success', "Izin pulang lebih awal {$earlyCheckoutRequest->user?->name} disetujui. Yang bersangkutan kini dapat melakukan scan pulang.");
    }

    public function reject(Request $request, EarlyCheckoutRequest $earlyCheckoutRequest): RedirectResponse
    {
        if ($earlyCheckoutRequest->status !== EarlyCheckoutStatus::Pending) {
            return back()->withErrors([
                'early_checkout' => 'Pengajuan izin pulang ini sudah diproses sebelumnya.',
            ]);
        }

        $validated = $request->validate([
            'review_note' => ['nullable', 'string', 'max:255'],
        ]);

        $note = trim((string) ($validated['review_note'] ?? '')) ?: 'Tidak disetujui';

        $earlyCheckoutRequest->update([
            'status' => EarlyCheckoutStatus::Rejected,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'review_note' => $note,
        ]);

        $this->notifyRequester(
            $earlyCheckoutRequest,
            'Izin Pulang Lebih Awal Ditolak',
            "Pengajuan izin pulang Anda ditolak ({$note})."
        );

        return back()->with('success', "Pengajuan izin pulang lebih awal {$earlyCheckoutRequest->user?->name} ditolak.");
    }

    private function notifyRequester(EarlyCheckoutRequest $earlyCheckoutRequest, string $title, string $body): void
    {
        $requester = $earlyCheckoutRequest->user;
        if (! $requester) {
            return;
        }

        try {
            $this->webPushService->sendToUser($requester, [
                'title' => $title,
                'body' => $body,
                'url' => route('attendance.index', [], false),
                'tag' => 'early-checkout-'.$earlyCheckoutRequest->id,
            ]);
        } catch (\Throwable) {
            // Abaikan error push jaringan agar proses approval tetap tersimpan
        }
    }
}
