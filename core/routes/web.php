<?php

use App\Http\Controllers\Api;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Web;
use Illuminate\Support\Facades\Route;

/*
| Sign-in only — there is intentionally no registration route.
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:login')->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    /*
    |----------------------------------------------------------------------
    | Pages (Blade). Each list page loads its table rows from a ".table"
    | route as JSON, so filters, sorting and paging happen on the server.
    |----------------------------------------------------------------------
    */
    Route::get('/', [Web\DashboardController::class, 'index'])->name('home');
    Route::get('/search', [Web\SearchController::class, 'palette'])->name('search');
    Route::get('/search/partners', [Web\SearchController::class, 'partners'])->name('search.partners');
    Route::get('/search/orders', [Web\SearchController::class, 'orders'])->name('search.orders');
    Route::get('/account/password', [Web\AccountController::class, 'password'])->name('account.password');
    Route::get('/class-categories', [Api\ClassCategoryController::class, 'index'])->middleware('perm:partners.create,partners.update')->name('class-categories.index');
    Route::get('/stock/check', [Api\StockController::class, 'check'])->middleware('perm:orders.create,courtesy.manage,intake.create')->name('stock.check');

    Route::middleware('perm:calls.manage')->controller(Web\CallPageController::class)->group(function () {
        Route::get('/calls', 'index')->name('calls.index');
        Route::get('/calls/table', 'table')->name('calls.table');
        Route::get('/calls/export', 'export')->name('calls.export');
        Route::get('/calls/lookup', 'lookup')->name('calls.lookup');
        Route::get('/calls/panel/{partner}', 'panel')->name('calls.panel');
    });

    Route::controller(Web\IntakePageController::class)->group(function () {
        Route::get('/intake', 'index')->middleware('perm:intake.create,intake.process')->name('intakes.index');
        Route::get('/intake/table', 'table')->middleware('perm:intake.create,intake.process')->name('intakes.table');
        Route::get('/intake/create', 'create')->middleware('perm:intake.create')->name('intakes.create');
    });

    Route::controller(Web\OrderPageController::class)->group(function () {
        Route::get('/orders', 'index')->middleware('perm:orders.view')->name('orders.index');
        Route::get('/orders/table', 'table')->middleware('perm:orders.view')->name('orders.table');
        Route::get('/orders/export', 'export')->middleware('perm:orders.view')->name('orders.export');
        Route::get('/orders/new', 'create')->middleware('perm:orders.create,courtesy.manage')->name('orders.create');
        Route::get('/orders/{order}', 'show')->middleware('perm:orders.view')->where('order', 'EM-[0-9]+')->name('orders.show');
        Route::get('/orders/{order}/invoice', 'invoice')->middleware('perm:orders.view')->where('order', 'EM-[0-9]+')->name('orders.invoice');
        Route::get('/orders/{order}/edit', 'edit')->middleware('perm:orders.update')->where('order', 'EM-[0-9]+')->name('orders.edit');
        Route::get('/orders/{order}/return','returnForm')->middleware('perm:orders.update')->where('order', 'EM-[0-9]+')->name('orders.return');
    });

    Route::controller(Web\PartnerPageController::class)->group(function () {
        Route::get('/teachers', 'teachers')->name('teachers.index');
        Route::get('/libraries', 'libraries')->name('libraries.index');
        Route::get('/partners/table', 'table')->name('partners.table');
        Route::get('/partners/export', 'export')->name('partners.export');
        Route::get('/partners/create', 'create')->middleware('perm:partners.create')->name('partners.create');
        Route::get('/partners/{partner}', 'show')->whereNumber('partner')->name('partners.show');
        Route::get('/partners/{partner}/edit', 'edit')->middleware('perm:partners.update')->whereNumber('partner')->name('partners.edit');
        Route::get('/partners/{partner}/export', 'exportOne')->whereNumber('partner')->name('partners.export-one');
        Route::get('/partners/{partner}/whatsapp', 'whatsapp')->whereNumber('partner')->name('partners.whatsapp');
        Route::get('/partners/{partner}/orders', 'orders')->whereNumber('partner')->name('partners.orders');
        Route::get('/partners/{partner}/calls', 'calls')->whereNumber('partner')->name('partners.calls');
        Route::get('/partners/{partner}/courtesy', 'courtesy')->whereNumber('partner')->name('partners.courtesy');
    });

    Route::middleware('perm:whatsapp.send')->controller(Web\WhatsAppController::class)->group(function () {
        Route::get('/teachers/whatsapp', 'index')->name('whatsapp.index');
        Route::get('/teachers/whatsapp/audience', 'audience')->name('whatsapp.audience');
        Route::get('/teachers/whatsapp/history', 'history')->name('whatsapp.history');
        Route::get('/teachers/whatsapp/{broadcast}', 'show')->whereNumber('broadcast')->name('whatsapp.show');
    });

    Route::controller(Web\CourtesyPageController::class)->group(function () {
        Route::get('/courtesy', 'index')->name('courtesy.index');
        Route::get('/courtesy/table', 'table')->name('courtesy.table');
        Route::get('/courtesy/ratio', 'ratio')->name('courtesy.ratio');
        Route::get('/courtesy/create', 'create')->middleware('perm:courtesy.manage')->name('courtesy.create');
        Route::get('/courtesy/{courtesy}/edit', 'edit')->whereNumber('courtesy')->middleware('perm:courtesy.manage')->name('courtesy.edit');
    });

    Route::middleware('perm:complaints.manage')->controller(Web\ComplaintPageController::class)->group(function () {
        Route::get('/complaints', 'index')->name('complaints.index');
        Route::get('/complaints/table', 'table')->name('complaints.table');
        Route::get('/complaints/create', 'create')->name('complaints.create');
        Route::get('/complaints/{complaint}/edit', 'edit')->whereNumber('complaint')->name('complaints.edit');
    });

    Route::middleware('perm:reports.view')->controller(Web\ReportController::class)->group(function () {
        Route::get('/reports/sales', 'sales')->name('reports.sales');
        Route::get('/reports/books', 'books')->name('reports.books');
        Route::get('/reports/dues', 'dues')->name('reports.dues');
        Route::get('/reports/courtesy', 'courtesy')->name('reports.courtesy');
        Route::get('/reports/staff', 'staff')->name('reports.staff');
        Route::get('/reports/courier', 'courier')->name('reports.courier');
        Route::get('/reports/courier/table', 'courierTable')->name('reports.courier.table');
        Route::get('/reports/courier/export', 'courierExport')->name('reports.courier.export');
        Route::get('/reports/sales/books', 'salesBooks')->name('reports.sales.books');
        Route::get('/reports/sales/export', 'salesExport')->name('reports.sales.export');
        Route::get('/reports/top-partners', 'top')->name('reports.top');
        Route::get('/reports/top-partners/table', 'topTable')->name('reports.top.table');
        Route::get('/reports/geography', 'geo')->name('reports.geo');
        Route::get('/reports/geography/districts', 'geoDistricts')->name('reports.geo.districts');
    });

    Route::middleware('perm:books.manage,stock.sync')->controller(Web\BookPageController::class)->group(function () {
        Route::get('/books', 'index')->name('books.index');
        Route::get('/books/table', 'table')->name('books.table');
        Route::get('/books/create', 'create')->middleware('perm:books.manage')->name('books.create');
        Route::get('/books/{book}/edit', 'edit')->middleware('perm:books.manage')->whereNumber('book')->name('books.edit');
        Route::get('/books/operations', 'operations')->name('books.operations');
    });

    Route::controller(Web\StaffPageController::class)->group(function () {
        Route::get('/staff', 'index')->middleware('perm:staff.manage,roles.manage,activity.view')->name('staff.index');
        Route::get('/staff/table', 'table')->middleware('perm:staff.manage')->name('staff.table');
        Route::get('/staff/create', 'create')->middleware('perm:staff.manage')->name('staff.create');
        Route::get('/staff/{user}/edit', 'edit')->middleware('perm:staff.manage')->whereNumber('user')->name('staff.edit');
        Route::get('/staff/activity', 'activity')->middleware('perm:activity.view')->name('staff.activity');
        Route::get('/roles/create', 'createRole')->middleware('perm:roles.manage')->name('roles.create');
        Route::get('/roles/{role}/edit', 'editRole')->middleware('perm:roles.manage')->whereNumber('role')->name('roles.edit');
    });

    /*
    |----------------------------------------------------------------------
    | JSON endpoints that change data (session + CSRF protected).
    |----------------------------------------------------------------------
    */
    Route::prefix('api')->middleware('throttle:api')->group(function () {
        Route::put('/account/password', [Api\AccountController::class, 'password']);

        Route::post('/partners', [Api\PartnerController::class, 'store'])->can('partners.create');
        Route::post('/class-categories', [Api\ClassCategoryController::class, 'store'])->middleware('perm:partners.create,partners.update');
        Route::put('/class-categories', [Api\ClassCategoryController::class, 'save'])->can('partners.update');
        Route::post('/partners/{partner}', [Api\PartnerController::class, 'update'])->can('partners.update');
        Route::get('/partners/{partner}/documents/{document}', [Api\PartnerController::class, 'document'])->name('partners.documents.show');
        Route::delete('/partners/{partner}/documents/{document}', [Api\PartnerController::class, 'destroyDocument'])->can('partners.update');

        Route::post('/calls', [Api\CallController::class, 'store'])->can('calls.manage');
        Route::patch('/calls/{call}/done', [Api\CallController::class, 'done'])->can('calls.manage');

        Route::post('/intakes', [Api\IntakeController::class, 'store'])->can('intake.create');
        Route::patch('/intakes/{intake}/reject', [Api\IntakeController::class, 'reject'])->can('intake.process');

        Route::post('/orders', [Api\OrderController::class, 'store'])->can('orders.create');
        Route::put('/orders/{order}', [Api\OrderController::class, 'update'])->can('orders.update');
        Route::patch('/orders/{order}/status', [Api\OrderController::class, 'status'])->can('orders.update');
        Route::post('/orders/{order}/refund', [Api\OrderController::class, 'refund'])->can('orders.update');
        Route::post('/orders/{order}/payments', [Api\OrderController::class, 'payment'])->can('orders.update');
        Route::patch('/orders/{order}/courier', [Api\OrderController::class, 'courier'])->can('orders.update');
        Route::post('/courier/steadfast-sync', [Api\OrderController::class, 'steadfastSync'])->can('orders.update');
        Route::post('/upazilas', [Api\UpazilaController::class, 'store'])->middleware('perm:partners.create,partners.update,orders.create,courtesy.manage');

        Route::post('/courtesy', [Api\CourtesyController::class, 'store'])->can('courtesy.manage');
        Route::patch('/courtesy/{courtesy}/status', [Api\CourtesyController::class, 'status'])->can('courtesy.manage');
        Route::put('/courtesy/{courtesy}', [Api\CourtesyController::class, 'update'])->can('courtesy.manage');
        Route::delete('/courtesy/{courtesy}', [Api\CourtesyController::class, 'destroy'])->can('courtesy.manage');

        Route::post('/complaints', [Api\ComplaintController::class, 'store'])->can('complaints.manage');
        Route::patch('/complaints/{complaint}', [Api\ComplaintController::class, 'update'])->can('complaints.manage');
        Route::post('/complaints/{complaint}/updates', [Api\ComplaintController::class, 'addUpdate'])->can('complaints.manage');

        Route::post('/broadcasts', [Api\BroadcastController::class, 'store'])->can('whatsapp.send');
        Route::post('/broadcasts/{broadcast}/send/{partner}', [Api\BroadcastController::class, 'send'])->can('whatsapp.send');

        Route::post('/books', [Api\BookController::class, 'store'])->can('books.manage');
        Route::put('/books/{book}', [Api\BookController::class, 'update'])->can('books.manage');

        // englishmoja.com product sync and stock (App\Services\Inventory)
        Route::post('/stock/sync', [Api\StockController::class, 'sync'])->can('stock.sync');
        Route::post('/stock/refresh', [Api\StockController::class, 'refresh'])->can('stock.sync');
        Route::post('/stock/operations/{operation}/retry', [Api\StockController::class, 'retry'])->middleware('perm:orders.update,courtesy.manage,books.manage,stock.sync');
        Route::post('/orders/{order}/returns', [Api\StockController::class, 'returns'])->can('orders.update');

        Route::post('/staff', [Api\StaffController::class, 'store'])->can('staff.manage');
        Route::put('/staff/{user}', [Api\StaffController::class, 'update'])->can('staff.manage');
        Route::patch('/staff/{user}/toggle', [Api\StaffController::class, 'toggle'])->can('staff.manage');

        Route::post('/roles', [Api\RoleController::class, 'store'])->can('roles.manage');
        Route::put('/roles/{role}', [Api\RoleController::class, 'update'])->can('roles.manage');
        Route::delete('/roles/{role}', [Api\RoleController::class, 'destroy'])->can('roles.manage');
    });
});
