<?php

use App\Http\Controllers\ReportExportController;
use App\Livewire\Activity\Index as ActivityIndex;
use App\Livewire\Adjustments\Index as AdjustmentsIndex;
use App\Livewire\Dashboard;
use App\Livewire\Labels\Index as LabelsIndex;
use App\Livewire\Master\Categories;
use App\Livewire\Master\Customers;
use App\Livewire\Master\Locations;
use App\Livewire\Master\Suppliers;
use App\Livewire\Master\Units;
use App\Livewire\Master\Warehouses;
use App\Livewire\Movements\Index as MovementsIndex;
use App\Livewire\Products\Form as ProductForm;
use App\Livewire\Products\Index as ProductsIndex;
use App\Livewire\Products\Show as ProductShow;
use App\Livewire\PurchaseOrders\Form as PoForm;
use App\Livewire\PurchaseOrders\Index as PoIndex;
use App\Livewire\PurchaseOrders\Show as PoShow;
use App\Livewire\Reorder\Index as ReorderIndex;
use App\Livewire\Reports\Index as ReportsIndex;
use App\Livewire\Reports\Show as ReportShow;
use App\Livewire\SalesOrders\Form as SoForm;
use App\Livewire\SalesOrders\Index as SoIndex;
use App\Livewire\SalesOrders\Show as SoShow;
use App\Livewire\Scan\Index as ScanIndex;
use App\Livewire\Stocktakes\Index as StocktakesIndex;
use App\Livewire\Stocktakes\Show as StocktakeShow;
use App\Livewire\Tokens\Index as TokensIndex;
use App\Livewire\Transfers\Index as TransfersIndex;
use App\Livewire\Users\Index as UsersIndex;
use App\Livewire\Notifications\Index as NotificationsIndex;
use App\Livewire\Returns\Form as ReturnForm;
use App\Livewire\Returns\Index as ReturnsIndex;
use App\Livewire\Returns\Show as ReturnShow;
use App\Livewire\Settings\Index as SettingsIndex;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

Route::get('locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['en', 'ar'], true), 404);
    session(['locale' => $locale]);
    auth()->user()?->update(['locale' => $locale]);

    return redirect()->back(fallback: '/');
})->name('locale');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', Dashboard::class)->name('dashboard');
    Route::get('scan', ScanIndex::class)->name('scan.index');

    Route::get('categories', Categories::class)->name('categories.index');
    Route::get('units', Units::class)->name('units.index');
    Route::get('labels', LabelsIndex::class)->name('labels.index');
    Route::get('products', ProductsIndex::class)->name('products.index');
    Route::get('products/create', ProductForm::class)->name('products.create');
    Route::get('products/{product}', ProductShow::class)->whereNumber('product')->name('products.show');
    Route::get('products/{product}/edit', ProductForm::class)->name('products.edit');

    Route::get('warehouses', Warehouses::class)->name('warehouses.index');
    Route::get('locations', Locations::class)->name('locations.index');
    Route::get('movements', MovementsIndex::class)->name('movements.index');
    Route::get('adjustments', AdjustmentsIndex::class)->name('adjustments.index');
    Route::get('transfers', TransfersIndex::class)->name('transfers.index');
    Route::get('stocktakes', StocktakesIndex::class)->name('stocktakes.index');
    Route::get('stocktakes/{stocktake}', StocktakeShow::class)->name('stocktakes.show');

    Route::get('suppliers', Suppliers::class)->name('suppliers.index');
    Route::get('purchase-orders', PoIndex::class)->name('purchase-orders.index');
    Route::get('purchase-orders/create', PoForm::class)->name('purchase-orders.create');
    Route::get('purchase-orders/{order}', PoShow::class)->whereNumber('order')->name('purchase-orders.show');
    Route::get('purchase-orders/{order}/edit', PoForm::class)->name('purchase-orders.edit');
    Route::get('reorder', ReorderIndex::class)->name('reorder.index');

    Route::get('customers', Customers::class)->name('customers.index');
    Route::get('sales-orders', SoIndex::class)->name('sales-orders.index');
    Route::get('sales-orders/create', SoForm::class)->name('sales-orders.create');
    Route::get('sales-orders/{order}', SoShow::class)->whereNumber('order')->name('sales-orders.show');
    Route::get('sales-orders/{order}/edit', SoForm::class)->name('sales-orders.edit');

    Route::get('returns', ReturnsIndex::class)->name('returns.index');
    Route::get('returns/create', ReturnForm::class)->name('returns.create');
    Route::get('returns/{return}', ReturnShow::class)->whereNumber('return')->name('returns.show');

    Route::get('notifications', NotificationsIndex::class)->name('notifications.index');
    Route::get('settings', SettingsIndex::class)->middleware('can:settings.manage')->name('settings.index');
    Route::get('settings/backups/{file}', [\App\Http\Controllers\BackupController::class, 'download'])->middleware('can:settings.manage')->name('settings.backup.download');

    Route::get('reports', ReportsIndex::class)->name('reports.index');
    Route::get('reports/{type}', ReportShow::class)->name('reports.show');
    Route::get('reports/{type}/export/{format}', ReportExportController::class)->name('reports.export');
    Route::get('activity', ActivityIndex::class)->name('activity.index');

    Route::get('users', UsersIndex::class)->middleware('can:users.manage')->name('users.index');
    Route::get('api-tokens', TokensIndex::class)->middleware('can:api.use')->name('tokens.index');
});

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';
