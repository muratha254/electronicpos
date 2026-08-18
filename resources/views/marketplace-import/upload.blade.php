@extends('layouts.master')

@section('title')
    Marketplace Excel import
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Marketplace import</li>
@endsection

@push('css')
<style>
    .mpi-wrap { max-width: 720px; margin: 0 auto; }
    .mpi-panel { background: #fff; border-radius: 12px; border: 1px solid #e8ecf4; padding: 22px 24px; margin-bottom: 18px; }
    .mpi-panel h2 { margin: 0 0 8px 0; font-size: 24px; font-weight: 700; color: #0f172a; }
    .mpi-meta { color: #64748b; font-size: 14px; margin-bottom: 18px; }
    .mpi-btn { background: #0a1f57; color: #fff !important; border: none; border-radius: 10px; padding: 10px 20px; font-weight: 600; }
    .mpi-btn:hover { background: #0f2f78; color: #fff !important; }
    .mpi-summary { display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr)); gap: 12px; }
    .mpi-stat { background: #f8fafc; border-radius: 10px; padding: 12px 14px; border: 1px solid #e8ecf4; }
    .mpi-stat .l { font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: 700; }
    .mpi-stat .v { font-size: 20px; font-weight: 700; color: #0f172a; }
    .mpi-links a { margin-right: 14px; font-weight: 600; }
</style>
@endpush

@section('content')
<div class="mpi-wrap">
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('error') }}</div>
    @endif
    @if(session('success'))
        <div class="alert alert-success alert-dismissible"><button type="button" class="close" data-dismiss="alert">&times;</button>{{ session('success') }}</div>
    @endif

    @if(!empty($migrationMissing))
        <div class="alert alert-warning">Run <code>php artisan migrate</code> to enable marketplace Excel import.</div>
    @endif

    <div class="mpi-panel">
        <h2>Import marketplace orders</h2>
        <p class="mpi-meta">Upload an Excel export from Jumia or Kilimall. Column mapping lives in <code>config/marketplace_import.php</code>.</p>
        <p class="mpi-meta" style="margin-top:8px;"><strong>Jumia statements</strong> list several rows per item (Item Price, Commission, Shipping). Those rows are merged automatically using <strong>Order No.</strong> + <strong>Order Item ID</strong>. If your sheet has different column positions, edit <code>jumia_column_indexes</code> (0-based) or set <code>MARKETPLACE_JUMIA_USE_FIXED_INDEXES=false</code> to match headers by name.</p>
        <p class="mpi-meta" style="margin-top:8px;"><strong>Kilimall</strong> files often include many worksheets (fees, storage, etc.). The importer opens the workbook and reads the <strong>bill_details</strong> tab (or the first sheet whose headers look like an order line: <code>order_sn</code>, <code>goods_num</code>, SKU). Other sheets are ignored. Status can be inferred: negative <code>goods_num</code> → returned, otherwise delivered.</p>

        <form action="{{ route('marketplace-import.store') }}" method="post" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label>Marketplace</label>
                <select name="marketplace" class="form-control" required style="max-width: 280px;">
                    <option value="jumia">Jumia</option>
                    <option value="kilimall">Kilimall</option>
                </select>
            </div>
            <div class="form-group">
                <label>Excel file (.xlsx, .xls, .csv)</label>
                <input type="file" name="file" class="form-control" required accept=".xlsx,.xls,.csv">
                @error('file')
                    <span class="text-danger">{{ $message }}</span>
                @enderror
                @error('marketplace')
                    <span class="text-danger">{{ $message }}</span>
                @enderror
            </div>
            <button type="submit" class="btn mpi-btn" @if(!empty($migrationMissing)) disabled @endif>Upload &amp; import</button>
        </form>
    </div>

    @if(session('import_summary'))
        @php $s = session('import_summary'); @endphp
        <div class="mpi-panel">
            <h3 style="margin-top:0; font-size:18px; font-weight:700;">Import summary</h3>
            <div class="mpi-summary">
                <div class="mpi-stat"><div class="l">Total rows scanned</div><div class="v">{{ number_format($s['total_rows'] ?? 0) }}</div></div>
                <div class="mpi-stat"><div class="l">Imported</div><div class="v">{{ number_format($s['imported_rows'] ?? 0) }}</div></div>
                <div class="mpi-stat"><div class="l">Matched products</div><div class="v">{{ number_format($s['matched_rows'] ?? 0) }}</div></div>
                <div class="mpi-stat"><div class="l">Unmatched</div><div class="v">{{ number_format($s['unmatched_rows'] ?? 0) }}</div></div>
                <div class="mpi-stat"><div class="l">Stock deductions</div><div class="v">{{ number_format($s['stock_deduct_events'] ?? 0) }}</div></div>
                <div class="mpi-stat"><div class="l">Stock returns</div><div class="v">{{ number_format($s['stock_return_events'] ?? 0) }}</div></div>
                <div class="mpi-stat"><div class="l">Skipped (empty)</div><div class="v">{{ number_format($s['skipped_empty'] ?? 0) }}</div></div>
                <div class="mpi-stat"><div class="l">Skipped (invalid)</div><div class="v">{{ number_format($s['skipped_invalid'] ?? 0) }}</div></div>
                <div class="mpi-stat"><div class="l">Idempotent / no-op</div><div class="v">{{ number_format($s['duplicate_skipped'] ?? 0) }}</div></div>
            </div>
        </div>
    @endif

    <p class="mpi-links">
        <a href="{{ route('marketplace-import.sales-report') }}">Sales report (imports)</a>
        <a href="{{ route('marketplace-import.inventory-logs') }}">Inventory movement log</a>
    </p>
</div>
@endsection
