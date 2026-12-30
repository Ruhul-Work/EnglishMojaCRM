<?php

namespace App\Tables;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Builder;

class ActivityTable extends Table
{
    protected string $view = 'tables.activity';

    protected array $sorts = ['date' => 'activity_logs.created_at'];

    protected string $defaultSort = 'date';

    protected function query(): Builder
    {
        $q = ActivityLog::query()->with('user:id,name');
        if ($user = (int) $this->request->input('user')) {
            $q->where('user_id', $user);
        }
        if ($this->str('q') !== '') {
            $q->where('text', 'like', '%'.$this->str('q').'%');
        }
        $this->dateRange($q, 'activity_logs.created_at');

        return $q;
    }
}
