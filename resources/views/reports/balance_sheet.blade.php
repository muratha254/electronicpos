@extends('layouts.master')

@section('title')
    Balance Sheet
@endsection

@section('breadcrumb')
    @parent
    <li class="active">Balance Sheet</li>
@endsection

@section('content')
<div class="row">
    <div class="col-lg-12">
        <div class="box">
            <div class="box-header with-border">
                <h3 class="box-title">Balance Sheet <small class="text-muted">(simplified snapshot)</small></h3>
                <div class="box-tools">
                    <a href="{{ route('reports.balance-sheet.export-pdf', request()->query()) }}" class="btn btn-success btn-sm btn-flat" target="_blank">
                        <i class="fa fa-file-pdf-o"></i> Export PDF
                    </a>
                </div>
            </div>
            <div class="box-body">
                <form method="GET" action="{{ route('reports.balance-sheet') }}" class="form-inline" style="margin-bottom: 20px;">
                    <div class="form-group">
                        <label for="as_of">As at</label>
                        <input type="date" name="as_of" id="as_of" class="form-control input-sm" value="{{ $as_of }}">
                    </div>
                    @if(!empty($is_admin_like) && $is_admin_like)
                    <div class="form-group" style="margin-left: 12px;">
                        <label for="shop_id">Branch</label>
                        <select name="shop_id" id="shop_id" class="form-control input-sm">
                            <option value="all" {{ request('shop_id', 'all') === 'all' || request('shop_id') === '' ? 'selected' : '' }}>All branches</option>
                            @foreach($shops as $id => $name)
                                <option value="{{ $id }}" {{ (string) request('shop_id') === (string) $id ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    <button type="submit" class="btn btn-primary btn-sm" style="margin-left: 10px;"><i class="fa fa-filter"></i> Apply</button>
                </form>

                <div class="alert alert-info">
                    <strong>Scope:</strong> {{ $shop_label }}.
                    Inventory and supplier payables follow the branch filter above.
                    <strong>Cash</strong> uses balances from <a href="{{ route('account.index') }}">Accounts</a> (same totals for all branch filters).
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <h4 class="text-bold text-primary" style="border-bottom: 2px solid #3c8dbc; padding-bottom: 8px;">Assets</h4>
                        <table class="table table-bordered table-condensed">
                            <thead>
                                <tr class="bg-gray-active">
                                    <th>Description</th>
                                    <th class="text-right" style="width: 140px;">Amount (Ksh)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td colspan="2"><strong>Cash &amp; payment accounts</strong></td>
                                </tr>
                                @forelse($cash_accounts as $acc)
                                <tr>
                                    <td style="padding-left: 20px;">{{ $acc->name }}</td>
                                    <td class="text-right">{{ number_format($acc->balance, 2) }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="2" class="text-muted">No active accounts.</td>
                                </tr>
                                @endforelse
                                <tr class="info">
                                    <th>Total cash &amp; equivalents</th>
                                    <th class="text-right">{{ number_format($total_cash, 2) }}</th>
                                </tr>
                                <tr>
                                    <td><strong>Inventory</strong> <span class="text-muted small">(stock &times; cost)</span></td>
                                    <td class="text-right">{{ number_format($inventory_value, 2) }}</td>
                                </tr>
                                <tr class="success">
                                    <th>TOTAL ASSETS</th>
                                    <th class="text-right">{{ number_format($total_assets, 2) }}</th>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h4 class="text-bold text-danger" style="border-bottom: 2px solid #dd4b39; padding-bottom: 8px;">Liabilities &amp; equity</h4>
                        <table class="table table-bordered table-condensed">
                            <thead>
                                <tr class="bg-gray-active">
                                    <th>Description</th>
                                    <th class="text-right" style="width: 140px;">Amount (Ksh)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Accounts payable (unpaid purchase lines)</td>
                                    <td class="text-right">{{ number_format($purchase_payables, 2) }}</td>
                                </tr>
                                <tr>
                                    <td>Supplier opening balances (unpaid portion)</td>
                                    <td class="text-right">{{ number_format($supplier_opening_payable, 2) }}</td>
                                </tr>
                                <tr class="warning">
                                    <th>TOTAL LIABILITIES</th>
                                    <th class="text-right">{{ number_format($total_liabilities, 2) }}</th>
                                </tr>
                                <tr class="{{ $equity >= 0 ? 'success' : 'danger' }}">
                                    <th>Net position (assets &minus; liabilities)</th>
                                    <th class="text-right">{{ number_format($equity, 2) }}</th>
                                </tr>
                            </tbody>
                        </table>
                        <p class="text-muted small">
                            This is a management snapshot, not full statutory financial statements.
                            Figures use live data from products, purchases, suppliers, and payment accounts.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
