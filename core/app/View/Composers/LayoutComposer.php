<?php

namespace App\View\Composers;

use App\Models\Book;
use App\Models\Call;
use App\Models\Complaint;
use App\Models\Intake;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

/**
 * Data for the signed-in shell: the sidebar (only items the user may open,
 * with live counts) and the notification panel.
 */
class LayoutComposer
{
    private static ?array $cache = null;

    public function compose(View $view): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        self::$cache ??= $this->build($user);
        $view->with(self::$cache);
    }

    private function build($user): array
    {
        $current = Route::currentRouteName();
        $counts = [
            'intakes' => fn () => Intake::query()->where('status', 'waiting')->count(),
            'complaints' => fn () => Complaint::query()->where('status', 'open')->count(),
        ];

        $nav = [];
        foreach (config('crm.nav') as $item) {
            if ($item['perms'] && ! collect($item['perms'])->contains(fn ($p) => $user->can($p))) {
                continue;
            }
            $patterns = array_merge([$item['route']], $item['also'] ?? []);
            $item['active'] = $current && collect($patterns)->contains(fn ($p) => $p === $current || ($p !== 'home' && str_ends_with($p, '*') && str_starts_with($current, rtrim($p, '*'))));
            $item['badge'] = isset($item['count']) ? ($counts[$item['count']])() : 0;
            $nav[$item['group']][] = $item;
        }

        return ['nav' => $nav, 'notifications' => $this->notifications($user), 'crmData' => self::clientData($user)];
    }

    /** Reference data the browser needs for forms (book lines, district pickers, permission checks). */
    public static function clientData($user): array
    {
        return [
            'base' => rtrim(url('/'), '/'),
            'perms' => $user->permissions(),
            'books' => Book::query()->where('is_active', true)->orderBy('sort_order')->orderBy('title')
                ->get(['id', 'code', 'title', 'category', 'price'])
                ->map(fn ($b) => ['id' => $b->code, 'title' => $b->title, 'cat' => (string) $b->category, 'price' => (float) $b->price])->all(),
            'divisions' => app(\App\Support\Geo::class)->map(),
            'upazilas' => app(\App\Support\Geo::class)->upazilas(),
            'classes' => \App\Models\ClassCategory::names(),
        ];
    }

    private function notifications($user): array
    {
        $out = [];
        $today = now()->toDateString();

        if ($user->can('calls.manage')) {
            Call::query()->with('partner:id,name')
                ->where('follow_up_done', false)->whereNotNull('follow_up_on')->whereDate('follow_up_on', '<=', $today)
                ->orderBy('follow_up_on')->limit(20)->get()
                ->each(function (Call $c) use (&$out, $today) {
                    if (! $c->partner) {
                        return;
                    }
                    $late = $c->follow_up_on->toDateString() < $today;
                    $out[] = [
                        'icon' => 'clock', 'tone' => $late ? 'r' : 'o',
                        'title' => ($late ? 'সময় পার হয়েছে' : 'আজ').' — '.$c->partner->name.'-কে ফলো-আপ',
                        'sub' => mb_substr($c->note, 0, 64),
                        'url' => route('calls.index', ['partner' => $c->partner_id]),
                    ];
                });
        }

        if ($user->can('complaints.manage')) {
            Complaint::query()->with('partner:id,name')->where('status', '!=', 'resolved')->where('priority', 'high')
                ->latest()->limit(10)->get()
                ->each(function (Complaint $k) use (&$out) {
                    $out[] = [
                        'icon' => 'alert', 'tone' => 'r',
                        'title' => 'জরুরি অভিযোগ — '.($k->partner->name ?? ''),
                        'sub' => $k->subject,
                        'url' => route('complaints.index'),
                    ];
                });
        }

        if ($user->can('intake.process')) {
            Intake::query()->with(['partner:id,name', 'user:id,name'])->withSum('items', 'qty')->where('status', 'waiting')
                ->latest()->limit(10)->get()
                ->each(function (Intake $i) use (&$out) {
                    $out[] = [
                        'icon' => 'inbox', 'tone' => '',
                        'title' => 'অর্ডার রিসিভ — '.($i->partner->name ?? ''),
                        'sub' => ($i->user->name ?? '—').' পাঠিয়েছেন · '.bn((int) $i->items_sum_qty).' কপি',
                        'url' => route('intakes.index'),
                    ];
                });
        }

        return $out;
    }
}
