<?php

namespace App\Tables;

use App\Models\Order;
use App\Support\Xlsx;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response;

/**
 * Courier report: one row per parcel, in the column order of the
 * Steadfast bulk upload sheet. The .xlsx is uploaded to Steadfast as is.
 * Amount = cash the courier collects (what is still due on the order).
 */
class CourierTable extends Table
{
    protected string $view = 'tables.courier';

    protected array $sorts = [
        'date' => 'orders.created_at',
        'no' => 'orders.id',
        'name' => 'partners.name',
        'amount' => '(orders.total - '.Order::PAID_SQL.')',
    ];

    protected string $defaultSort = 'date';

    protected function query(): Builder
    {
        $q = Order::query()->withTotals()
            ->with(['partner:id,name,phone,email', 'district:id,name', 'upazila:id,name'])
            ->join('partners', 'partners.id', '=', 'orders.partner_id');

        $status = $this->str('status');
        in_array($status, Order::STATUSES, true) ? $q->where('orders.status', $status) : $q->live();

        match ($this->str('pay')) {
            'paid' => $q->whereRaw('orders.total <= '.Order::PAID_SQL),
            'partial' => $q->whereRaw(Order::PAID_SQL.' > 0')->whereRaw('orders.total > '.Order::PAID_SQL),
            'due' => $q->whereRaw('orders.total > '.Order::PAID_SQL),
            'unpaid' => $q->whereRaw(Order::PAID_SQL.' <= 0'),
            default => null,
        };

        $this->dateRange($q, 'orders.created_at');

        $s = $this->str('q');
        if ($s !== '' && preg_match('/^(em-?)?\d{3,}$/i', en_digits($s)) && ! preg_match('/^01/', en_digits($s))) {
            $q->where('orders.order_no', 'like', '%'.preg_replace('/\D/', '', en_digits($s)).'%');
        } else {
            $this->search($q, ['partners.name', 'orders.order_no', 'orders.address'], 'orders.phone');
        }

        return $q;
    }

    /** Columns of Steadfast's import-example.xlsx, in its order. */
    public const HEAD = ['Invoice', 'Name', 'Address', 'Phone', 'Amount', 'Note', 'Lot', 'Delivery Type', 'Contact Name', 'Contact Phone'];

    /** The values of one parcel (keys follow HEAD), shared by the screen and the Excel file. */
    public static function row(Order $o): array
    {
        // Address, থানা / উপজেলা, জেলা — each added only if the typed address does not already say it.
        $address = trim((string) $o->address);
        foreach ([$o->upazila?->name, $o->district?->name] as $place) {
            if ($place && ! str_contains($address, $place)) {
                $address = trim($address.', '.$place, ', ');
            }
        }
        $amount = max(0, (float) $o->dueAmount());

        return [
            'invoice' => $o->order_no,
            'name' => $o->partner?->name,
            'address' => $address,
            'phone' => (string) ($o->phone ?: $o->partner?->phone),
            'amount' => floor($amount) == $amount ? (int) $amount : $amount,
            'note' => trim(preg_replace('/\s+/u', ' ', (string) $o->note)),
            'lot' => null,
            'delivery_type' => 'Home',
            'contact_name' => config('crm.courier.contact_name'),
            'contact_phone' => (string) config('crm.courier.contact_phone'),
        ];
    }

    /** Excel file for Steadfast's bulk upload, with the current filters. */
    public function xlsx(string $filename): Response
    {
        [$sort, $dir] = $this->sortState();
        $rows = (function () use ($sort, $dir) {
            foreach ($this->sorted($this->query(), $sort, $dir)->lazy(500) as $o) {
                yield array_values(self::row($o));
            }
        })();

        return response(Xlsx::build(self::HEAD, $rows, [16, 24, 48, 15, 10, 30, 6, 14, 16, 15]), 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store',
        ]);
    }
}
