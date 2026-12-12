<?php

namespace App\Services;

use App\Enums\CourseOrderStatus;
use App\Enums\DoulaSubscriptionStatus;
use App\Enums\PlatformRevenueDirection;
use App\Enums\SubscriptionStatus;
use App\Enums\TransactionDirection;
use App\Models\CourseOrder;
use App\Models\DoulaSubscription;
use App\Models\MonthlySubscription;
use App\Models\OnlineVisit;
use App\Models\PlatformRevenue;
use App\Models\Ticket;
use App\Models\Transaction;
use App\Models\User;
use App\Models\UserPay;
use App\Models\Wallet;
use Illuminate\Support\Facades\DB;

/**
 * داده‌های نمودارها و کارت‌های آماری داشبورد هر سه پنل.
 */
class DashboardService
{
    public function admin(): array
    {
        $revenueCredit = (int) PlatformRevenue::query()
            ->where('direction', PlatformRevenueDirection::Credit)
            ->sum('amount');

        $revenueDebit = (int) PlatformRevenue::query()
            ->where('direction', PlatformRevenueDirection::Debit)
            ->sum('amount');

        $counts = [
            'online_visits' => OnlineVisit::query()->count(),
            'monthly' => MonthlySubscription::query()->count(),
            'doula' => DoulaSubscription::query()->count(),
            'courses' => CourseOrder::query()->count(),
        ];

        return [
            'totalRevenue' => max(0, $revenueCredit - $revenueDebit),
            'totalSales' => (int) UserPay::query()->where('is_paid', true)->sum('amount'),
            'usersCount' => User::query()->role('user')->count(),
            'mamasCount' => User::query()->role('mama')->count(),
            'ordersCount' => array_sum($counts),
            'counts' => $counts,
            'salesByType' => $this->salesByType(),
            'dailySales' => $this->dailySalesSeries(30),
            'monthlyRevenue' => $this->revenueSeries(12, 'month'),
            'yearlyRevenue' => $this->revenueSeries(5, 'year'),
        ];
    }

    public function user(User $user): array
    {
        $onlineVisits = OnlineVisit::query()->where('user_id', $user->id);
        $monthly = MonthlySubscription::query()->where('user_id', $user->id);
        $doula = DoulaSubscription::query()->where('user_id', $user->id);
        $courseOrders = CourseOrder::query()->where('user_id', $user->id);

        return [
            'totalPaid' => (int) UserPay::query()
                ->where('user_id', $user->id)
                ->where('is_paid', true)
                ->sum('amount'),
            'onlineVisits' => [
                'total' => (clone $onlineVisits)->count(),
                'active' => (clone $onlineVisits)->where('status', SubscriptionStatus::Active)->count(),
                'waiting' => (clone $onlineVisits)->where('status', SubscriptionStatus::PayWaiting)->count(),
            ],
            'monthly' => [
                'total' => (clone $monthly)->count(),
                'active' => (clone $monthly)->where('status', SubscriptionStatus::Active)->count(),
                'waiting' => (clone $monthly)->where('status', SubscriptionStatus::PayWaiting)->count(),
            ],
            'doula' => [
                'total' => (clone $doula)->count(),
                'in_progress' => (clone $doula)->whereIn('status', [
                    DoulaSubscriptionStatus::MamaWaiting,
                    DoulaSubscriptionStatus::MomWaiting,
                ])->count(),
                'completed' => (clone $doula)->where('status', DoulaSubscriptionStatus::Completed)->count(),
            ],
            'courseOrders' => [
                'total' => (clone $courseOrders)->count(),
                'completed' => (clone $courseOrders)->where('status', CourseOrderStatus::Completed)->count(),
                'waiting' => (clone $courseOrders)->where('status', CourseOrderStatus::PayWaiting)->count(),
            ],
            'openTickets' => Ticket::query()
                ->where('user_id', $user->id)
                ->where('status', 'open')
                ->count(),
            'monthlySpending' => $this->salesSeries(6, $user->id),
        ];
    }

    public function mama(User $mama): array
    {
        $wallet = Wallet::query()->firstOrCreate(['user_id' => $mama->id]);
        $wallet->refresh();

        $totalEarnings = (int) Transaction::query()
            ->where('direction', TransactionDirection::Credit)
            ->whereHas('wallet', fn ($query) => $query->where('user_id', $mama->id))
            ->sum('amount');

        return [
            'wallet' => [
                'available' => (int) $wallet->available_balance,
                'blocked' => (int) $wallet->blocked_balance,
                'total' => (int) $wallet->total_balance,
            ],
            'totalEarnings' => $totalEarnings,
            'onlineVisits' => OnlineVisit::query()->where('mama_id', $mama->id)->count(),
            'monthly' => MonthlySubscription::query()->where('mama_id', $mama->id)->count(),
            'doula' => DoulaSubscription::query()->where('mama_id', $mama->id)->count(),
            'openTickets' => Ticket::query()
                ->where('mama_id', $mama->id)
                ->where('status', 'open')
                ->count(),
            'monthlyEarnings' => $this->mamaEarningsSeries($mama, 6),
        ];
    }

    /**
     * فروش و تعداد سفارش هر نوع خدمت (بر اساس پرداخت‌های موفق).
     */
    private function salesByType(): array
    {
        $rows = UserPay::query()
            ->where('is_paid', true)
            ->select('referenceable_type', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as orders'))
            ->groupBy('referenceable_type')
            ->get();

        $types = [
            OnlineVisit::class => ['label' => 'ویزیت آنلاین', 'color' => '#c0396e'],
            MonthlySubscription::class => ['label' => 'اشتراک ماهانه', 'color' => '#8e44ad'],
            DoulaSubscription::class => ['label' => 'ماما همراه', 'color' => '#df8d54'],
            CourseOrder::class => ['label' => 'دوره ویدیویی', 'color' => '#4c8ecb'],
        ];

        $total = max(1, (int) $rows->sum('total'));

        $result = [];

        foreach ($types as $class => $meta) {
            $row = $rows->firstWhere('referenceable_type', $class);
            $amount = (int) ($row->total ?? 0);

            $result[] = [
                'label' => $meta['label'],
                'color' => $meta['color'],
                'amount' => $amount,
                'orders' => (int) ($row->orders ?? 0),
                'percent' => round($amount / $total * 100, 1),
            ];
        }

        return $result;
    }

    /**
     * سری درآمد سایت از PlatformRevenue به تفکیک ماه یا سال شمسی.
     */
    private function revenueSeries(int $count, string $unit): array
    {
        $records = PlatformRevenue::query()
            ->where('direction', PlatformRevenueDirection::Credit)
            ->get(['amount', 'created_at']);

        $buckets = [];

        foreach ($records as $record) {
            $key = $unit === 'year'
                ? jdate($record->created_at)->format('Y')
                : jdate($record->created_at)->format('Y/m');

            $buckets[$key] = ($buckets[$key] ?? 0) + (int) $record->amount;
        }

        $series = [];

        foreach ($this->periodKeys($count, $unit) as $key => $label) {
            $series[] = ['label' => $label, 'value' => $buckets[$key] ?? 0];
        }

        return $series;
    }

    /**
     * فروش روزانه ۳۰ روز اخیر.
     */
    private function dailySalesSeries(int $days): array
    {
        $records = UserPay::query()
            ->where('is_paid', true)
            ->whereNotNull('paid_at')
            ->where('paid_at', '>=', now()->subDays($days - 1)->startOfDay())
            ->get(['amount', 'paid_at']);

        $buckets = [];

        foreach ($records as $record) {
            $key = jdate($record->paid_at)->format('Y/m/d');
            $buckets[$key] = ($buckets[$key] ?? 0) + (int) $record->amount;
        }

        $series = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $key = jdate($date)->format('Y/m/d');

            $series[] = [
                'label' => jdate($date)->format('m/d'),
                'value' => $buckets[$key] ?? 0,
            ];
        }

        return $series;
    }

    /**
     * فروش ماهانه (اختیاری برای یک کاربر).
     */
    private function salesSeries(int $count, ?int $userId = null): array
    {
        $records = UserPay::query()
            ->where('is_paid', true)
            ->whereNotNull('paid_at')
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->get(['amount', 'paid_at']);

        $buckets = [];

        foreach ($records as $record) {
            $key = jdate($record->paid_at)->format('Y/m');
            $buckets[$key] = ($buckets[$key] ?? 0) + (int) $record->amount;
        }

        $series = [];

        foreach ($this->periodKeys($count, 'month') as $key => $label) {
            $series[] = ['label' => $label, 'value' => $buckets[$key] ?? 0];
        }

        return $series;
    }

    /**
     * درآمد ماهانه ماما از تراکنش‌های واریز به کیف پول.
     */
    private function mamaEarningsSeries(User $mama, int $count): array
    {
        $walletIds = Wallet::query()->where('user_id', $mama->id)->pluck('id');

        $records = Transaction::query()
            ->whereIn('wallet_id', $walletIds)
            ->where('direction', TransactionDirection::Credit)
            ->get(['amount', 'created_at']);

        $buckets = [];

        foreach ($records as $record) {
            $key = jdate($record->created_at)->format('Y/m');
            $buckets[$key] = ($buckets[$key] ?? 0) + (int) $record->amount;
        }

        $series = [];

        foreach ($this->periodKeys($count, 'month') as $key => $label) {
            $series[] = ['label' => $label, 'value' => $buckets[$key] ?? 0];
        }

        return $series;
    }

    /**
     * کلید و برچسب آخرین دوره‌های شمسی.
     *
     * @return array<string, string>
     */
    private function periodKeys(int $count, string $unit): array
    {
        $now = jdate(now());
        $keys = [];

        if ($unit === 'year') {
            $year = (int) $now->format('Y');

            for ($i = $count - 1; $i >= 0; $i--) {
                $keys[(string) ($year - $i)] = (string) ($year - $i);
            }

            return $keys;
        }

        $year = (int) $now->format('Y');
        $month = (int) $now->format('m');

        $names = [
            1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد', 4 => 'تیر',
            5 => 'مرداد', 6 => 'شهریور', 7 => 'مهر', 8 => 'آبان',
            9 => 'آذر', 10 => 'دی', 11 => 'بهمن', 12 => 'اسفند',
        ];

        for ($i = $count - 1; $i >= 0; $i--) {
            $m = $month - $i;
            $y = $year;

            while ($m <= 0) {
                $m += 12;
                $y--;
            }

            $keys[sprintf('%04d/%02d', $y, $m)] = $names[$m];
        }

        return $keys;
    }
}
