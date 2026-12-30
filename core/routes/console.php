<?php

use App\Services\Inventory;
use App\Services\StoreApiException;
use Illuminate\Support\Facades\Artisan;

/*
| englishmoja.com → book list + stock, from the command line (no cron/schedule:
| in the app the sync runs only from the “ওয়েবসাইট থেকে সিঙ্ক” button, which
| needs the stock.sync permission).
*/
Artisan::command('crm:sync-products {--stock-only : Only refresh stock, do not touch titles/prices}', function (Inventory $inventory) {
    if (! $inventory->configured()) {
        $this->error('CRM_API_TOKEN is not set in core/.env');

        return 1;
    }
    try {
        if ($this->option('stock-only')) {
            $this->info('Stock updated for '.$inventory->refreshStock().' books.');

            return 0;
        }
        $s = $inventory->syncProducts();
    } catch (StoreApiException $e) {
        $this->error($e->errorCode.': '.$e->getMessage());

        return 1;
    }
    $this->table(['products', 'new', 'updated', 'linked', 'skipped', 'unlinked books', 'stock rows'], [[
        $s['total'], $s['created'], $s['updated'], $s['linked'], $s['skipped'], $s['unlinked'], $s['stock'],
    ]]);

    return 0;
})->purpose('Sync books and stock from englishmoja.com');

/*
| Steadfast order status → CRM (same as the button on the courier report).
| cPanel cron example: php /home/USER/core/artisan crm:steadfast-sync
*/
Artisan::command('crm:steadfast-sync {--days=90 : Only orders placed in the last N days}', function (\App\Services\Steadfast $steadfast) {
    if (! $steadfast->configured()) {
        $this->error('STEADFAST_API_KEY / STEADFAST_SECRET_KEY are not set in core/.env');

        return 1;
    }
    $s = $steadfast->sync(null, max(1, (int) $this->option('days')));
    $this->table(['checked', 'delivered', 'shipped', 'cancelled', 'returned', 'no change', 'not in Steadfast'], [[
        $s['checked'], $s['delivered'], $s['shipped'], $s['cancelled'], $s['returned'], $s['same'], $s['notFound'],
    ]]);
    foreach ($s['changes'] as $c) {
        $this->line("{$c['order']}: {$c['steadfast']} → {$c['status']}");
    }

    return 0;
})->purpose('Update order status from Steadfast');
