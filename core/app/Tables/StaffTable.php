<?php

namespace App\Tables;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class StaffTable extends Table
{
    protected string $view = 'tables.staff';

    protected array $sorts = ['name' => 'users.name', 'login' => 'users.last_login_at', 'calls' => 'calls_total', 'intakes' => 'intakes_total'];

    protected string $defaultSort = 'name';

    protected string $defaultDir = 'asc';

    protected function query(): Builder
    {
        $q = User::query()->select('users.*')->with('role')
            ->selectRaw('(select count(*) from calls c where c.user_id = users.id) as calls_total')
            ->selectRaw('(select count(*) from intakes i where i.user_id = users.id) as intakes_total');

        if ($role = (int) $this->request->input('role')) {
            $q->where('users.role_id', $role);
        }
        if (in_array($this->str('active'), ['0', '1'], true)) {
            $q->where('users.is_active', $this->str('active') === '1');
        }
        $this->search($q, ['users.name', 'users.username', 'users.email'], 'users.phone');

        return $q;
    }
}
