<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CouponStatus;
use App\Enums\CouponType;
use App\Enums\PredictionStatus;
use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Services\AuditService;
use App\Services\Coupon\AiCouponGenerator;
use App\Services\Coupon\CouponResultService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:'.implode(',', array_column(CouponStatus::cases(), 'value'))],
            'type' => ['nullable', 'in:'.implode(',', array_column(CouponType::cases(), 'value'))],
        ]);

        return view('admin.coupons.index', [
            'coupons' => Coupon::query()
                ->with(['user', 'items'])
                ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
                ->when($filters['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
                ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'filters' => $filters,
            'pendingCount' => Coupon::query()->where('status', CouponStatus::Pending->value)->count(),
        ]);
    }

    public function generateAi(Request $request, AiCouponGenerator $generator, AuditService $audit): RedirectResponse
    {
        $result = $generator->generate();

        if ($result['coupon'] === null) {
            return back()->with('warning', 'No AI coupon created. '.$result['reason']);
        }

        $audit->record('coupon.ai_generated', $result['coupon'], null, ['items' => $result['coupon']->items->count()], $request);

        return back()->with('success', 'AI coupon created with '.$result['coupon']->items->count().' legs.');
    }

    public function syncResults(CouponResultService $results): RedirectResponse
    {
        $count = $results->syncAiCoupons();

        return back()->with('success', "Checked {$count} open AI coupon(s).");
    }

    public function approve(Request $request, Coupon $coupon, AuditService $audit): RedirectResponse
    {
        if (! $this->isPendingManual($coupon)) {
            return back()->with('error', 'Only pending manual coupons can be approved.');
        }

        $coupon->update(['status' => CouponStatus::Approved, 'approved_at' => now(), 'rejection_reason' => null]);
        $audit->record('coupon.approved', $coupon, null, ['status' => 'approved'], $request);

        return back()->with('success', 'Coupon approved and published.');
    }

    public function reject(Request $request, Coupon $coupon, AuditService $audit): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:255']]);

        if (! $this->isPendingManual($coupon)) {
            return back()->with('error', 'Only pending manual coupons can be rejected.');
        }

        $coupon->update(['status' => CouponStatus::Rejected, 'rejection_reason' => $data['reason'] ?? null]);
        $audit->record('coupon.rejected', $coupon, null, ['status' => 'rejected'], $request);

        return back()->with('success', 'Coupon rejected.');
    }

    public function settle(Request $request, Coupon $coupon, AuditService $audit): RedirectResponse
    {
        $data = $request->validate(['result' => ['required', 'in:won,lost,void']]);

        if ($coupon->type !== CouponType::Manual || $coupon->status !== CouponStatus::Approved) {
            return back()->with('error', 'Only approved manual coupons are settled by hand.');
        }

        $result = PredictionStatus::from($data['result']);
        $coupon->update(['result' => $result, 'settled_at' => now()]);
        $audit->record('coupon.settled', $coupon, null, ['result' => $result->value], $request);

        return back()->with('success', 'Coupon marked as '.$result->value.'.');
    }

    private function isPendingManual(Coupon $coupon): bool
    {
        return $coupon->type === CouponType::Manual && $coupon->status === CouponStatus::Pending;
    }
}
