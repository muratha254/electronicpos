<!-- Left side column. contains the logo and sidebar -->
<aside class="main-sidebar">
    <!-- sidebar: style can be found in sidebar.less -->
    <section class="sidebar">
        <!-- Sidebar user panel -->
        <div class="user-panel">
            <div class="pull-left image">
                <img src="{{ user_avatar_url() }}" class="img-circle img-profil" alt="User Image">
            </div>
            <div class="pull-left info">
                <p>{{ auth()->user()->name }}</p>
                <a href="#"><i class="fa fa-circle text-success"></i> Online</a>
            </div>
        </div>
        
        <!-- /.search form -->
        <!-- sidebar menu: : style can be found in sidebar.less -->
        @php
            $routeName = Route::currentRouteName();
            $shopId = session('current_shop_id');
            $incompleteQuery = \App\Models\Produk::where('is_incomplete', true);
            if ($shopId) {
                $incompleteQuery->where('shop_id', $shopId);
            }
            $incompleteCount = $incompleteQuery->count();
            $outOfStockCount = \App\Models\Produk::countSkusOutOfStockAcrossLocations();
            $salesRoutes = [
                'daily-cash.open-form', 'daily-cash.close-form',
                'transaksi.index', 'transaksi.suspended', 'penjualan.index',
                'penjualan.my-sales-today',
                'penjualan.detailed-report',
                'produk.catalog',
            ];
            $customerRoutes = [
                'member.index', 'member.create', 'member.edit', 'member.show',
                'customers.index', 'customers.show', 'customers.outstanding',
                'customers.payments', 'customers.pay', 'customers.report',
            ];
            $posRoute = 'transaksi.baru';
            $expenseRoutes = ['pengeluaran.index'];
            $reportRoutes = [
                'sales-report.summary', 'sales-report.detailed', 'report.product', 'report.index',
                'reports.expenses', 'reports.earnings', 'customers.report',
            ];
            $systemRoutes = ['user.index', 'setting.index', 'backup.index'];
            $purchaseOrderRoutes = [
                'purchase-orders.index',
                'purchase-orders.create',
                'purchase-orders.edit',
                'purchase-orders.receive-page',
                'purchase-orders.received.index',
                'purchase-orders.received.show',
            ];
        @endphp

        <ul class="sidebar-menu" data-widget="tree">
            <li>
                <a href="{{ route('dashboard') }}">
                    <i class="fa fa-dashboard"></i> <span>Dashboard</span>
                </a>
            </li>

            @php($u = auth()->user())

            @if($u && ($u->hasModulePermission('sales','read') || $u->hasRole('admin')))
            @php($posActive = $routeName === $posRoute)
            <li class="{{ $posActive ? 'active' : '' }}">
                <a href="{{ route('transaksi.baru') }}">
                    <i class="fa fa-shopping-bag"></i> <span>POS</span>
                </a>
            </li>
            @endif

            @if($u && ($u->hasModulePermission('inventory','read') || $u->hasRole('admin')))
            <!-- Product Management -->
            @php($productRoutes = ['produk.index', 'produk.incomplete', 'produk.out_of_stock', 'produk.stock_adjustment_page', 'category-pack-type.index', 'supplier.index', 'supplier.withdrawal.index', 'supplier.withdrawals'])
            @php($productOpen = in_array($routeName, $productRoutes) || (is_string($routeName) && strncmp($routeName, 'shop.', 5) === 0))
            <li class="treeview {{ $productOpen ? 'menu-open active' : '' }}">
                <a href="#">
                    <i class="fa fa-cubes"></i> <span>Product Management</span>
                    <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu" style="{{ $productOpen ? 'display:block;' : '' }}">
                    <li>
                        <a href="{{ route('produk.index') }}"><i class="fa fa-circle-o"></i> Products</a>
                    </li>
                    <li>
                        <a href="{{ route('produk.incomplete') }}">
                            <i class="fa fa-circle-o text-warning"></i> Incomplete Products
                            <span class="pull-right-container" style="margin-right: 10px;" id="incomplete-count-container">
                                @if($incompleteCount > 0)
                                    <small class="label label-warning" id="incomplete-count-badge">{{ $incompleteCount }}</small>
                                @endif
                            </span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('produk.out_of_stock') }}">
                            <i class="fa fa-circle-o text-danger"></i> Out of Stock
                            <span class="pull-right-container" style="margin-right: 10px;" id="out-of-stock-count-container">
                                @if($outOfStockCount > 0)
                                    <small class="label label-danger" id="out-of-stock-count-badge">{{ $outOfStockCount }}</small>
                                @endif
                            </span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('produk.stock_adjustment_page') }}">
                            <i class="fa fa-exclamation-triangle text-danger"></i> Stock Adjustment
                        </a>
                    </li>
                    <li><a href="{{ route('category-pack-type.index') }}"><i class="fa fa-circle-o"></i> Categories</a></li>
                    <li><a href="{{ route('supplier.index') }}"><i class="fa fa-truck"></i> Suppliers</a></li>
                </ul>
            </li>
            @endif

            @if($u && ($u->hasRole('admin') || $u->isSuperAdmin()))
            @php($poOpen = in_array($routeName, $purchaseOrderRoutes))
            <li class="treeview {{ $poOpen ? 'menu-open active' : '' }}">
                <a href="#">
                    <i class="fa fa-file-text-o"></i> <span>Purchase Orders</span>
                    <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu" style="{{ $poOpen ? 'display:block;' : '' }}">
                    <li><a href="{{ route('purchase-orders.create') }}"><i class="fa fa-circle-o"></i> Create Purchase Order</a></li>
                    <li><a href="{{ route('purchase-orders.receive-page') }}"><i class="fa fa-circle-o"></i> Receive Orders</a></li>
                    <li><a href="{{ route('purchase-orders.received.index') }}"><i class="fa fa-circle-o"></i> Received Orders</a></li>
                    <li><a href="{{ route('purchase-orders.index') }}"><i class="fa fa-circle-o"></i> All Purchase Orders</a></li>
                </ul>
            </li>
            @endif

            @if($u && ($u->hasModulePermission('sales','read') || $u->hasRole('admin')))
            @php($salesOpen = in_array($routeName, $salesRoutes))
            <li class="treeview {{ $salesOpen ? 'menu-open active' : '' }}">
                <a href="#">
                    <i class="fa fa-shopping-cart"></i> <span>Sales Operations</span>
                    <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu" style="{{ $salesOpen ? 'display:block;' : '' }}">
                    <li><a href="{{ route('produk.catalog') }}"><i class="fa fa-list-alt"></i> Product catalog (stock &amp; prices)</a></li>
                    @if($u && !$u->hasRole('admin') && !$u->isSuperAdmin() && ($u->hasRole('cashier') || $u->hasRole('manager') || (method_exists($u, 'hasModulePermission') && $u->hasModulePermission('sales', 'read'))))
                    <li><a href="{{ route('penjualan.my-sales-today') }}"><i class="fa fa-user"></i> My sales today</a></li>
                    @endif
                    <li><a href="{{ route('daily-cash.open-form') }}"><i class="fa fa-circle-o"></i> Open Day</a></li>
                    <li><a href="{{ route('daily-cash.close-form') }}"><i class="fa fa-circle-o"></i> Close Day</a></li>
                    <li><a href="{{ route('transaksi.index') }}"><i class="fa fa-circle-o"></i> Active Daily Sale</a></li>
                    <li><a href="{{ route('transaksi.suspended') }}"><i class="fa fa-circle-o"></i> Suspended Sales</a></li>
                    @if($u && $u->hasRole('admin'))
                    <li><a href="{{ route('penjualan.index') }}"><i class="fa fa-circle-o"></i> Sales List</a></li>
                    <li><a href="{{ route('penjualan.detailed-report') }}"><i class="fa fa-circle-o"></i>Today Sales Report</a></li>
                    @endif
                </ul>
            </li>
            @endif

            @if($u && ($u->hasModulePermission('sales','read') || $u->hasModulePermission('inventory','read') || $u->hasRole('admin')))
            @php($customerOpen = in_array($routeName, $customerRoutes))
            <li class="treeview {{ $customerOpen ? 'menu-open active' : '' }}">
                <a href="#">
                    <i class="fa fa-users"></i> <span>Customers</span>
                    <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu" style="{{ $customerOpen ? 'display:block;' : '' }}">
                    <li><a href="{{ route('customers.index') }}"><i class="fa fa-circle-o"></i> All Customers</a></li>
                    <li><a href="{{ route('customers.index') }}"><i class="fa fa-circle-o"></i> Add Customer</a></li>
                    <li><a href="{{ route('customers.outstanding') }}"><i class="fa fa-circle-o"></i> Customer Accounts</a></li>
                    <li><a href="{{ route('customers.outstanding') }}"><i class="fa fa-circle-o"></i> Outstanding Balances</a></li>
                    <li><a href="{{ route('customers.payments') }}"><i class="fa fa-circle-o"></i> Payment History</a></li>
                </ul>
            </li>
            @endif

            @if($u && ($u->hasModulePermission('expense','read') || $u->hasRole('admin')))
            @php($expenseOpen = in_array($routeName, $expenseRoutes))
            <li class="{{ $expenseOpen ? 'active' : '' }}">
                <a href="{{ route('pengeluaran.index') }}">
                    <i class="fa fa-money"></i> <span>Expenses</span>
                </a>
            </li>
            @endif

            @if($u && ($u->hasModulePermission('reports','read') || $u->hasModulePermission('expense','read') || $u->hasModulePermission('payroll','read') || $u->hasRole('admin')))
            @php($reportOpen = in_array($routeName, $reportRoutes))
            <li class="treeview {{ $reportOpen ? 'menu-open active' : '' }}">
                <a href="#">
                    <i class="fa fa-bar-chart"></i> <span>Reports</span>
                    <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu" style="{{ $reportOpen ? 'display:block;' : '' }}">
                    <li><a href="{{ route('sales-report.summary') }}"><i class="fa fa-circle-o"></i> Sales Summary</a></li>
                    <li><a href="{{ route('sales-report.detailed') }}"><i class="fa fa-circle-o"></i> Sales Detailed</a></li>
                    <li><a href="{{ route('customers.report') }}"><i class="fa fa-circle-o"></i> Credit &amp; Outstanding</a></li>
                    <li><a href="{{ route('report.product') }}"><i class="fa fa-circle-o"></i> Product Report</a></li>
                    <li><a href="{{ route('report.index') }}"><i class="fa fa-circle-o"></i> Sales Reports</a></li>
                    @if($u && ($u->hasModulePermission('reports','read') || $u->hasModulePermission('expense','read') || $u->hasRole('admin')))
                    <li><a href="{{ route('reports.expenses') }}"><i class="fa fa-circle-o"></i> Expense Report</a></li>
                    @endif
                    @if($u && ($u->hasModulePermission('reports','read') || $u->hasRole('admin')))
                    <li><a href="{{ route('reports.earnings') }}"><i class="fa fa-circle-o"></i> Net Earnings Report</a></li>
                    @endif
                </ul>
            </li>
            @endif

            @if($u && ($u->hasRole('admin') || $u->can_read))
            @php($systemOpen = in_array($routeName, $systemRoutes))
            <li class="treeview {{ $systemOpen ? 'menu-open active' : '' }}">
                <a href="#">
                    <i class="fa fa-cogs"></i> <span>System</span>
                    <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu" style="{{ $systemOpen ? 'display:block;' : '' }}">
                    <li><a href="{{ route('user.index') }}"><i class="fa fa-circle-o"></i> Users</a></li>
                    @if($u && $u->hasRole('admin'))
                    <li><a href="{{ route('setting.index') }}"><i class="fa fa-circle-o"></i> Settings</a></li>
                    <li><a href="{{ route('backup.index') }}"><i class="fa fa-circle-o"></i> Backup</a></li>
                    @endif
                </ul>
            </li>
            @endif
        </ul>
    </section>
    <!-- /.sidebar -->
</aside><!-- visit "codeastro" for more projects! -->