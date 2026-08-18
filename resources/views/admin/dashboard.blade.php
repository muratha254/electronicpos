@extends('layouts.master')

@section('title')
    Dashboard
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Dashboard</li>
@endsection

@section('content')
<style>
    .dashboard-card {
        border: 1px solid #e5e7eb;
        border-radius: 8px;
        background: #fff;
        padding: 14px;
        margin-bottom: 16px;
        min-height: 92px;
    }
    .dashboard-label {
        color: #6b7280;
        font-size: 12px;
        margin-bottom: 6px;
    }
    .dashboard-value {
        color: #111827;
        font-size: 28px;
        font-weight: 700;
        line-height: 1.1;
    }
    .pay-pill {
        font-size: 11px;
        font-weight: 600;
        border-radius: 999px;
        padding: 2px 8px;
        color: #fff;
    }
    .pill-cash { background: #16a34a; }
    .pill-mpesa { background: #2563eb; }
    .pill-card { background: #9333ea; }
    .pill-split { background: #d97706; }
</style>

<div class="row">
    <div class="col-lg-12">
        <h2 style="margin-top:0; font-weight:700;">Dashboard</h2>
        <p class="text-muted" style="margin-top:-4px;">Overview of your in-store sales and inventory</p>
    </div>
</div>

<div class="row">
    <div class="col-lg-12" style="margin-bottom:8px;">
        <h3 style="margin:0; font-size:18px; font-weight:700;">Today's activity</h3>
        <p class="text-muted" style="margin:4px 0 0;">{{ \Carbon\Carbon::today()->format('l, j M Y') }}</p>
    </div>
</div>
<div class="row">
    <div class="col-md-6 col-sm-6">
        <div class="dashboard-card">
            <div class="dashboard-label">Today's sales</div>
            <div class="dashboard-value">KSh {{ number_format($todaySales ?? 0, 0) }}</div>
        </div>
    </div>
    <div class="col-md-6 col-sm-6">
        <div class="dashboard-card">
            <div class="dashboard-label">Today's profit (est.)</div>
            <div class="dashboard-value">KSh {{ number_format($todayProfit ?? 0, 0) }}</div>
        </div>
    </div>
</div>
<div class="row">
    <div class="col-md-6 col-sm-6">
        <div class="dashboard-card">
            <div class="dashboard-label">Today's purchases</div>
            <div class="dashboard-value">KSh {{ number_format($todayPurchases ?? 0, 0) }}</div>
        </div>
    </div>
    <div class="col-md-6 col-sm-6">
        <div class="dashboard-card">
            <div class="dashboard-label">Today's expenses</div>
            <div class="dashboard-value">KSh {{ number_format($todayExpenses ?? 0, 0) }}</div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-12" style="margin:16px 0 8px;">
        <h3 style="margin:0; font-size:18px; font-weight:700;">All-time totals</h3>
        <p class="text-muted" style="margin:4px 0 0;">Lifetime figures for the current shop</p>
    </div>
</div>

<div class="row">
    <div class="col-md-3 col-sm-6">
        <div class="dashboard-card">
            <div class="dashboard-label">Total Revenue</div>
            <div class="dashboard-value">KSh {{ number_format($dashboardTotalRevenue, 0) }}</div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="dashboard-card">
            <div class="dashboard-label">Total Orders</div>
            <div class="dashboard-value">{{ number_format($dashboardTotalOrders) }}</div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="dashboard-card">
            <div class="dashboard-label">Products</div>
            <div class="dashboard-value">{{ number_format($dashboardProductsCount) }}</div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="dashboard-card">
            <div class="dashboard-label">Low Stock</div>
            <div class="dashboard-value">{{ number_format($dashboardLowStockCount) }}</div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-4 col-sm-6">
        <div class="dashboard-card">
            <div class="dashboard-label">Stock on hand (packs)</div>
            <div class="dashboard-value">{{ number_format($shopStockUnitsTotal ?? 0, 0) }}</div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Recent Sales</h3>
            </div>
            <div class="box-body">
                @forelse($recentSales as $sale)
                    @php
                        $pillClass = 'pill-cash';
                        if (($sale->payment_label ?? '') === 'M-Pesa') {
                            $pillClass = 'pill-mpesa';
                        } elseif (($sale->payment_label ?? '') === 'Card') {
                            $pillClass = 'pill-card';
                        } elseif (($sale->payment_label ?? '') === 'Split') {
                            $pillClass = 'pill-split';
                        }
                    @endphp
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; border-bottom:1px solid #f0f0f0; padding:10px 0;">
                        <div>
                            <div style="font-weight:600;">{{ $sale->product_name }}</div>
                            <small class="text-muted">Qty: {{ number_format($sale->total_qty, 0) }} - {{ \Carbon\Carbon::parse($sale->saledate ?? $sale->created_at)->format('Y-m-d') }}</small>
                        </div>
                        <div style="text-align:right;">
                            <span class="pay-pill {{ $pillClass }}">{{ $sale->payment_label ?? 'Cash' }}</span>
                            <div style="font-weight:700; margin-top:4px;">KSh {{ number_format($sale->bayar, 0) }}</div>
                        </div>
                    </div>
                @empty
                    <p class="text-muted" style="margin-bottom:0;">No recent sales found.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
