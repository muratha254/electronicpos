<header class="main-header">
    <!-- Logo -->
    <a href="index2.html" class="logo">
        <!-- mini logo for sidebar mini 50x50 pixels -->
        @php
            $words = explode(' ', $setting->nama_perusahaan);
            $word  = '';
            foreach ($words as $w) {
                $word .= $w[0];
            }
        @endphp
        <span class="logo-mini">{{ $word }}</span>
        <!-- logo for regular state and mobile devices -->
        <span class="logo-lg"><b>{{ $setting->nama_perusahaan }}</b></span>
    </a>
    <!-- Header Navbar: style can be found in header.less -->
    <nav class="navbar navbar-static-top">
        <!-- Sidebar toggle button-->
        <a href="#" class="sidebar-toggle" data-toggle="push-menu" role="button">
            <span class="sr-only">Toggle navigation</span>
        </a>

        <div class="navbar-custom-menu">
            <ul class="nav navbar-nav">
                <!-- Branch selector (hidden for single-shop setups) -->
                @if(\App\Models\Shop::showBranchSwitcher())
                <li class="dropdown">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown" id="shop-selector">
                        <i class="fa fa-store"></i> 
                        <span id="current-shop-name">
                            @if(isset($currentShop))
                                {{ $currentShop->shop_name }}
                            @else
                                Select Branch
                            @endif
                        </span>
                        <span class="caret"></span>
                    </a>
                    <ul class="dropdown-menu" id="shop-list" role="menu">
                        <li class="header">Select Branch</li>
                        <li class="loading-shops"><a href="#"><i class="fa fa-spinner fa-spin"></i> Loading branches...</a></li>
                    </ul>
                </li>
                @endif

                @php($u = auth()->user())
                @if($u && ($u->hasModulePermission('inventory','read') || $u->hasRole('admin') || $u->isSuperAdmin()))
                <!-- Incomplete Products Notification -->
                <li class="dropdown notifications-menu" id="incomplete-notification-dropdown" style="display: none;">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown" id="incomplete-products-notification">
                        <i class="fa fa-exclamation-triangle"></i>
                        <span class="label label-warning" id="incomplete-count-header" style="display: none;">0</span>
                    </a>
                    <ul class="dropdown-menu">
                        <li class="header" id="incomplete-notification-header">You have <span id="incomplete-count-text">0</span> incomplete product(s)</li>
                        <li>
                            <ul class="menu">
                                <li>
                                    <a href="{{ route('produk.incomplete') }}">
                                        <i class="fa fa-warning text-warning"></i> View incomplete products to complete them
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li class="footer"><a href="{{ route('produk.incomplete') }}">View all incomplete products</a></li>
                    </ul>
                </li>
                <!-- Reorder / low stock notification -->
                <li class="dropdown notifications-menu" id="low-stock-notification-dropdown" style="display: none;">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown" id="low-stock-products-notification" title="SKUs at or below reorder (stock summed across all locations)">
                        <i class="fa fa-cubes"></i>
                        <span class="label label-danger" id="low-stock-count-header" style="display: none;">0</span>
                    </a>
                    <ul class="dropdown-menu">
                        <li class="header" id="low-stock-notification-header"><span id="low-stock-count-text">0</span> SKU(s) at or below reorder (combined stock, all locations)</li>
                        <li>
                            <ul class="menu">
                                <li>
                                    <a href="{{ route('produk.index', ['low_stock' => 1]) }}">
                                        <i class="fa fa-level-down text-danger"></i> View products to restock
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li class="footer"><a href="{{ route('produk.index', ['low_stock' => 1]) }}">Open filtered product list</a></li>
                    </ul>
                </li>
                <!-- Out of stock (zero or negative on-hand) -->
                <li class="dropdown notifications-menu" id="out-of-stock-notification-dropdown" style="display: none;">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown" id="out-of-stock-products-notification" title="SKUs with no stock when summed across all locations">
                        <i class="fa fa-times-circle"></i>
                        <span class="label label-danger" id="out-of-stock-count-header" style="display: none;">0</span>
                    </a>
                    <ul class="dropdown-menu">
                        <li class="header" id="out-of-stock-notification-header"><span id="out-of-stock-count-text">0</span> SKU(s) out of stock everywhere (combined)</li>
                        <li>
                            <ul class="menu">
                                <li>
                                    <a href="{{ route('produk.out_of_stock') }}">
                                        <i class="fa fa-list text-danger"></i> View out-of-stock list
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li class="footer"><a href="{{ route('produk.out_of_stock') }}">Open out-of-stock page</a></li>
                    </ul>
                </li>
                @endif
                
                <!-- User Account: style can be found in dropdown.less -->
                <li class="dropdown user user-menu">
                    <a href="#" class="dropdown-toggle" data-toggle="dropdown">
                        <img src="{{ user_avatar_url() }}" class="user-image img-profil"
                            alt="User Image">
                        <span class="hidden-xs">{{ auth()->user()->name }}</span>
                    </a>
                    <ul class="dropdown-menu">
                        <!-- User image -->
                        <li class="user-header">
                            <img src="{{ user_avatar_url() }}" class="img-circle img-profil"
                                alt="User Image">

                            <p>
                                {{ auth()->user()->name }} - {{ auth()->user()->email }}
                            </p>
                        </li>
                        <!-- Menu Footer-->
                        <li class="user-footer">
                            <div class="pull-left">
                                <a href="{{ route('user.profil') }}" class="btn btn-primary btn-flat">My Profile</a>
                            </div>
                            <div class="pull-right">
                                <a href="#" class="btn btn-danger btn-flat"
                                    onclick="$('#logout-form').submit()"><i class="fa fa-power-off"></i> Logout</a>
                            </div>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </nav>
</header>

<form action="{{ route('logout') }}" method="post" id="logout-form" style="display: none;">
    @csrf
</form>