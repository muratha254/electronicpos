<?php

use App\Http\Controllers\{
    DashboardController,
    KategoriController,
    LaporanController,
    ProdukController,
    MemberController,
    CustomerAccountController,
    PengeluaranController,
    PembelianController,
    PembelianDetailController,
    PenjualanController,
    PenjualanDetailController,
    SettingController,
    SupplierController,
    UserController,
    ShopController,
    PaymentController,
    PaymentItemController,
    InvoiceController,
    ReportController,
    AccountController,
    DailyCashController,
    SalesReportController,
    EmployeeController,
    PayrollController,
    PayrollSettingsController,
    PurchaseOrderController,
    GoodsReceivedController,
    DriverCommissionController,
    CategoryPackTypeController,
    PrescriptionController,
    MarketplaceReturnController,
    MarketplaceSaleItemController,
    MarketplaceImportController
};
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return redirect()->route('login');
});

Route::group(['middleware' => 'auth'], function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Read-only product catalog (sales / inventory staff) — must be registered before /produk/{id} routes
    Route::get('/produk/catalog', [ProdukController::class, 'catalog'])->name('produk.catalog');
    Route::get('/produk/catalog/data', [ProdukController::class, 'catalogData'])->name('produk.catalog.data');
    Route::put('/produk/{id}/image', [ProdukController::class, 'updateImage'])->name('produk.update_image');
    Route::get('/produk/image/{path}', [ProdukController::class, 'image'])
        ->where('path', '.*')
        ->name('produk.image');

    // Shop switching routes
    Route::get('/shop-switch/current', [\App\Http\Controllers\ShopSwitchController::class, 'current'])->name('shop.current');
    Route::get('/shop-switch/available', [\App\Http\Controllers\ShopSwitchController::class, 'available'])->name('shop.available');
    Route::post('/shop-switch/{shopId}', [\App\Http\Controllers\ShopSwitchController::class, 'switch'])->name('shop.switch');

    // Marketplace + shared sales/inventory routes (not purchase orders — those are admin-only below)
    Route::middleware(['permission:sales.read|inventory.read'])->group(function () {
        Route::get('/marketplace-returns/lookup-sale', [MarketplaceReturnController::class, 'lookupSale'])->name('marketplace-returns.lookup-sale');
        Route::post('/marketplace-returns/from-pos-sale', [MarketplaceReturnController::class, 'storeFromPosSale'])->name('marketplace-returns.from-pos-sale');
        Route::get('/marketplace-returns', [MarketplaceReturnController::class, 'index'])->name('marketplace-returns.index');
        Route::post('/marketplace-returns', [MarketplaceReturnController::class, 'store'])->name('marketplace-returns.store');
        Route::post('/marketplace-returns/{id}/approve', [MarketplaceReturnController::class, 'approve'])->name('marketplace-returns.approve');
        Route::post('/marketplace-returns/{id}/reject', [MarketplaceReturnController::class, 'reject'])->name('marketplace-returns.reject');
        Route::post('/marketplace-returns/{id}/refunded', [MarketplaceReturnController::class, 'markRefunded'])->name('marketplace-returns.refunded');

        Route::get('/marketplace-sales', [MarketplaceSaleItemController::class, 'index'])->name('marketplace-sales.index');
        Route::post('/marketplace-sales', [MarketplaceSaleItemController::class, 'store'])->name('marketplace-sales.store');
        Route::post('/marketplace-sales/{id}/delivered', [MarketplaceSaleItemController::class, 'markDelivered'])->name('marketplace-sales.delivered');
        Route::post('/marketplace-sales/{id}/issue', [MarketplaceSaleItemController::class, 'reportIssue'])->name('marketplace-sales.issue');

        Route::get('/marketplace-import', [MarketplaceImportController::class, 'index'])->name('marketplace-import.index');
        Route::post('/marketplace-import', [MarketplaceImportController::class, 'store'])->name('marketplace-import.store');
        Route::get('/marketplace-import/sales-report', [MarketplaceImportController::class, 'salesReport'])->name('marketplace-import.sales-report');
        Route::get('/marketplace-import/sales-report/pdf', [MarketplaceImportController::class, 'salesReportPdf'])->name('marketplace-import.sales-report-pdf');
        Route::get('/marketplace-import/inventory-logs', [MarketplaceImportController::class, 'inventoryLogs'])->name('marketplace-import.inventory-logs');

        Route::get('/member/data', [MemberController::class, 'data'])->name('member.data');
        Route::post('/member/cetak-member', [MemberController::class, 'cetakMember'])->name('member.cetak_member');
        Route::resource('/member', MemberController::class);

        Route::get('/customers/search', [CustomerAccountController::class, 'search'])->name('customers.search');
        Route::post('/customers/quick-store', [CustomerAccountController::class, 'quickStore'])->name('customers.quick-store');
        Route::get('/customers/outstanding', [CustomerAccountController::class, 'outstanding'])->name('customers.outstanding');
        Route::get('/customers/payments', [CustomerAccountController::class, 'payments'])->name('customers.payments');
        Route::get('/customers/{id}/pay', [CustomerAccountController::class, 'payForm'])->name('customers.pay');
        Route::post('/customers/{id}/pay', [CustomerAccountController::class, 'recordPayment'])->name('customers.pay.store');
        Route::get('/customers/{id}', [CustomerAccountController::class, 'show'])->name('customers.show');
        Route::get('/customers', [MemberController::class, 'index'])->name('customers.index');
    });

    // Purchase orders: administrators only (create, list, receive, approve)
    Route::middleware(['admin.like'])->group(function () {
        Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');
        Route::get('/purchase-orders/export-pdf', [PurchaseOrderController::class, 'exportFilteredPdf'])->name('purchase-orders.export-pdf');
        Route::get('/purchase-orders/create', [PurchaseOrderController::class, 'createMulti'])->name('purchase-orders.create');
        Route::post('/purchase-orders/store-multi', [PurchaseOrderController::class, 'storeMulti'])->name('purchase-orders.store-multi');
        Route::get('/purchase-orders/{batch}/edit', [PurchaseOrderController::class, 'editMulti'])->name('purchase-orders.edit');
        Route::put('/purchase-orders/{batch}', [PurchaseOrderController::class, 'updateMulti'])->name('purchase-orders.update');
        Route::delete('/purchase-orders/{batch}', [PurchaseOrderController::class, 'destroy'])->name('purchase-orders.destroy');
        Route::get('/purchase-orders/batches/{batch}/supplier-slip-pdf', [PurchaseOrderController::class, 'supplierSlipPdf'])->name('purchase-orders.batches.supplier-slip-pdf');
        Route::get('/purchase-orders/batches/{batch}/supplier-share-payload', [PurchaseOrderController::class, 'supplierSharePayload'])->name('purchase-orders.batches.supplier-share-payload');
        Route::post('/purchase-orders/combined-supplier-share', [PurchaseOrderController::class, 'combinedSupplierSharePayload'])->name('purchase-orders.combined-supplier-share');
        Route::post('/purchase-orders/combined-supplier-pdf', [PurchaseOrderController::class, 'combinedSupplierSlipPdf'])->name('purchase-orders.combined-supplier-pdf');
        Route::get('/purchase-orders/batches/data', [PurchaseOrderController::class, 'batchData'])->name('purchase-orders.batches.data');
        Route::get('/purchase-order-batches/{batch}', [GoodsReceivedController::class, 'show'])->name('purchase-orders.batches.show');
        Route::post('/purchase-orders/batches/{batch}/status', [PurchaseOrderController::class, 'updateBatchStatus'])->name('purchase-orders.batches.status');
        Route::post('/purchase-orders/batches/{batch}/items/{item}/approval', [PurchaseOrderController::class, 'updateBatchItemApproval'])->name('purchase-orders.batches.items.approval');
        Route::get('/purchase-orders/receive', [GoodsReceivedController::class, 'index'])->name('purchase-orders.receive-page');
        Route::get('/purchase-orders/receive-page', [GoodsReceivedController::class, 'index']);
        Route::get('/purchase-orders/received', [GoodsReceivedController::class, 'history'])->name('purchase-orders.received.index');
        Route::get('/purchase-orders/received/{receipt}', [GoodsReceivedController::class, 'showReceipt'])->name('purchase-orders.received.show');
        Route::post('/purchase-order-batches/{batch}/receive', [GoodsReceivedController::class, 'store'])->name('purchase-orders.batches.receive');
    });

    // POS product search endpoint: define early to avoid conflict with /produk/{id} resource route.
    // Keep under auth only to prevent middleware mismatch from breaking Select2 AJAX.
    Route::get('/produk/list', [ProdukController::class, 'getProducts'])->name('produk.list');

    // Inventory module (admins or users with inventory.read)
    Route::middleware(['permission:inventory.read'])->group(function () {
        Route::get('/kategori/data', [KategoriController::class, 'data'])->name('kategori.data');
        Route::resource('/kategori', KategoriController::class);

        // Category management
        Route::get('/category-pack-type', [CategoryPackTypeController::class, 'index'])->name('category-pack-type.index');
        Route::get('/category-pack-type/category/data', [CategoryPackTypeController::class, 'categoryData'])->name('category-pack-type.category.data');
        Route::post('/category-pack-type/category', [CategoryPackTypeController::class, 'storeCategory'])->name('category-pack-type.category.store');
        Route::get('/category-pack-type/category/{id}', [CategoryPackTypeController::class, 'showCategory'])->name('category-pack-type.category.show');
        Route::put('/category-pack-type/category/{id}', [CategoryPackTypeController::class, 'updateCategory'])->name('category-pack-type.category.update');
        Route::delete('/category-pack-type/category/{id}', [CategoryPackTypeController::class, 'destroyCategory'])->name('category-pack-type.category.destroy');

        Route::get('/produk/data', [ProdukController::class, 'data'])->name('produk.data');
        Route::get('/produk/export-stocktake-pdf', [ProdukController::class, 'exportStocktakePdf'])->name('produk.export.stocktake-pdf');
        Route::get('/produk/export-product-list-pdf', [ProdukController::class, 'exportProductListPdf'])->name('produk.export.product-list-pdf');
        // Product Transfer Routes (must come before {id} routes to avoid conflicts)
        Route::get('/produk/{productId}/transfer', [\App\Http\Controllers\ProductTransferController::class, 'showTransferForm'])->name('produk.transfer.show');
        Route::post('/produk/{productId}/transfer', [\App\Http\Controllers\ProductTransferController::class, 'transfer'])->name('produk.transfer');
        Route::post('/produk/bulk-transfer', [\App\Http\Controllers\ProductTransferController::class, 'bulkTransfer'])->name('produk.bulk_transfer');
        Route::get('/produk/{id}/history', [ProdukController::class, 'history'])->name('produk.history');
        Route::get('/produk/{id}/bin-card', [ProdukController::class, 'binCard'])->name('produk.bin-card');
        Route::get('/produk/restock-page', [ProdukController::class, 'restockPage'])->name('produk.restock_page');
        Route::post('/produk/restock', [ProdukController::class, 'restock'])->name('produk.restock');
        Route::get('/produk/stock-adjustment-page', [ProdukController::class, 'stockAdjustmentPage'])->name('produk.stock_adjustment_page');
        Route::post('/produk/stock-adjustment', [ProdukController::class, 'stockAdjustment'])->name('produk.stock_adjustment');
        Route::get('/produk/import/template', [ProdukController::class, 'downloadImportTemplate'])->name('produk.import.template');
        Route::post('/produk/import', [ProdukController::class, 'importFromExcel'])->name('produk.import');
        Route::post('/produk/delete-selected', [ProdukController::class, 'deleteSelected'])->name('produk.delete_selected');
        Route::post('/produk/merge', [ProdukController::class, 'mergeProducts'])->name('produk.merge');
        Route::get('/produk/merge-search', [ProdukController::class, 'mergeSearch'])->name('produk.merge.search');
        Route::post('/produk/cetak-barcode', [ProdukController::class, 'cetakBarcode'])->name('produk.cetak_barcode');
        Route::get('/produk/incomplete', [ProdukController::class, 'incompleteIndex'])->name('produk.incomplete');
        Route::get('/produk/incomplete/data', [ProdukController::class, 'incompleteData'])->name('produk.incomplete.data');
        Route::get('/produk/incomplete/count', [ProdukController::class, 'incompleteCount'])->name('produk.incomplete.count');
        Route::get('/produk/low-stock/count', [ProdukController::class, 'lowStockCount'])->name('produk.low_stock.count');
        Route::get('/produk/out-of-stock', [ProdukController::class, 'outOfStockIndex'])->name('produk.out_of_stock');
        Route::get('/produk/out-of-stock/data', [ProdukController::class, 'outOfStockData'])->name('produk.out_of_stock.data');
        Route::get('/produk/out-of-stock/count', [ProdukController::class, 'outOfStockCount'])->name('produk.out_of_stock.count');
        Route::resource('/produk', ProdukController::class);

        Route::get('/shop/data', [ShopController::class, 'data'])->name('shop.data');
        Route::get('/shop/{shop}/products', [ShopController::class, 'products'])->name('shop.products');
        Route::get('/shop/{shop}/products/data', [ShopController::class, 'productsData'])->name('shop.products.data');
        Route::get('/shop/{shop}/products/{product}/history', [ShopController::class, 'productHistory'])->name('shop.products.history');
        Route::get('/shop/{shop}/products/{product}/history/print', [ShopController::class, 'productHistoryPrint'])->name('shop.products.history.print');
        Route::resource('/shop', ShopController::class);

        Route::get('/warehouse', [\App\Http\Controllers\WarehouseController::class, 'index'])->name('warehouse.index');
        Route::get('/warehouse/stock/data', [\App\Http\Controllers\WarehouseController::class, 'stockData'])->name('warehouse.stock.data');
        Route::get('/warehouse/transfer', [\App\Http\Controllers\WarehouseController::class, 'transferForm'])->name('warehouse.transfer');
        Route::post('/warehouse/transfer', [\App\Http\Controllers\WarehouseController::class, 'transferStore'])->name('warehouse.transfer.store');
        Route::get('/warehouse/products/search', [\App\Http\Controllers\WarehouseController::class, 'searchWarehouseProducts'])->name('warehouse.products.search');
        Route::get('/warehouse/retail-products/search', [\App\Http\Controllers\WarehouseController::class, 'searchRetailProducts'])->name('warehouse.retail_products.search');
        Route::get('/warehouse/trace', [\App\Http\Controllers\WarehouseController::class, 'trace'])->name('warehouse.trace');
        Route::get('/warehouse/trace/locations', [\App\Http\Controllers\WarehouseController::class, 'traceLocations'])->name('warehouse.trace.locations');
        Route::get('/warehouse/trace/movements-json', [\App\Http\Controllers\WarehouseController::class, 'traceMovementsJson'])->name('warehouse.trace.movements_json');
        Route::get('/warehouse/work-here', [\App\Http\Controllers\WarehouseController::class, 'workHere'])->name('warehouse.work_here');
        Route::get('/warehouse/add-products', [\App\Http\Controllers\WarehouseController::class, 'addProductsToStore'])->name('warehouse.add_products');

        Route::get('/supplier/data', [SupplierController::class, 'data'])->name('supplier.data');
        Route::get('/supplier/{id}/consignment', [SupplierController::class, 'consignment'])->name('supplier.consignment');
        Route::get('/supplier/{id}/consignment/export-pdf', [SupplierController::class, 'exportPaidItemsPdf'])->name('supplier.consignment.export-pdf');
        Route::get('/supplier/{id}/consignment/export-excel', [SupplierController::class, 'exportPaidItemsExcel'])->name('supplier.consignment.export-excel');
        Route::get('/supplier/withdrawal', [SupplierController::class, 'withdrawalIndex'])->name('supplier.withdrawal.index');
        Route::get('/supplier/{id}/withdrawal', [SupplierController::class, 'withdrawal'])->name('supplier.withdrawal');
        Route::get('/supplier/{id}/withdrawal/products', [SupplierController::class, 'getWithdrawalProducts'])->name('supplier.withdrawal.products');
        Route::post('/supplier/withdrawal/process', [SupplierController::class, 'processWithdrawal'])->name('supplier.withdrawal.process');
        Route::get('/supplier/{id}/withdrawal/history', [SupplierController::class, 'withdrawalHistory'])->name('supplier.withdrawal.history');
        Route::get('/supplier/withdrawals/list', [SupplierController::class, 'withdrawals'])->name('supplier.withdrawals');
        Route::get('/supplier/withdrawals/data', [SupplierController::class, 'withdrawalsData'])->name('supplier.withdrawals.data');
        Route::get('/supplier/withdrawals/export-pdf', [SupplierController::class, 'exportWithdrawalsPdf'])->name('supplier.withdrawals.export-pdf');
        Route::resource('/supplier', SupplierController::class);

        // Backup
        Route::get('/backup', [\App\Http\Controllers\BackupController::class, 'index'])->name('backup.index');
        Route::post('/backup/run', [\App\Http\Controllers\BackupController::class, 'run'])->name('backup.run');
        Route::get('/backup/download/{filename}', [\App\Http\Controllers\BackupController::class, 'download'])->name('backup.download');

        Route::get('/invoice/data', [InvoiceController::class, 'data'])->name('invoice.data');
        Route::resource('/invoice', InvoiceController::class);

        // Sales by Shop
        Route::get('/reports/sales-by-shop', [\App\Http\Controllers\ReportController::class, 'salesByShop'])->name('reports.sales-by-shop');
        Route::get('/reports/sales-by-shop/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportSalesByShopPdf'])->name('reports.sales-by-shop.export-pdf');
    });

    // Consignment module
    Route::middleware(['permission:consignment.read'])->group(function () {
        Route::get('/payment/data', [PaymentController::class, 'data'])->name('payment.data');
        Route::get('/payment/consignments', [PaymentController::class, 'consignmentOverview'])->name('payment.consignments');
        Route::get('/payment/consignments/data', [PaymentController::class, 'consignmentOverviewData'])->name('payment.consignments.data');
        Route::get('/payment/consignments/export-pdf', [PaymentController::class, 'exportConsignmentsPdf'])->name('payment.consignments.export-pdf');
        Route::get('/payment/consignments/export-excel', [PaymentController::class, 'exportConsignmentsExcel'])->name('payment.consignments.export-excel');
        Route::get('/payment/pending', [PaymentController::class, 'pendingConsignments'])->name('payment.pending');
        Route::get('/payment/pending/data', [PaymentController::class, 'pendingConsignmentsData'])->name('payment.pending.data');
        Route::get('/payment/pending/export-pdf', [PaymentController::class, 'exportPendingConsignmentsPdf'])->name('payment.pending.export-pdf');
        Route::get('/payment/suppliers/pending', [PaymentController::class, 'suppliersWithPendingPayments'])->name('payment.suppliers.pending');
        Route::get('/payment/{id}/details', [PaymentController::class, 'paymentDetails'])->name('payment.details');
        Route::get('/payment/{id}/view', [PaymentController::class, 'viewPayment'])->name('payment.view');
        Route::get('/payment/export-pdf', [PaymentController::class, 'exportPaymentsPdf'])->name('payments.export-pdf');
        Route::get('/payment/{id}/export-pdf', [PaymentController::class, 'exportPaymentPdf'])->name('payment.export-pdf');
        Route::get('/payment/{id}/export-excel', [PaymentController::class, 'exportPaymentExcel'])->name('payment.export-excel');
        Route::get('/payment/{id}/create', [PaymentController::class, 'create'])->name('payment.create');
        Route::post('/payment/{id}/redo', [PaymentController::class, 'redo'])->name('payment.redo');
        Route::get('/payment/history/{invoice_id}', [PaymentController::class, 'paymentHistory'])->name('payment.history');
        Route::post('/payment/undo/{id}', [PaymentController::class, 'undo'])->name('payment.undo');
        Route::resource('/payment', PaymentController::class)->except('create');

        Route::get('/payment_detail/{id}/data', [PaymentItemController::class, 'data'])->name('payment_detail.data');
        Route::get('/payment_detail/loadform/{diskon}/{total}', [PaymentItemController::class, 'loadForm'])->name('payment_detail.load_form');
        Route::resource('/payment_detail', PaymentItemController::class)->except('create', 'show', 'edit');
    });

    // Expense module
    Route::middleware(['permission:expense.read'])->group(function () {
        Route::get('/pengeluaran/data', [PengeluaranController::class, 'data'])->name('pengeluaran.data');
        Route::resource('/pengeluaran', PengeluaranController::class);
    });

    Route::middleware(['permission:reports.read|expense.read'])->group(function () {
        Route::get('/reports/expenses', [ReportController::class, 'expenseReport'])->name('reports.expenses');
        Route::get('/reports/expenses/export-pdf', [ReportController::class, 'exportExpenseReportPdf'])->name('reports.expenses.export-pdf');
    });

    Route::middleware(['permission:reports.read'])->group(function () {
        Route::get('/reports/earnings', [ReportController::class, 'earningsReport'])->name('reports.earnings');
        Route::get('/reports/earnings/export-pdf', [ReportController::class, 'exportEarningsReportPdf'])->name('reports.earnings.export-pdf');
    });

    // Sales module
    Route::middleware(['permission:sales.read'])->group(function () {
        Route::get('/penjualan/my-sales-today', [PenjualanController::class, 'cashierTodaySales'])->name('penjualan.my-sales-today');
        Route::get('/penjualan/my-sales-today/data', [PenjualanController::class, 'cashierTodaySalesData'])->name('penjualan.my-sales-today.data');
        Route::get('/penjualan/data', [PenjualanController::class, 'data'])->name('penjualan.data');
        Route::get('/penjualan', [PenjualanController::class, 'index'])->name('penjualan.index');
        Route::get('/penjualan/management', [PenjualanController::class, 'managementSales'])->name('penjualan.management.index');
        Route::get('/penjualan/management/data', [PenjualanController::class, 'managementSalesData'])->name('penjualan.management.data');
        Route::get('/penjualan/management/export-pdf', [PenjualanController::class, 'exportManagementSalesPdf'])->name('penjualan.management.export-pdf');
        Route::get('/penjualan/detailed-report', [PenjualanController::class, 'detailedReport'])->name('penjualan.detailed-report');
        Route::get('/penjualan/detailed-report/data', [PenjualanController::class, 'detailedReportData'])->name('penjualan.detailed-report.data');
        Route::get('/penjualan/detailed-report/export', [PenjualanController::class, 'exportDetailedReportPdf'])->name('penjualan.detailed-report.export');
        Route::get('/penjualan/export-sales-summary/pdf', [PenjualanController::class, 'exportSalesHistorySummaryPdf'])->name('penjualan.export.summary.pdf');
        Route::get('/penjualan/export-sales-summary/excel', [PenjualanController::class, 'exportSalesHistorySummaryExcel'])->name('penjualan.export.summary.excel');
        Route::get('/penjualan/pending-returns/data', [PenjualanController::class, 'pendingReturnsData'])->name('penjualan.pending-returns.data');
        Route::post('/penjualan/returns/{penjualanReturn}/approve', [PenjualanController::class, 'approveReturn'])->name('penjualan.return.approve');
        Route::post('/penjualan/returns/{penjualanReturn}/reject', [PenjualanController::class, 'rejectReturn'])->name('penjualan.return.reject');
        Route::get('/penjualan/reprint/receipts', [PenjualanController::class, 'reprintReceipts'])->name('penjualan.reprint.receipts');
        Route::get('/penjualan/{id}', [PenjualanController::class, 'show'])->name('penjualan.show');
        Route::get('/penjualan/{id}/reprint', [PenjualanController::class, 'reprintReceipt'])->name('penjualan.reprint');
        Route::get('/penjualan/{id}/return-items', [PenjualanController::class, 'returnableItems'])->name('penjualan.return.items');
        Route::post('/penjualan/{id}/returns', [PenjualanController::class, 'recordReturn'])->name('penjualan.return.store');
        Route::delete('/penjualan/{id}', [PenjualanController::class, 'destroy'])->name('penjualan.destroy');
        
        // Driver Commission (Service Fee)
        Route::get('/driver-commission', [DriverCommissionController::class, 'index'])->name('driver-commission.index');
        Route::get('/driver-commission/data', [DriverCommissionController::class, 'data'])->name('driver-commission.data');
        Route::get('/driver-commission/summary', [DriverCommissionController::class, 'summary'])->name('driver-commission.summary');
        Route::get('/driver-commission/{id}', [DriverCommissionController::class, 'show'])->name('driver-commission.show');
        Route::get('/driver-commission/{id}/export-pdf', [DriverCommissionController::class, 'exportPdf'])->name('driver-commission.export-pdf');

        // Quick add product during sale
        Route::post('/produk/quick-add', [ProdukController::class, 'quickAdd'])->name('produk.quick_add');
    });

    // Purchase module (pembelian) - part of inventory
    Route::middleware(['permission:inventory.read'])->group(function () {
        Route::get('/pembelian/data', [PembelianController::class, 'data'])->name('pembelian.data');
        Route::get('/pembelian/{id}/create', [PembelianController::class, 'create'])->name('pembelian.create');
        Route::resource('/pembelian', PembelianController::class)->except('create');

        Route::get('/pembelian_detail/{id}/data', [PembelianDetailController::class, 'data'])->name('pembelian_detail.data');
        Route::get('/pembelian_detail/loadform/{diskon}/{total}', [PembelianDetailController::class, 'loadForm'])->name('pembelian_detail.load_form');
        Route::resource('/pembelian_detail', PembelianDetailController::class)->except('create', 'show', 'edit');
    });

    // Prescription module
    Route::middleware(['permission:sales.read'])->group(function () {
        Route::get('/prescription/data', [PrescriptionController::class, 'data'])->name('prescription.data');
        Route::get('/prescription/products', [PrescriptionController::class, 'getProducts'])->name('prescription.products');
        Route::get('/prescription/pos/list', [PrescriptionController::class, 'listForPos'])->name('prescription.list_for_pos');
        Route::get('/prescription/report', [PrescriptionController::class, 'report'])->name('prescription.report');
        Route::get('/prescription/report/export-pdf', [PrescriptionController::class, 'exportReportPdf'])->name('prescription.report.export-pdf');
        Route::post('/prescription/{id}/dispense', [PrescriptionController::class, 'dispense'])->name('prescription.dispense');
        Route::resource('/prescription', PrescriptionController::class)->except('create', 'edit', 'update');
    });

    // Daily Cash module
    Route::middleware(['permission:sales.read'])->group(function () {
        Route::get('/daily-cash/check', [DailyCashController::class, 'check'])->name('daily-cash.check');
        Route::get('/daily-cash/open', [DailyCashController::class, 'openForm'])->name('daily-cash.open-form');
        Route::post('/daily-cash/open', [DailyCashController::class, 'open'])->name('daily-cash.open');
        Route::get('/daily-cash/close', [DailyCashController::class, 'closeForm'])->name('daily-cash.close-form');
        Route::post('/daily-cash/close', [DailyCashController::class, 'close'])->name('daily-cash.close');
        Route::get('/daily-cash/report/{id}', [DailyCashController::class, 'closeReport'])->name('daily-cash.close-report');
        Route::get('/daily-cash/export-pdf/{id}', [DailyCashController::class, 'exportPdf'])->name('daily-cash.export-pdf');
        // Admin only - Reopen closed day
        Route::post('/daily-cash/reopen/{id}', [DailyCashController::class, 'reopen'])->name('daily-cash.reopen');
    });

    // Accounts module
    Route::middleware(['permission:reports.read'])->group(function () {
        Route::get('/account/data', [AccountController::class, 'data'])->name('account.data');
        Route::get('/account', [AccountController::class, 'index'])->name('account.index');
        Route::get('/account/{id}', [AccountController::class, 'show'])->name('account.show');
        Route::get('/account/{id}/export-pdf', [AccountController::class, 'exportPdf'])->name('account.export-pdf');
    });

    // Reports module
    Route::middleware(['permission:reports.read'])->group(function () {
        // Sales Reports
        Route::get('/sales-report/summary', [SalesReportController::class, 'summary'])->name('sales-report.summary');
        Route::get('/sales-report/detailed', [SalesReportController::class, 'detailed'])->name('sales-report.detailed');
        Route::get('/sales-report/export-summary-pdf', [SalesReportController::class, 'exportSummaryPdf'])->name('sales-report.export-summary-pdf');
        Route::get('/sales-report/export-detailed-pdf', [SalesReportController::class, 'exportDetailedPdf'])->name('sales-report.export-detailed-pdf');
        Route::get('/sales-report/export-summary-excel', [SalesReportController::class, 'exportSummaryExcel'])->name('sales-report.export-summary-excel');
        Route::get('/sales-report/export-detailed-excel', [SalesReportController::class, 'exportDetailedExcel'])->name('sales-report.export-detailed-excel');
        Route::get('/reports/customer-credit', [CustomerAccountController::class, 'report'])->name('customers.report');
        
        // Supplier Payment Reports
        Route::get('/reports/supplier-payments', [ReportController::class, 'supplierPayments'])->name('reports.supplier-payments');
        Route::get('/reports/supplier-payments/export-pdf', [ReportController::class, 'exportSupplierPaymentsPdf'])->name('reports.supplier-payments.export-pdf');
        Route::get('/reports/supplier-payments/export-excel', [ReportController::class, 'exportSupplierPayments'])->name('reports.supplier-payments.export-excel');
        Route::get('/reports/returns', [ReportController::class, 'returnsReport'])->name('reports.returns');

        // Sales Reports Routes
        Route::get('/reports', [ReportController::class, 'index'])->name('report.index');
        Route::get('/reports/daily', [ReportController::class, 'getDailySales'])->name('report.daily');
        Route::get('/reports/weekly', [ReportController::class, 'getWeeklySales'])->name('report.weekly');
        Route::get('/reports/monthly', [ReportController::class, 'getMonthlySales'])->name('report.monthly');
        Route::get('/reports/annual', [ReportController::class, 'getAnnualSales'])->name('report.annual');
        Route::get('/reports/data', [ReportController::class, 'getData'])->name('report.data');
        Route::get('/reports/print', [ReportController::class, 'printReport'])->name('report.print');

        // Restock Report Routes
        Route::get('/restock-report', [ReportController::class, 'restockReport'])->name('reports.restock');
        Route::get('/restock-report/data', [ReportController::class, 'restockReportData'])->name('reports.restock.data');
        Route::get('/restock-report/export-pdf', [ReportController::class, 'exportRestockReportPdf'])->name('reports.restock.export-pdf');

        Route::get('/product-report', [ReportController::class, 'productReport'])->name('report.product');
        Route::get('/product-report/data', [ReportController::class, 'productReportData'])->name('report.product.data');
        Route::get('/product-report/pdf', [ReportController::class, 'productReportPdf'])->name('report.product.pdf');

        // KRA Tax Report Routes
        Route::get('/kra-tax', [ReportController::class, 'kraTaxReport'])->name('reports.kra-tax');
        Route::get('/kra-tax/data', [ReportController::class, 'kraTaxReportData'])->name('reports.kra-tax.data');
        Route::get('/kra-tax/export-pdf', [ReportController::class, 'exportKraTaxPdf'])->name('reports.kra-tax.export-pdf');
        Route::get('/kra-tax/export-excel', [ReportController::class, 'exportKraTaxExcel'])->name('reports.kra-tax.export-excel');

        // Daily Closing Report Routes
        Route::get('/daily-closing', [ReportController::class, 'dailyClosingReport'])->name('reports.daily-closing');
        Route::get('/daily-closing/export-pdf', [ReportController::class, 'exportDailyClosingReportPdf'])->name('reports.daily-closing.export-pdf');

        // Purchase Orders Report Routes
        Route::get('/purchase-orders-report', [PurchaseOrderController::class, 'report'])->name('reports.purchase-orders');
        Route::get('/purchase-orders-report/export-pdf', [PurchaseOrderController::class, 'exportPdf'])->name('reports.purchase-orders.export-pdf');

        // Salary Payment Report Routes
        Route::get('/salary-payments-report', [PayrollController::class, 'salaryPaymentReport'])->name('reports.salary-payments');
        Route::get('/salary-payments-report/export-pdf', [PayrollController::class, 'exportSalaryPaymentPdf'])->name('reports.salary-payments.export-pdf');

        // Purchase vs Sales Comparison Report Routes
        Route::get('/purchase-vs-sales', [ReportController::class, 'purchaseVsSales'])->name('reports.purchase-vs-sales');
        Route::get('/purchase-vs-sales/export-pdf', [ReportController::class, 'exportPurchaseVsSalesPdf'])->name('reports.purchase-vs-sales.export-pdf');

        Route::get('/reports/balance-sheet', [ReportController::class, 'balanceSheet'])->name('reports.balance-sheet');
        Route::get('/reports/balance-sheet/export-pdf', [ReportController::class, 'exportBalanceSheetPdf'])->name('reports.balance-sheet.export-pdf');
    });

    Route::group(['middleware' => 'level:1,2'], function () {
        Route::get('/transaksi/baru', [PenjualanController::class, 'create'])->name('transaksi.baru');
        Route::get('/transaksi/baru-management', [PenjualanController::class, 'createManagement'])->name('transaksi.baru.management');
        Route::post('/transaksi/simpan', [PenjualanController::class, 'store'])->name('transaksi.simpan');
        Route::post('/transaksi/suspend', [PenjualanController::class, 'suspend'])->name('transaksi.suspend');
        Route::get('/transaksi/unsuspend/{id}', [PenjualanController::class, 'unsuspend'])->name('transaksi.unsuspend');
        Route::get('/transaksi/suspended', [PenjualanController::class, 'suspendedSales'])->name('transaksi.suspended');
        Route::get('/transaksi/suspended/data', [PenjualanController::class, 'suspendedSalesData'])->name('transaksi.suspended.data');
        Route::post('/transaksi/cleanup', [PenjualanController::class, 'cleanupIncompleteSale'])->name('transaksi.cleanup');
        Route::get('/transaksi/loadform/{diskon}/{total}/{diterima}/{tax}/{subtotal}', [PenjualanController::class, 'loadForm'])->name('transaksi.loadform');
        Route::get('/transaksi/selesai', [PenjualanController::class, 'selesai'])->name('transaksi.selesai');
        Route::get('/transaksi/nota-kecil', [PenjualanController::class, 'notaKecil'])->name('transaksi.nota_kecil');
        Route::get('/transaksi/nota-besar', [PenjualanController::class, 'notaBesar'])->name('transaksi.nota_besar');

        Route::get('/transaksi/{id}/data', [PenjualanDetailController::class, 'data'])->name('transaksi.data');
        Route::post('/transaksi/apply-channel-refs', [PenjualanDetailController::class, 'applyChannelRefs'])->name('transaksi.apply_channel_refs');
        Route::get('/transaksi/loadform/{diskon}/{total}/{diterima}', [PenjualanDetailController::class, 'loadForm'])->name('transaksi.load_form');
        Route::resource('/transaksi', PenjualanDetailController::class)
            ->except('create', 'show', 'edit');
    });

    Route::group(['middleware' => 'level:1'], function () {
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/data/{awal}/{akhir}', [LaporanController::class, 'data'])->name('laporan.data');
        Route::get('/laporan/pdf/{awal}/{akhir}', [LaporanController::class, 'exportPDF'])->name('laporan.export_pdf');

        Route::get('/user/data', [UserController::class, 'data'])->name('user.data');
        Route::resource('/user', UserController::class);

        Route::get('/setting', [SettingController::class, 'index'])->name('setting.index');
        Route::get('/setting/first', [SettingController::class, 'show'])->name('setting.show');
        Route::post('/setting', [SettingController::class, 'update'])->name('setting.update');
    });
 
    Route::group(['middleware' => 'level:1,2'], function () {
        Route::get('/profil', [UserController::class, 'profil'])->name('user.profil');
        Route::post('/profil', [UserController::class, 'updateProfil'])->name('user.update_profil');
    });

    // Payroll Module
    Route::middleware(['permission:payroll.read'])->group(function () {
        Route::get('/employee/data', [EmployeeController::class, 'data'])->name('employee.data');
        Route::post('/employee/{id}/add-advance', [EmployeeController::class, 'addAdvanceSalary'])->name('employee.add-advance');
        Route::post('/employee/{id}/record-payment', [EmployeeController::class, 'recordAdvancePayment'])->name('employee.record-payment');
        Route::resource('/employee', EmployeeController::class);

        Route::get('/payroll/dashboard', [PayrollController::class, 'dashboard'])->name('payroll.dashboard');
        Route::post('/payroll/calculate', [PayrollController::class, 'calculate'])->name('payroll.calculate');
        Route::get('/payroll/employees', [PayrollController::class, 'getEmployees'])->name('payroll.employees');
        Route::get('/payroll/data', [PayrollController::class, 'data'])->name('payroll.data');
        
        // Payroll Settings routes must come before /payroll/{id} to avoid route conflict
        Route::get('/payroll/settings', [PayrollSettingsController::class, 'index'])->name('payroll.settings');
        Route::post('/payroll/settings/update', [PayrollSettingsController::class, 'update'])->name('payroll.settings.update');
        
        Route::get('/payroll/export-report', [PayrollController::class, 'exportReport'])->name('payroll.export-report');
        Route::get('/payroll/{id}/payslip', [PayrollController::class, 'payslip'])->name('payroll.payslip');
        Route::post('/payroll/{id}/send-payslip', [PayrollController::class, 'sendPayslip'])->name('payroll.send-payslip');
        
        Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');
        Route::post('/payroll', [PayrollController::class, 'store'])->name('payroll.store');
        Route::get('/payroll/{id}', [PayrollController::class, 'show'])->name('payroll.show');
        Route::post('/payroll/{id}/complete', [PayrollController::class, 'complete'])->name('payroll.complete');
    });
});