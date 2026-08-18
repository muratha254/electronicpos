@extends('layouts.master')

@section('title')
    Bin Card - {{ $product->nama_produk }}
@endsection

@section('breadcrumb')
    @parent
    <li><a href="{{ route('produk.index') }}">Products</a></li>
    <li class="active">Bin Card</li>
@endsection

@push('css')
<style>
    @media print {
        body * {
            visibility: hidden;
        }
        .print-section, .print-section * {
            visibility: visible;
        }
        .print-section {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
        }
        .no-print {
            display: none !important;
        }
        .box {
            border: none !important;
            box-shadow: none !important;
        }
        .table {
            border-collapse: collapse !important;
        }
        .table th, .table td {
            border: 1px solid #000 !important;
            padding: 5px !important;
        }
    }
    .print-section {
        display: none;
    }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-lg-12">
        <!-- Header Section -->
        <div class="box">
            <div class="box-header with-border">
                <div class="row">
                    <div class="col-md-6">
                        <a href="{{ route('produk.index') }}" class="btn btn-default btn-flat">
                            <i class="fa fa-arrow-left"></i> Back
                        </a>
                        <h3 class="box-title" style="margin-left: 10px;">{{ $product->nama_produk }}</h3>
                        <p style="margin: 5px 0 0 10px; color: #666;">
                            <strong>Product Code:</strong> {{ $product->item_code ?? $product->kode_produk ?? 'N/A' }}
                        </p>
                    </div>
                    <div class="col-md-6 text-right">
                        <button onclick="printBinCard()" class="btn btn-default btn-flat no-print">
                            <i class="fa fa-print"></i> Print Bin Card
                        </button>
                        <a href="{{ route('produk.index') }}" class="btn btn-primary btn-flat">
                            <i class="fa fa-plus"></i> Add to My Catalog
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Top Info Section -->
        <div class="row" style="margin-bottom: 15px;">
            <div class="col-md-12">
                <div class="box">
                    <div class="box-body">
                        <div class="row">
                            <div class="col-md-3">
                                <strong>Stock Unit:</strong> Item
                            </div>
                            <div class="col-md-3">
                                <strong>Unit Cost:</strong> Ksh {{ number_format($product->harga_beli ?? 0, 2) }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Stock Summary Cards -->
        <div class="row">
            <div class="col-md-4">
                <div class="info-box">
                    <span class="info-box-icon bg-blue"><i class="fa fa-archive"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Initial Stock</span>
                        <span class="info-box-number">{{ number_format($stockSummary['initial_stock'] ?? 0, 2) }}</span>
                        <span class="info-box-text">items</span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box">
                    <span class="info-box-icon bg-red"><i class="fa fa-shopping-cart"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Sold</span>
                        <span class="info-box-number">{{ number_format($stockSummary['total_sold'] ?? 0, 2) }}</span>
                        <span class="info-box-text">items</span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="info-box">
                    <span class="info-box-icon bg-green"><i class="fa fa-cubes"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Remaining Stock</span>
                        <span class="info-box-number">{{ number_format($stockSummary['remaining_stock'] ?? 0, 2) }}</span>
                        @if($product->stok > 0)
                            <span class="label label-success" style="font-size: 11px;">In Stock</span>
                        @else
                            <span class="label label-danger" style="font-size: 11px;">Out of Stock</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Additional Product Information Cards -->
        <div class="row">
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-yellow"><i class="fa fa-dollar"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Buying Price</span>
                        <span class="info-box-number">Ksh {{ number_format($product->harga_beli ?? 0, 2) }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-green"><i class="fa fa-tags"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Selling Price</span>
                        <span class="info-box-number">Ksh {{ number_format($product->harga_jual ?? 0, 2) }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-orange"><i class="fa fa-line-chart"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Reorder Level</span>
                        <span class="info-box-number">{{ number_format($product->reorder ?? 0) }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="info-box">
                    <span class="info-box-icon bg-aqua"><i class="fa fa-info-circle"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Current Stock</span>
                        <span class="info-box-number">{{ number_format($product->stok ?? 0, 2) }}</span>
                        <span class="info-box-text">items available</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Product Information Section -->
        <div class="row">
            <div class="col-md-6">
                <div class="box">
                    <div class="box-header with-border">
                        <h3 class="box-title">Product Information</h3>
                        <small class="text-muted">Basic details about this product</small>
                    </div>
                    <div class="box-body">
                        <table class="table table-bordered">
                            <tr>
                                <th width="40%">Product Name</th>
                                <td>{{ $product->nama_produk }}</td>
                            </tr>
                            <tr>
                                <th>Product Code</th>
                                <td>{{ $product->item_code ?? $product->kode_produk ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <th>Category</th>
                                <td>{{ $product->nama_kategori ?? (optional($product->kategori)->nama_kategori ?? '-') }}</td>
                            </tr>
                            <tr>
                                <th>Supplier</th>
                                <td>{{ $product->nama_supplier ?? (optional($product->supplier)->nama ?? '-') }}</td>
                            </tr>
                            <tr>
                                <th>Unit Cost</th>
                                <td>Ksh {{ number_format($product->harga_beli ?? 0, 2) }}</td>
                            </tr>
                            <tr>
                                <th>Selling Price</th>
                                <td>Ksh {{ number_format($product->harga_jual ?? 0, 2) }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="box">
                    <div class="box-header with-border">
                        <h3 class="box-title">
                            <i class="fa fa-sticky-note text-yellow"></i> Product Notes
                        </h3>
                        <small class="text-muted">General notes for this item</small>
                    </div>
                    <div class="box-body">
                        <p>{{ $product->deskripsi ?: 'No special notes recorded.' }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Stock Movements Section -->
        <div class="row">
            <div class="col-lg-12">
                <div class="box">
                    <div class="box-header with-border">
                        <h3 class="box-title">Recent Stock Movements</h3>
                        <small class="text-muted">Last {{ $stockMovements->count() }} stock transactions</small>
                    </div>
                    <div class="box-body table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Batch</th>
                                    <th>Qty</th>
                                    <th>Balance</th>
                                    <th>Reference</th>
                                    <th>Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($stockMovements as $movement)
                                <tr>
                                    <td>{{ $movement['date'] }}</td>
                                    <td>
                                        <span class="label {{ $movement['type_class'] }}">{{ $movement['type'] }}</span>
                                    </td>
                                    <td>{{ $movement['batch'] }}</td>
                                    <td>
                                        @if($movement['quantity'] < 0)
                                            <span class="text-danger">{{ number_format($movement['quantity'], 0) }}</span>
                                        @else
                                            <span class="text-success">+{{ number_format($movement['quantity'], 0) }}</span>
                                        @endif
                                    </td>
                                    <td>{{ number_format($movement['balance'] ?? 0, 0) }}</td>
                                    <td>{{ $movement['reference'] }}</td>
                                    <td>{{ $movement['notes'] }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted">No stock movements recorded</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

<!-- Print Section -->
<div class="print-section">
    <div style="padding: 20px; font-family: Arial, sans-serif;">
        <!-- Header -->
        <div style="margin-bottom: 20px;">
            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                <div style="font-size: 12px; color: #666;">
                    {{ date('d/m/Y, H:i') }}
                </div>
                <div style="text-align: right; font-weight: bold; font-size: 16px;">
                    Bin Card {{ $product->item_code ?? $product->kode_produk ?? 'N/A' }}
                </div>
            </div>
            
            <div style="display: flex; align-items: center; margin-bottom: 10px;">
                @if($setting && $setting->path_logo)
                    <img src="{{ url($setting->path_logo) }}" alt="Logo" style="height: 50px; margin-right: 15px;">
                @endif
                <div>
                    <div style="font-size: 18px; font-weight: bold;">{{ $product->nama_produk }}</div>
                    <div style="font-size: 12px; color: #666; margin-top: 5px;">
                        Bin Card - {{ $shop->shop_name ?? ($setting->nama_perusahaan ?? 'Main Branch') }}<br>
                        {{ $setting->alamat ?? 'Nairobi, Kenya' }} | {{ $setting->telepon ?? '+254700000000' }}
                    </div>
                </div>
            </div>
            
            <div style="font-size: 11px; margin-top: 10px; border-top: 1px solid #ddd; padding-top: 10px;">
                <strong>Product:</strong> {{ $product->nama_produk }} | 
                <strong>Code:</strong> {{ $product->item_code ?? $product->kode_produk ?? 'N/A' }} | 
                <strong>Category:</strong> {{ $product->nama_kategori ?? (optional($product->kategori)->nama_kategori ?? '-') }} | 
                <strong>Printed:</strong> {{ date('d/m/Y, H:i:s') }}
            </div>
        </div>
        
        <div style="display: flex; gap: 20px; margin-bottom: 20px;">
            <!-- Main Content -->
            <div style="flex: 1;">
                <!-- Current Batches -->
                <div style="margin-bottom: 20px;">
                    <h4 style="margin: 0 0 10px 0; font-size: 14px; font-weight: bold; text-transform: uppercase;">CURRENT BATCHES</h4>
                    <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
                        <thead>
                            <tr style="background-color: #f5f5f5;">
                                <th style="border: 1px solid #000; padding: 8px; text-align: left; font-size: 11px;">Batch</th>
                                <th style="border: 1px solid #000; padding: 8px; text-align: right; font-size: 11px;">Qty</th>
                                <th style="border: 1px solid #000; padding: 8px; text-align: left; font-size: 11px;">Expiry</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($batches as $batch)
                            <tr>
                                <td style="border: 1px solid #000; padding: 5px; font-size: 11px;">{{ $batch['batch_number'] }}</td>
                                <td style="border: 1px solid #000; padding: 5px; text-align: right; font-size: 11px;">{{ number_format($batch['quantity'], 0) }}</td>
                                <td style="border: 1px solid #000; padding: 5px; font-size: 11px;">{{ $batch['expiry_date'] ?? 'N/A' }} @if($batch['expiry_date']), 03:00:00 @endif</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="3" style="border: 1px solid #000; padding: 5px; text-align: center; font-size: 11px;">No batches available</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                <!-- Movement History -->
                <div>
                    <h4 style="margin: 0 0 10px 0; font-size: 14px; font-weight: bold; text-transform: uppercase;">MOVEMENT HISTORY</h4>
                    <table style="width: 100%; border-collapse: collapse; border: 1px solid #000;">
                        <thead>
                            <tr style="background-color: #f5f5f5;">
                                <th style="border: 1px solid #000; padding: 8px; text-align: left; font-size: 11px;">Date</th>
                                <th style="border: 1px solid #000; padding: 8px; text-align: left; font-size: 11px;">Type</th>
                                <th style="border: 1px solid #000; padding: 8px; text-align: left; font-size: 11px;">Batch</th>
                                <th style="border: 1px solid #000; padding: 8px; text-align: right; font-size: 11px;">Qty</th>
                                <th style="border: 1px solid #000; padding: 8px; text-align: right; font-size: 11px;">Balance</th>
                                <th style="border: 1px solid #000; padding: 8px; text-align: left; font-size: 11px;">Reference</th>
                                <th style="border: 1px solid #000; padding: 8px; text-align: left; font-size: 11px;">Notes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($stockMovements as $movement)
                            <tr>
                                <td style="border: 1px solid #000; padding: 5px; font-size: 11px;">{{ $movement['date'] }}</td>
                                <td style="border: 1px solid #000; padding: 5px; font-size: 11px;">{{ $movement['type'] }}</td>
                                <td style="border: 1px solid #000; padding: 5px; font-size: 11px;">{{ $movement['batch'] }}</td>
                                <td style="border: 1px solid #000; padding: 5px; text-align: right; font-size: 11px;">
                                    @if($movement['quantity'] < 0)
                                        {{ number_format($movement['quantity'], 0) }}
                                    @else
                                        +{{ number_format($movement['quantity'], 0) }}
                                    @endif
                                </td>
                                <td style="border: 1px solid #000; padding: 5px; text-align: right; font-size: 11px;">{{ number_format($movement['balance'] ?? 0, 0) }}</td>
                                <td style="border: 1px solid #000; padding: 5px; font-size: 11px;">{{ $movement['reference'] }}</td>
                                <td style="border: 1px solid #000; padding: 5px; font-size: 11px;">{{ $movement['notes'] }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" style="border: 1px solid #000; padding: 5px; text-align: center; font-size: 11px;">No stock movements recorded</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Stock Summary Box -->
            <div style="width: 200px; border: 1px solid #000; padding: 15px; background-color: #f9f9f9;">
                <div style="margin-bottom: 15px;">
                    <div style="font-size: 11px; margin-bottom: 5px;"><strong>Current Stock:</strong></div>
                    <div style="font-size: 18px; font-weight: bold;">{{ number_format($product->stok ?? 0, 0) }}</div>
                </div>
                <div style="margin-bottom: 15px;">
                    <div style="font-size: 11px; margin-bottom: 5px;"><strong>Items Sold:</strong></div>
                    <div style="font-size: 14px; font-weight: bold;">{{ number_format($stockSummary['total_sold'] ?? 0, 0) }}</div>
                </div>
                <div style="margin-bottom: 15px;">
                    <div style="font-size: 11px; margin-bottom: 5px;"><strong>Remaining Stock:</strong></div>
                    <div style="font-size: 14px; font-weight: bold;">{{ number_format($stockSummary['remaining_stock'] ?? 0, 0) }}</div>
                </div>
                <div style="margin-bottom: 15px;">
                    <div style="font-size: 11px; margin-bottom: 5px;"><strong>Reorder Level:</strong></div>
                    <div style="font-size: 14px;">{{ number_format($product->reorder ?? 0, 0) }}</div>
                </div>
                <div>
                    <div style="font-size: 11px; margin-bottom: 5px;"><strong>Reorder Quantity:</strong></div>
                    <div style="font-size: 14px;">{{ number_format($product->reorder ?? 50, 0) }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Print functionality
    function printBinCard() {
        // Show print section
        $('.print-section').show();
        window.print();
        // Hide print section after printing
        setTimeout(function() {
            $('.print-section').hide();
        }, 1000);
    }
</script>
@endpush

