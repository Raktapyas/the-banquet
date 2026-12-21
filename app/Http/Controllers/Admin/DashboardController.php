<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BanquetStatus;
use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Banquet;
use App\Models\BlockedDate;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return $user->isSuperAdmin()
            ? $this->superAdminDashboard()
            : $this->banquetAdminDashboard($user);
    }

    private function superAdminDashboard(): View
    {
        $pendingStatuses = [BookingStatus::PendingPayment, BookingStatus::PendingApproval];

        return view('admin.dashboard', [
            'isSuperAdmin' => true,
            'banquet' => null,
            'stats' => [
                'pending_venues' => Banquet::query()->where('status', BanquetStatus::Pending)->count(),
                'approved_venues' => Banquet::query()->where('status', BanquetStatus::Approved)->count(),
                'pending_bookings' => Booking::query()->whereIn('status', $pendingStatuses)->count(),
                'successful_payments' => (string) Payment::query()->where('status', PaymentStatus::Success)->sum('amount'),
                'approved_by_district' => Banquet::query()
                    ->where('status', BanquetStatus::Approved)
                    ->selectRaw('district, count(*) as total')
                    ->groupBy('district')
                    ->pluck('total', 'district'),
            ],
            'pendingVenues' => Banquet::query()
                ->where('status', BanquetStatus::Pending)
                ->withMin('activePackages as min_price_per_plate', 'price_per_plate')
                ->latest('id')
                ->limit(5)
                ->get(),
            'recentBookings' => Booking::query()
                ->with('banquet')
                ->latest('id')
                ->limit(5)
                ->get(),
            'upcomingBlockedDates' => BlockedDate::query()
                ->with('banquet')
                ->whereDate('date', '>=', today())
                ->orderBy('date')
                ->limit(3)
                ->get(),
        ]);
    }

    private function banquetAdminDashboard(User $user): View
    {
        $banquet = $user->banquet;
        $pendingStatuses = [BookingStatus::PendingPayment, BookingStatus::PendingApproval];

        if (! $banquet) {
            return view('admin.dashboard', [
                'isSuperAdmin' => false,
                'banquet' => null,
                'stats' => [],
                'pendingVenues' => collect(),
                'recentBookings' => collect(),
                'upcomingBlockedDates' => collect(),
            ]);
        }

        return view('admin.dashboard', [
            'isSuperAdmin' => false,
            'banquet' => $banquet,
            'stats' => [
                'packages' => $banquet->packages()->count(),
                'active_packages' => $banquet->activePackages()->count(),
                'gallery' => $banquet->galleryImages()->count(),
                'upcoming_blocked_dates' => $banquet->blockedDates()
                    ->whereDate('date', '>=', today())
                    ->count(),
                'bookings' => $banquet->bookings()->count(),
                'pending_bookings' => $banquet->bookings()->whereIn('status', $pendingStatuses)->count(),
                'successful_payments' => (string) $banquet->payments()
                    ->where('status', PaymentStatus::Success)
                    ->sum('amount'),
            ],
            'pendingVenues' => collect(),
            'recentBookings' => $banquet->bookings()
                ->with('banquet')
                ->latest('id')
                ->limit(5)
                ->get(),
            'upcomingBlockedDates' => $banquet->blockedDates()
                ->whereDate('date', '>=', today())
                ->orderBy('date')
                ->limit(5)
                ->get(),
        ]);
    }
}
