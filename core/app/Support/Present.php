<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Broadcast;
use App\Models\Call;
use App\Models\Complaint;
use App\Models\CourtesyShipment;
use App\Models\District;
use App\Models\Intake;
use App\Models\Order;
use App\Models\Partner;
use App\Models\Role;
use App\Models\User;
use DateTimeInterface;

/**
 * Converts database records into the JSON shape the browser app works with.
 * IDs are strings, dates are ISO-8601 UTC strings and books are referenced by code,
 * so the front-end rendering code stays identical to the original prototype.
 */
class Present
{
    /** @var array<int,string>|null */
    private static ?array $bookCodes = null;

    /** @var array<int,array{0:string,1:string}>|null */
    private static ?array $districts = null;

    /** @var array<int,string>|null */
    private static ?array $orderNos = null;

    public static function flush(): void
    {
        self::$bookCodes = self::$districts = self::$orderNos = null;
    }

    public static function iso(?DateTimeInterface $at): ?string
    {
        return $at ? \Carbon\Carbon::instance($at)->utc()->format('Y-m-d\TH:i:s.v\Z') : null;
    }

    public static function id(?int $id): ?string
    {
        return $id === null ? null : (string) $id;
    }

    public static function bookCode(int $id): string
    {
        self::$bookCodes ??= Book::query()->pluck('code', 'id')->all();

        return self::$bookCodes[$id] ?? (string) $id;
    }

    /** @return array{0:string,1:string} [division, district] */
    public static function place(?int $districtId): array
    {
        if (self::$districts === null) {
            self::$districts = [];
            foreach (District::query()->with('division:id,name')->get() as $d) {
                self::$districts[$d->id] = [$d->division->name, $d->name];
            }
        }

        return self::$districts[$districtId] ?? ['', ''];
    }

    private static function orderNo(?int $orderId): ?string
    {
        if ($orderId === null) {
            return null;
        }
        self::$orderNos ??= Order::query()->pluck('order_no', 'id')->all();

        return self::$orderNos[$orderId] ?? Order::query()->whereKey($orderId)->value('order_no');
    }

    public static function money(mixed $v): float|int
    {
        $f = (float) $v;

        return floor($f) == $f ? (int) $f : round($f, 2);
    }

    public static function book(Book $b): array
    {
        return [
            'id' => $b->code,
            'title' => $b->title,
            'price' => self::money($b->price),
            'cat' => $b->category ?? '',
            'active' => (bool) $b->is_active,
            'key' => (string) $b->id,
        ];
    }

    public static function staff(User $u, bool $full = true): array
    {
        $row = [
            'id' => (string) $u->id,
            'name' => $u->name,
            'role' => $u->role?->slug ?? '',
            'roleId' => self::id($u->role_id),
            'active' => (bool) $u->is_active,
        ];
        if ($full) {
            $row += [
                'username' => $u->username ?? '',
                'phone' => $u->phone,
                'email' => $u->email ?? '',
                'lastLogin' => self::iso($u->last_login_at),
                'createdAt' => self::iso($u->created_at),
            ];
        }

        return $row;
    }

    public static function role(Role $r): array
    {
        return [
            'id' => (string) $r->id,
            'slug' => $r->slug,
            'name' => $r->name,
            'description' => $r->description ?? '',
            'color' => $r->color,
            'system' => (bool) $r->is_system,
            'admin' => $r->isAdmin(),
            'permissions' => $r->permissionSlugs(),
            'users' => (int) ($r->users_count ?? $r->users()->count()),
        ];
    }

    public static function partner(Partner $p): array
    {
        [$div, $dist] = self::place($p->district_id);

        return [
            'id' => (string) $p->id,
            'kind' => $p->kind,
            'name' => $p->name,
            'phone' => $p->phone,
            'institution' => $p->institution,
            'classLevel' => $p->class_level ?? '',
            'students' => (int) $p->students,
            'division' => $div,
            'district' => $dist,
            'upazila' => $p->upazila?->name ?? '',
            'address' => $p->address ?? '',
            'email' => $p->email ?? '',
            'note' => $p->note ?? '',
            'source' => $p->source,
            'docs' => $p->documents->map(fn ($d) => [
                'id' => (string) $d->id,
                'name' => $d->original_name,
                'url' => route('partners.documents.show', [$p->id, $d->id], false),
            ])->values()->all(),
            'addedBy' => self::id($p->added_by),
            'addedAt' => self::iso($p->created_at),
        ];
    }

    public static function call(Call $c): array
    {
        return [
            'id' => (string) $c->id,
            'partnerId' => (string) $c->partner_id,
            'channel' => $c->channel,
            'direction' => $c->direction,
            'note' => $c->note,
            'followUp' => $c->follow_up_on?->format('Y-m-d') ?? '',
            'done' => (bool) $c->follow_up_done,
            'by' => self::id($c->user_id),
            'at' => self::iso($c->created_at),
        ];
    }

    public static function intake(Intake $i): array
    {
        return [
            'id' => (string) $i->id,
            'partnerId' => (string) $i->partner_id,
            'items' => $i->items->map(fn ($x) => ['bookId' => self::bookCode($x->book_id), 'qty' => (int) $x->qty, 'courtesy' => (int) $x->courtesy_qty])->values()->all(),
            'note' => $i->note ?? '',
            'by' => self::id($i->user_id),
            'at' => self::iso($i->created_at),
            'status' => $i->status,
            'orderId' => self::orderNo($i->order_id),
        ];
    }

    /** @param bool $money false hides prices and payments from staff without orders.view */
    public static function order(Order $o, bool $money = true): array
    {
        [$div, $dist] = self::place($o->district_id);

        return [
            'id' => $o->order_no,
            'partnerId' => (string) $o->partner_id,
            'items' => $o->items->map(fn ($i) => [
                'bookId' => self::bookCode($i->book_id),
                'qty' => (int) $i->qty,
                'price' => $money ? self::money($i->unit_price) : 0,
                'courtesy' => (int) $i->courtesy_qty,
            ])->values()->all(),
            'extra' => $money ? self::money($o->extra_discount) : 0,
            'address' => $o->address,
            'phone' => $o->phone ?? '',
            'division' => $div,
            'district' => $dist,
            'upazila' => $o->upazila?->name ?? '',
            'payment' => $o->payment_method,
            'delivery' => $o->delivery_type,
            'status' => $o->status,
            'note' => $o->note ?? '',
            'by' => self::id($o->user_id),
            'at' => self::iso($o->created_at),
            'intakeId' => self::id($o->intake_id),
            'history' => $o->history->map(fn ($h) => [
                'status' => $h->status,
                'at' => self::iso($h->created_at),
                'by' => self::id($h->user_id),
                'note' => $h->note ?? '',
            ])->values()->all(),
            'parentId' => self::orderNo($o->parent_id),
            'revision' => (int) $o->revision,
            'courier' => $o->courier ?? '',
            'tracking' => $o->tracking_no ?? '',
            'payments' => $money ? $o->payments->map(fn ($p) => [
                'amount' => self::money($p->amount),
                'method' => $p->method,
                'at' => self::iso($p->paid_at),
                'by' => self::id($p->user_id),
                'note' => $p->note ?? '',
            ])->values()->all() : [],
        ];
    }

    public static function courtesy(CourtesyShipment $c): array
    {
        [$div, $dist] = self::place($c->district_id);

        return [
            'id' => (string) $c->id,
            'partnerId' => (string) $c->partner_id,
            'items' => $c->items->map(fn ($x) => ['bookId' => self::bookCode($x->book_id), 'qty' => (int) $x->qty])->values()->all(),
            'date' => $c->sent_on->format('Y-m-d'),
            'status' => $c->status,
            'tracking' => $c->tracking_no ?? '',
            'note' => $c->note ?? '',
            'address' => $c->address ?? '',
            'phone' => $c->phone ?? '',
            'division' => $div,
            'district' => $dist,
            'upazila' => $c->upazila?->name ?? '',
            'by' => self::id($c->user_id),
        ];
    }

    public static function complaint(Complaint $k): array
    {
        return [
            'id' => (string) $k->id,
            'partnerId' => (string) $k->partner_id,
            'orderId' => self::orderNo($k->order_id),
            'subject' => $k->subject,
            'detail' => $k->detail ?? '',
            'priority' => $k->priority,
            'status' => $k->status,
            'resolution' => $k->resolution ?? '',
            'at' => self::iso($k->created_at),
            'by' => self::id($k->user_id),
            'resolvedBy' => self::id($k->resolved_by),
            'resolvedAt' => self::iso($k->resolved_at),
        ];
    }

    public static function broadcast(Broadcast $b): array
    {
        return [
            'id' => (string) $b->id,
            'title' => $b->title,
            'message' => $b->message,
            'classes' => $b->classes ?? [],
            'recipients' => $b->recipients->map(fn ($r) => [
                'pid' => (string) $r->partner_id,
                'sent' => self::iso($r->sent_at),
            ])->values()->all(),
            'at' => self::iso($b->created_at),
            'by' => self::id($b->user_id),
        ];
    }

    public static function activity(ActivityLog $a): array
    {
        return [
            'id' => (string) $a->id,
            'at' => self::iso($a->created_at),
            'by' => self::id($a->user_id),
            'text' => $a->text,
        ];
    }
}
