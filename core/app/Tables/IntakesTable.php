<?php

namespace App\Tables;

use App\Models\Intake;
use Illuminate\Database\Eloquent\Builder;

class IntakesTable extends Table
{
    protected string $view = 'tables.intakes';

    protected array $sorts = ['date' => 'intakes.created_at'];

    protected string $defaultSort = 'date';

    protected function query(): Builder
    {
        $q = Intake::query()->select('intakes.*')
            ->with(['partner:id,name,phone,kind,district_id', 'partner.district:id,name', 'items.book:id,code,title', 'user:id,name', 'order:id,order_no'])
            ->join('partners', 'partners.id', '=', 'intakes.partner_id');

        $status = $this->request->input('status', 'waiting');
        if (in_array($status, ['waiting', 'placed', 'rejected'], true)) {
            $q->where('intakes.status', $status);
        }
        $this->search($q, ['partners.name', 'partners.institution', 'intakes.note'], 'partners.phone');

        return $q;
    }

    protected function isFiltered(): bool
    {
        return $this->str('q') !== '';
    }

    protected function extra(): array
    {
        return ['status' => $this->request->input('status', 'waiting')];
    }
}
