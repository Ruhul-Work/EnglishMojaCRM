<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Call;
use App\Models\CourtesyItem;
use App\Models\Intake;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $today = now()->toDateString();
        $months = recent_months(6);
        $data = [
            'first' => explode(' ', trim($user->name))[0],
            'greet' => now()->hour < 12 ? 'শুভ সকাল' : (now()->hour < 17 ? 'শুভ দুপুর' : 'শুভ সন্ধ্যা'),
            'waiting' => Intake::query()->where('status', 'waiting')->count(),
            'dueFollowups' => Call::query()->where('follow_up_done', false)->whereNotNull('follow_up_on')->whereDate('follow_up_on', '<=', $today)->count(),
        ];

        if ($user->can('orders.view')) {
            $data['dueOrders'] = Order::query()->withDue()->count();
        } else {
            $data['myIntakes'] = Intake::query()->where('user_id', $user->id)->count();
        }

        if ($user->can('reports.view')) {
            $sales = $this->monthlySales($months);
            $cur = end($months);
            $prev = $months[count($months) - 2];
            $curStart = now()->startOfMonth();

            $teacher = (float) Order::query()->live()->where('created_at', '>=', $curStart)
                ->whereHas('partner', fn ($q) => $q->where('kind', 'teacher'))->sum('total');

            $data += [
                'months' => $months,
                'sales' => $sales,
                'curSales' => $sales[$cur],
                'delta' => $sales[$prev] ? (int) round(($sales[$cur] - $sales[$prev]) / $sales[$prev] * 100) : 0,
                'totalDue' => self::totalDue(),
                'teacherSales' => $teacher,
                'courtesyMonth' => (int) CourtesyItem::query()->whereHas('shipment', fn ($q) => $q->where('sent_on', '>=', $curStart->toDateString()))->sum('qty')
                    + (int) \App\Models\OrderItem::query()->whereHas('order', fn ($q) => $q->whereNotIn('status', ['cancelled', 'returned'])->where('created_at', '>=', $curStart))->sum('courtesy_qty'),
                'recentOrders' => Order::query()->with('partner:id,name,kind')->latest()->limit(5)->get(),
            ];
        } else {
            $data['callsToday'] = Call::query()->where('created_at', '>=', now()->startOfDay())->count();
            $data['callsMonth'] = Call::query()->where('created_at', '>=', now()->startOfMonth())->count();
        }

        $data['followups'] = Call::query()->with('partner:id,name,kind')
            ->where('follow_up_done', false)->whereNotNull('follow_up_on')
            ->orderBy('follow_up_on')->limit(6)->get();
        $data['recentCalls'] = Call::query()->with(['partner:id,name,kind', 'user:id,name'])->latest()->latest('id')->limit(6)->get();

        return view('dashboard', $data);
    }

    /** Money still to collect on live orders. */
    public static function totalDue(): float
    {
        return (float) Order::query()->withDue()->selectRaw('coalesce(sum(orders.total - '.Order::PAID_SQL.'), 0) as d')->value('d');
    }

    /** month key => total sales of live orders */
    public static function monthlySales(array $months): array
    {
        $start = \Illuminate\Support\Carbon::parse($months[0].'-01')->startOfMonth();
        $sales = array_fill_keys($months, 0.0);
        Order::query()->live()->where('created_at', '>=', $start)->get(['total', 'created_at'])
            ->each(function ($o) use (&$sales) {
                $k = $o->created_at->format('Y-m');
                if (isset($sales[$k])) {
                    $sales[$k] += (float) $o->total;
                }
            });

        return $sales;
    }
}
