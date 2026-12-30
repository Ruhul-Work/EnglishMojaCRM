<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Partner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    /** Partner picker: matches by phone digits, name or institution. */
    public function partners(Request $request): JsonResponse
    {
        $kind = in_array($request->input('kind'), ['teacher', 'library'], true) ? $request->input('kind') : null;
        $items = self::partnerQuery((string) $request->input('q'), $kind)
            ->with('district.division')->limit(8)->get()
            ->map(fn (Partner $p) => self::partnerJson($p));

        return response()->json(['items' => $items]);
    }

    /** Orders of one partner, for the complaint form. */
    public function orders(Request $request): JsonResponse
    {
        $items = Order::query()->where('partner_id', (int) $request->input('partner'))->latest()->limit(30)->get(['order_no', 'created_at'])
            ->map(fn ($o) => ['id' => $o->order_no, 'label' => $o->order_no.' · '.bdate($o->created_at)]);

        return response()->json(['items' => $items]);
    }

    /** Command palette: partners, orders, actions and pages the user may open. */
    public function palette(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = trim((string) $request->input('q'));
        $items = [];

        if ($q !== '') {
            foreach (self::partnerQuery($q, null)->with('district')->limit(6)->get() as $p) {
                $items[] = ['group' => 'পার্টনার', 'icon' => icon($p->kind === 'library' ? 'store' : 'user'), 'title' => $p->name, 'sub' => $p->phone.' · '.$p->institution.' · '.($p->district->name ?? ''), 'url' => route('partners.show', $p)];
            }
            if ($user->can('orders.view')) {
                $num = strtoupper(preg_replace('/\s+/', '', en_digits($q)));
                if (preg_match('/^(EM-?)?\d+$/', $num)) {
                    $digits = preg_replace('/\D/', '', $num);
                    foreach (Order::query()->with('partner:id,name')->where('order_no', 'like', '%'.$digits.'%')->latest()->limit(5)->get() as $o) {
                        $items[] = ['group' => 'অর্ডার', 'icon' => icon('list'), 'title' => $o->order_no, 'sub' => ($o->partner->name ?? '').' · '.money($o->total).' · '.label('order', $o->status), 'url' => route('orders.show', $o)];
                    }
                }
            }
        }

        $actions = array_filter([
            $user->can('orders.create') ? ['icon' => 'cart', 'title' => 'নতুন অর্ডার তৈরি করুন', 'sub' => 'ম্যানুয়াল অর্ডার', 'url' => route('orders.create')] : null,
            $user->can('intake.create') ? ['icon' => 'inbox', 'title' => 'অর্ডার রিসিভ পাঠান', 'sub' => 'কে কোন বই কত কপি চান', 'modal' => route('intakes.create')] : null,
            $user->can('calls.manage') ? ['icon' => 'phone', 'title' => 'কল লগ লিখুন', 'sub' => 'নম্বর দিয়ে খুঁজুন', 'url' => route('calls.index')] : null,
            $user->can('partners.create') ? ['icon' => 'users', 'title' => 'নতুন শিক্ষক যুক্ত করুন', 'sub' => '', 'modal' => route('partners.create', ['kind' => 'teacher'])] : null,
            $user->can('whatsapp.send') ? ['icon' => 'chat', 'title' => 'শিক্ষকদের WhatsApp বার্তা পাঠান', 'sub' => 'ক্লাস অনুযায়ী একসাথে', 'url' => route('whatsapp.index')] : null,
            $user->can('partners.create') ? ['icon' => 'store', 'title' => 'নতুন লাইব্রেরি যুক্ত করুন', 'sub' => '', 'modal' => route('partners.create', ['kind' => 'library'])] : null,
            $user->can('courtesy.manage') ? ['icon' => 'gift', 'title' => 'সৌজন্য কপি পাঠান', 'sub' => 'শিক্ষককে বিনামূল্যে বই', 'url' => route('orders.create', ['mode' => 'courtesy'])] : null,
        ]);
        foreach ($actions as $a) {
            if ($q === '' || mb_stripos($a['title'], $q) !== false) {
                $items[] = ['group' => 'কাজ', 'icon' => icon($a['icon'])] + $a;
            }
        }

        foreach (config('crm.nav') as $n) {
            if ($n['perms'] && ! collect($n['perms'])->contains(fn ($p) => $user->can($p))) {
                continue;
            }
            if ($q === '' || mb_stripos($n['label'], $q) !== false) {
                $items[] = ['group' => 'পেজ', 'icon' => icon($n['icon']), 'title' => $n['label'], 'sub' => $n['group'], 'url' => route($n['route'])];
            }
        }

        return response()->json(['items' => $items]);
    }

    public static function partnerQuery(string $q, ?string $kind): Builder
    {
        $q = trim($q);
        $query = Partner::query()->when($kind, fn ($w) => $w->where('kind', $kind));
        if ($q === '') {
            // most recently contacted first
            return $query->orderByRaw('(select max(c.created_at) from calls c where c.partner_id = partners.id) desc')->orderBy('name');
        }
        $digits = phone_digits($q);
        $isPhone = preg_match('/^[\d\s+\-০-৯]+$/u', $q) && strlen($digits) >= 3;

        return $query->where(function ($w) use ($q, $digits, $isPhone) {
            if ($isPhone) {
                $w->orWhere('phone', 'like', '%'.$digits.'%');
            }
            $w->orWhere('name', 'like', '%'.$q.'%')->orWhere('institution', 'like', '%'.$q.'%');
        })->orderBy('name');
    }

    public static function partnerJson(Partner $p): array
    {
        return [
            'id' => $p->id, 'kind' => $p->kind, 'name' => $p->name, 'initial' => initials($p->name),
            'phone' => $p->phone, 'institution' => $p->institution, 'address' => (string) $p->address,
            'district' => $p->district->name ?? '', 'division' => $p->district?->division?->name ?? '', 'upazila' => $p->upazila->name ?? '',
        ];
    }
}
