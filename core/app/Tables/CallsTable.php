<?php

namespace App\Tables;

use App\Models\Call;
use Illuminate\Database\Eloquent\Builder;

/** Contact history: calls, WhatsApp, SMS and email. */
class CallsTable extends Table
{
    protected string $view = 'tables.calls';

    protected array $sorts = ['date' => 'calls.created_at', 'followup' => 'calls.follow_up_on'];

    protected string $defaultSort = 'date';

    public ?int $partnerId = null;

    protected function query(): Builder
    {
        $q = Call::query()->with(['partner:id,name,phone,kind,institution', 'user:id,name'])->select('calls.*')
            ->join('partners', 'partners.id', '=', 'calls.partner_id');

        if ($this->partnerId) {
            $q->where('calls.partner_id', $this->partnerId);
        }
        if (in_array($this->str('kind'), ['teacher', 'library'], true)) {
            $q->where('partners.kind', $this->str('kind'));
        }
        if (in_array($this->str('channel'), ['phone', 'whatsapp', 'sms', 'email'], true)) {
            $q->where('calls.channel', $this->str('channel'));
        }
        if ($this->str('pending') === '1') {
            $q->whereNotNull('calls.follow_up_on')->where('calls.follow_up_done', false);
        }
        if ($user = (int) $this->request->input('user')) {
            $q->where('calls.user_id', $user);
        }
        $this->month($q, 'calls.created_at');
        $this->search($q, ['partners.name', 'partners.institution', 'calls.note'], 'partners.phone');

        return $q;
    }

    protected function extra(): array
    {
        return ['compact' => (bool) $this->partnerId];
    }

    protected function csvHeader(): array
    {
        return ['তারিখ', 'নাম', 'নম্বর', 'ধরন', 'প্রতিষ্ঠান', 'মাধ্যম', 'দিক', 'নোট', 'ফলো-আপ', 'অবস্থা', 'কে লিখেছেন'];
    }

    protected function csvRow($c): array
    {
        return [
            $c->created_at?->format('Y-m-d H:i'), $c->partner?->name, $c->partner?->phone, label('kind', $c->partner?->kind),
            $c->partner?->institution, label('channel', $c->channel), label('direction', $c->direction), $c->note,
            $c->follow_up_on?->toDateString(), $c->follow_up_on ? ($c->follow_up_done ? 'সম্পন্ন' : 'বাকি') : '', $c->user?->name,
        ];
    }
}
