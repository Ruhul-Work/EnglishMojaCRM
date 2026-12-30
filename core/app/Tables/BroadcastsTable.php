<?php

namespace App\Tables;

use App\Models\Broadcast;
use Illuminate\Database\Eloquent\Builder;

class BroadcastsTable extends Table
{
    protected string $view = 'tables.broadcasts';

    protected array $sorts = ['date' => 'broadcasts.created_at'];

    protected string $defaultSort = 'date';

    protected function query(): Builder
    {
        $q = Broadcast::query()->with('user:id,name')
            ->withCount(['recipients', 'recipients as sent_count' => fn ($r) => $r->whereNotNull('sent_at')]);
        if ($this->str('q') !== '') {
            $q->where(fn ($w) => $w->where('title', 'like', '%'.$this->str('q').'%')->orWhere('message', 'like', '%'.$this->str('q').'%'));
        }

        return $q;
    }
}
