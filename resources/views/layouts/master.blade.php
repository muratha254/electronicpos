<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ $setting->nama_perusahaan }} | @yield('title')</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <!-- Tell the browser to be responsive to screen width -->
    <meta content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no" name="viewport">

    @if(!empty($setting->path_logo))
    <link rel="icon" href="{{ url($setting->path_logo) }}" type="image/png">
    @endif

    <!-- Bootstrap 3.3.7 -->
    <link rel="stylesheet" href="{{ asset('/AdminLTE-2/bower_components/bootstrap/dist/css/bootstrap.min.css') }}">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{ asset('/AdminLTE-2/bower_components/font-awesome/css/font-awesome.min.css') }}">
    <!-- Theme style -->
    <link rel="stylesheet" href="{{ asset('/AdminLTE-2/dist/css/AdminLTE.min.css') }}">
    <!-- AdminLTE Skins. Choose a skin from the css/skins
       folder instead of downloading all of them to reduce the load. -->
    <link rel="stylesheet" href="{{ asset('/AdminLTE-2/dist/css/skins/_all-skins.min.css') }}">
    <!-- DataTables -->
    <link rel="stylesheet" href="{{ asset('/AdminLTE-2/bower_components/datatables.net-bs/css/dataTables.bootstrap.min.css') }}">

    <!-- HTML5 Shim and Respond.js IE8 support of HTML5 elements and media queries -->
    <!-- WARNING: Respond.js doesn't work if you view the page via file:// -->
    <!--[if lt IE 9]>
  <script src="https://oss.maxcdn.com/html5shiv/3.7.3/html5shiv.min.js"></script>
  <script src="https://oss.maxcdn.com/respond/1.4.2/respond.min.js"></script>
  <![endif]-->

    <!-- Google Font -->
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600,700,300italic,400italic,600italic">

    <style>
        :root {
            --sb-bg-top: #0f2f78;
            --sb-bg-bottom: #0a1f57;
            --sb-text: #cfe0ff;
            --sb-text-muted: #9ab4e8;
            --sb-hover: rgba(120, 176, 255, 0.14);
            --sb-active: linear-gradient(135deg, #2b7dff, #3fa2ff);
            --sb-active-text: #ffffff;
            --sb-border: rgba(255, 255, 255, 0.08);
        }

        .main-sidebar {
            background: linear-gradient(180deg, var(--sb-bg-top), var(--sb-bg-bottom)) !important;
            box-shadow: 6px 0 24px rgba(2, 6, 23, 0.22);
            border-right: 1px solid var(--sb-border);
        }

        .main-sidebar .sidebar {
            background: transparent !important;
            padding-top: 8px;
        }

        .sidebar-menu > li > a {
            color: var(--sb-text) !important;
            font-weight: 600;
            border-left: 3px solid transparent !important;
            margin: 2px 10px;
            border-radius: 9px;
            transition: background-color .18s ease, transform .12s ease, color .18s ease;
        }

        .sidebar-menu > li:hover > a,
        .sidebar-menu > li > a:hover {
            background: var(--sb-hover) !important;
            color: #ffffff !important;
            transform: translateX(1px);
        }

        .sidebar-menu > li.active > a,
        .sidebar-menu > li.menu-open > a {
            background: var(--sb-active) !important;
            color: var(--sb-active-text) !important;
            box-shadow: 0 8px 18px rgba(37, 99, 235, 0.35);
        }

        .sidebar-menu li.treeview > a > .pull-right-container > .fa-angle-left {
            color: var(--sb-text-muted);
        }

        .sidebar-menu .treeview-menu {
            background: rgba(8, 22, 60, 0.55) !important;
            margin: 4px 10px 8px;
            border-radius: 10px;
            padding: 6px 6px;
        }

        .sidebar-menu .treeview-menu > li > a {
            color: var(--sb-text-muted) !important;
            border-radius: 7px;
            margin: 2px 2px;
            padding: 9px 10px 9px 14px;
            transition: background-color .18s ease, color .18s ease;
        }

        .sidebar-menu .treeview-menu > li > a:hover,
        .sidebar-menu .treeview-menu > li.active > a {
            color: #ffffff !important;
            background: rgba(124, 181, 255, 0.18) !important;
        }

        .sidebar-menu > li > a > .fa,
        .sidebar-menu .treeview-menu > li > a > .fa {
            color: inherit !important;
        }

        .user-panel {
            border-bottom: 1px solid var(--sb-border);
            margin-bottom: 8px;
            padding-bottom: 14px;
        }

        .user-panel > .info, .user-panel > .info > p, .user-panel > .info > a {
            color: #ecf3ff !important;
        }

        .main-header .logo {
            box-shadow: none;
        }

    </style>

    @stack('css')
    
</head>
<!-- visit "codeastro" for more projects! -->
<body class="hold-transition skin-green sidebar-mini">
    <div class="wrapper">

        @includeIf('layouts.header')

        @includeIf('layouts.sidebar')

        <!-- Content Wrapper. Contains page content -->
        <div class="content-wrapper">
            <!-- Content Header (Page header) -->
            <section class="content-header">
                <h1>
                    @yield('title')
                </h1>
                <ol class="breadcrumb">
                    @section('breadcrumb')
                        <li><a href="{{ url('/') }}"><i class="fa fa-dashboard"></i> Home</a></li>
                    @show
                </ol>
            </section>

            <!-- Main content -->
            <section class="content">
                
                @yield('content')

            </section>
            <!-- /.content -->
        </div>
        <!-- /.content-wrapper -->

        @includeIf('layouts.footer')
    </div>
    <!-- ./wrapper -->

    <!-- jQuery 3 -->
    <script src="{{ asset('AdminLTE-2/bower_components/jquery/dist/jquery.min.js') }}"></script>
    <!-- Bootstrap 3.3.7 -->
    <script src="{{ asset('AdminLTE-2/bower_components/bootstrap/dist/js/bootstrap.min.js') }}"></script>
    <!-- Moment -->
    <script src="{{ asset('AdminLTE-2/bower_components/moment/min/moment.min.js') }}"></script>

    <!-- DataTables -->
    <script src="{{ asset('AdminLTE-2/bower_components/datatables.net/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('AdminLTE-2/bower_components/datatables.net-bs/js/dataTables.bootstrap.min.js') }}"></script>
    <!-- AdminLTE App -->
    <script src="{{ asset('AdminLTE-2/dist/js/adminlte.min.js') }}"></script>
    <!-- Validator -->
    <script src="{{ asset('js/validator.min.js') }}"></script>

    <script>
        // Shop switching functionality
        $(document).ready(function() {
            if ($('#shop-selector').length) {
                loadAvailableShops();
                
                $('#shop-selector').on('click', function(e) {
                    e.preventDefault();
                    loadAvailableShops();
                });
            }
        });

        function loadAvailableShops() {
            $.get('{{ route('shop.available') }}')
                .done(function(response) {
                    if (response.success) {
                        var $shopList = $('#shop-list');
                        $shopList.find('li:not(.header)').remove();
                        
                        if (response.shops.length === 0) {
                            $shopList.append('<li><a href="#"><i class="fa fa-exclamation-circle"></i> No shops available</a></li>');
                            $('#shop-selector').parent().hide();
                            return;
                        }
                        
                        if (response.shops.length === 1) {
                            $('#shop-selector').parent().hide();
                        } else {
                            $('#shop-selector').parent().show();
                        }
                        
                        response.shops.forEach(function(shop) {
                            var isCurrent = shop.id == {{ session('current_shop_id', 0) }};
                            var activeClass = isCurrent ? 'active' : '';
                            var checkIcon = isCurrent ? '<i class="fa fa-check text-success"></i> ' : '';
                            
                            var $item = $('<li class="' + activeClass + '"><a href="#" onclick="switchShop(' + shop.id + '); return false;">' + 
                                checkIcon + shop.name + ' <small class="text-muted">(' + shop.code + ')</small></a></li>');
                            
                            $shopList.append($item);
                        });
                    }
                })
                .fail(function() {
                    $('#shop-list').find('.loading-shops').html('<a href="#"><i class="fa fa-exclamation-circle"></i> Failed to load shops</a>');
                });
        }

        function switchShop(shopId) {
            $.ajax({
                url: '{{ url('/shop-switch') }}/' + shopId,
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.success) {
                        $('#current-shop-name').text(response.shop.name);
                        // Reload the page to apply shop context
                        window.location.reload();
                    } else {
                        alert('Failed to switch shop: ' + (response.message || 'Unknown error'));
                    }
                },
                error: function(xhr) {
                    var message = 'Failed to switch shop';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    alert(message);
                }
            });
        }

        function preview(selector, temporaryFile, width = 200)  {
            $(selector).empty();
            $(selector).append(`<img src="${window.URL.createObjectURL(temporaryFile)}" width="${width}">`);
        }
        
        // Function to update incomplete products count in header
        function updateIncompleteProductsCount() {
            @if(auth()->check() && (auth()->user()->hasModulePermission('inventory','read') || auth()->user()->hasRole('admin') || auth()->user()->isSuperAdmin()))
            $.get('{{ route('produk.incomplete.count') }}')
                .done(function(response) {
                    const count = response.count || 0;
                    const headerBadge = $('#incomplete-count-header');
                    const headerText = $('#incomplete-count-text');
                    const notificationMenu = $('#incomplete-notification-dropdown');
                    
                    if (count > 0) {
                        headerBadge.text(count).show();
                        headerText.text(count);
                        notificationMenu.show();
                    } else {
                        headerBadge.hide();
                        notificationMenu.hide();
                    }
                    
                    // Also update sidebar badge if it exists
                    const sidebarContainer = $('#incomplete-count-container');
                    const sidebarBadge = $('#incomplete-count-badge');
                    
                    if (sidebarContainer.length) {
                        if (count > 0) {
                            if (sidebarBadge.length) {
                                sidebarBadge.text(count);
                            } else {
                                sidebarContainer.html('<small class="label label-warning" id="incomplete-count-badge">' + count + '</small>');
                            }
                        } else {
                            sidebarContainer.empty();
                        }
                    }
                })
                .fail(function() {
                    // Silently fail - don't disrupt user experience
                    console.log('Failed to update incomplete products count');
                });
            @endif
        }

        function updateLowStockProductsCount() {
            @if(auth()->check() && (auth()->user()->hasModulePermission('inventory','read') || auth()->user()->hasRole('admin') || auth()->user()->isSuperAdmin()))
            $.get('{{ route('produk.low_stock.count') }}')
                .done(function(response) {
                    const count = parseInt(response.count, 10) || 0;
                    const headerBadge = $('#low-stock-count-header');
                    const headerText = $('#low-stock-count-text');
                    const notificationMenu = $('#low-stock-notification-dropdown');
                    if (count > 0) {
                        headerBadge.text(count).show();
                        headerText.text(count);
                        notificationMenu.show();
                    } else {
                        headerBadge.hide();
                        notificationMenu.hide();
                    }
                })
                .fail(function() {
                    console.log('Failed to update low stock count');
                });
            @endif
        }

        function updateOutOfStockProductsCount() {
            @if(auth()->check() && (auth()->user()->hasModulePermission('inventory','read') || auth()->user()->hasRole('admin') || auth()->user()->isSuperAdmin()))
            $.get('{{ route('produk.out_of_stock.count') }}')
                .done(function(response) {
                    const count = parseInt(response.count, 10) || 0;
                    const headerBadge = $('#out-of-stock-count-header');
                    const headerText = $('#out-of-stock-count-text');
                    const notificationMenu = $('#out-of-stock-notification-dropdown');

                    if (count > 0) {
                        headerBadge.text(count).show();
                        headerText.text(count);
                        notificationMenu.show();
                    } else {
                        headerBadge.hide();
                        notificationMenu.hide();
                    }

                    const sidebarContainer = $('#out-of-stock-count-container');
                    const sidebarBadge = $('#out-of-stock-count-badge');
                    if (sidebarContainer.length) {
                        if (count > 0) {
                            if (sidebarBadge.length) {
                                sidebarBadge.text(count);
                            } else {
                                sidebarContainer.html('<small class="label label-danger" id="out-of-stock-count-badge">' + count + '</small>');
                            }
                        } else {
                            sidebarContainer.empty();
                        }
                    }
                })
                .fail(function() {
                    console.log('Failed to update out-of-stock count');
                });
            @endif
        }
        
        // Update count on page load
        $(document).ready(function() {
            updateIncompleteProductsCount();
            updateLowStockProductsCount();
            updateOutOfStockProductsCount();
            
            // Update count every 30 seconds
            setInterval(updateIncompleteProductsCount, 30000);
            setInterval(updateLowStockProductsCount, 30000);
            setInterval(updateOutOfStockProductsCount, 30000);
        });
    </script>
    @stack('scripts')
</body>
</html>
