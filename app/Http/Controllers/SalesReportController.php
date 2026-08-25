<?php

namespace App\Http\Controllers;

use App\Models\Penjualan;
use App\Models\DailyCash;
use App\Models\Member;
use Illuminate\Http\Request;
use Carbon\Carbon;
use PDF;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Models\Setting;
use App\Services\SalesItemProfitReport;
use App\Services\CustomerCreditService;

class SalesReportController extends Controller
{
    /**
     * Get date range based on filter type
     */
    private function getDateRange($filterType, $startDate = null, $endDate = null)
    {
        $today = Carbon::today();
        
        switch ($filterType) {
            case 'daily':
                return [
                    'start' => $today->copy(),
                    'end' => $today->copy()
                ];
            
            case 'monthly':
                return [
                    'start' => $today->copy()->startOfMonth(),
                    'end' => $today->copy()->endOfMonth()
                ];
            
            case 'yearly':
                return [
                    'start' => $today->copy()->startOfYear(),
                    'end' => $today->copy()->endOfYear()
                ];
            
            case 'custom':
                return [
                    'start' => $startDate ? Carbon::parse($startDate) : $today->copy()->startOfMonth(),
                    'end' => $endDate ? Carbon::parse($endDate) : $today->copy()
                ];
            
            default:
                return [
                    'start' => $today->copy()->startOfMonth(),
                    'end' => $today->copy()
                ];
        }
    }

    /**
     * Sales Summary View
     */
    public function summary(Request $request)
    {
        $filterType = $request->get('filter_type', 'monthly');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $dateRange = $this->getDateRange($filterType, $startDate, $endDate);
        $start = $dateRange['start'];
        $end = $dateRange['end'];

        $report = app(SalesItemProfitReport::class)->build(
            $start->format('Y-m-d'),
            $end->format('Y-m-d')
        );

        $credit = app(CustomerCreditService::class)->creditReportSummary(
            $start->format('Y-m-d'),
            $end->format('Y-m-d')
        );

        return view('sales_report.summary', [
            'reportRows' => $report['rows'],
            'totalQtySold' => $report['totals']['qty_sold'],
            'totalProfit' => $report['totals']['total_profit'],
            'filterType' => $filterType,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'start' => $start,
            'end' => $end,
            'credit' => $credit,
        ]);
    }

    /**
     * Sales Detailed View
     */
    public function detailed(Request $request)
    {
        $filterType = $request->get('filter_type', 'monthly');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        
        $dateRange = $this->getDateRange($filterType, $startDate, $endDate);
        $start = $dateRange['start'];
        $end = $dateRange['end'];
        
        // Get daily cash records
        $dailyCashRecords = DailyCash::whereBetween('date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->get()
            ->keyBy(function($item) {
                return $item->date->format('Y-m-d');
            });
        
        // Get sales
        $salesQuery = Penjualan::with(['member', 'user'])
            ->whereBetween(DB::raw('DATE(created_at)'), [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->orderBy('created_at', 'asc');
        
        if (Schema::hasColumn('penjualan', 'status')) {
            $salesQuery->where('status', 'completed');
        }
        
        $sales = $salesQuery->get();
        
        // Build detailed data with daily totals
        $detailedData = [];
        $currentDate = null;
        $dayTotal = 0;
        $dayCashOnHand = 0;
        $dayNetSales = 0;
        $firstTransactionOfDay = true;
        
        foreach ($sales as $sale) {
            $saleDate = Carbon::parse($sale->created_at)->format('Y-m-d');
            
            // If new day, add daily totals for previous day
            if ($currentDate !== null && $currentDate !== $saleDate) {
                $detailedData[] = [
                    'type' => 'daily_total',
                    'date' => $currentDate,
                    'cash_on_hand' => $dayCashOnHand,
                    'total_sales' => $dayTotal,
                    'net_sales' => $dayNetSales
                ];
                $dayTotal = 0;
                $dayCashOnHand = 0;
                $dayNetSales = 0;
                $firstTransactionOfDay = true;
            }
            
            // If new day, get cash on hand and add header
            if ($currentDate !== $saleDate) {
                $dailyCash = $dailyCashRecords->get($saleDate);
                $dayCashOnHand = $dailyCash ? $dailyCash->opening_cash : 0;
                $currentDate = $saleDate;
                $firstTransactionOfDay = true;
            }
            
            // Add sale transaction
            $detailedData[] = [
                'type' => 'transaction',
                'date' => $saleDate,
                'date_formatted' => Carbon::parse($sale->created_at)->format('F d, Y'),
                'receipt_no' => $sale->receiptno,
                'customer' => $sale->member->nama ?? 'Walk-in Customer',
                'payment_method' => $sale->payment_method ?? 'Cash',
                'amount' => $sale->bayar,
                'paid' => $sale->diterima,
                'balance' => max(0, (float) $sale->bayar - (float) $sale->diterima),
                'payment_status' => \App\Services\CustomerCreditService::statusLabel(
                    method_exists($sale, 'resolvedPaymentStatus') ? $sale->resolvedPaymentStatus() : null
                ),
                'cashier' => $sale->user->name ?? 'N/A',
                'cash_on_hand' => $firstTransactionOfDay ? $dayCashOnHand : null,
                'is_first_of_day' => $firstTransactionOfDay
            ];
            
            $firstTransactionOfDay = false;
            $dayTotal += $sale->bayar;
            $dayNetSales = $dayTotal - $dayCashOnHand;
        }
        
        // Add final day totals
        if ($currentDate !== null) {
            $detailedData[] = [
                'type' => 'daily_total',
                'date' => $currentDate,
                'cash_on_hand' => $dayCashOnHand,
                'total_sales' => $dayTotal,
                'net_sales' => $dayNetSales
            ];
        }
        
        // Calculate overall totals
        $totalCashOnHand = $dailyCashRecords->sum('opening_cash');
        $totalSales = $sales->sum('bayar');
        $totalNetSales = $totalSales - $totalCashOnHand;
        
        return view('sales_report.detailed', compact('detailedData', 'filterType', 'startDate', 'endDate', 'start', 'end', 'totalCashOnHand', 'totalSales', 'totalNetSales'));
    }

    /**
     * Export Summary PDF
     */
    public function exportSummaryPdf(Request $request)
    {
        $filterType = $request->get('filter_type', 'monthly');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $dateRange = $this->getDateRange($filterType, $startDate, $endDate);
        $start = $dateRange['start'];
        $end = $dateRange['end'];

        $report = app(SalesItemProfitReport::class)->build(
            $start->format('Y-m-d'),
            $end->format('Y-m-d')
        );

        $setting = Setting::first();
        $pdf = PDF::loadView('sales_report.summary_pdf', [
            'reportRows' => $report['rows'],
            'totalQtySold' => $report['totals']['qty_sold'],
            'totalProfit' => $report['totals']['total_profit'],
            'start' => $start,
            'end' => $end,
            'setting' => $setting,
        ]);

        return $pdf->download('sales_report_' . $start->format('Y-m-d') . '_to_' . $end->format('Y-m-d') . '.pdf');
    }

    /**
     * Export Detailed PDF
     */
    public function exportDetailedPdf(Request $request)
    {
        $filterType = $request->get('filter_type', 'monthly');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        
        $dateRange = $this->getDateRange($filterType, $startDate, $endDate);
        $start = $dateRange['start'];
        $end = $dateRange['end'];
        
        // Get data (same logic as detailed method)
        $dailyCashRecords = DailyCash::whereBetween('date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->get()
            ->keyBy(function($item) {
                return $item->date->format('Y-m-d');
            });
        
        $salesQuery = Penjualan::with(['member', 'user'])
            ->whereBetween(DB::raw('DATE(created_at)'), [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->orderBy('created_at', 'asc');
        
        if (Schema::hasColumn('penjualan', 'status')) {
            $salesQuery->where('status', 'completed');
        }
        
        $sales = $salesQuery->get();
        
        $detailedData = [];
        $currentDate = null;
        $dayTotal = 0;
        $dayCashOnHand = 0;
        $dayNetSales = 0;
        $firstTransactionOfDay = true;
        
        foreach ($sales as $sale) {
            $saleDate = Carbon::parse($sale->created_at)->format('Y-m-d');
            
            if ($currentDate !== null && $currentDate !== $saleDate) {
                $detailedData[] = [
                    'type' => 'daily_total',
                    'date' => $currentDate,
                    'cash_on_hand' => $dayCashOnHand,
                    'total_sales' => $dayTotal,
                    'net_sales' => $dayNetSales
                ];
                $dayTotal = 0;
                $dayCashOnHand = 0;
                $dayNetSales = 0;
                $firstTransactionOfDay = true;
            }
            
            if ($currentDate !== $saleDate) {
                $dailyCash = $dailyCashRecords->get($saleDate);
                $dayCashOnHand = $dailyCash ? $dailyCash->opening_cash : 0;
                $currentDate = $saleDate;
                $firstTransactionOfDay = true;
            }
            
            $detailedData[] = [
                'type' => 'transaction',
                'date' => $saleDate,
                'date_formatted' => Carbon::parse($sale->created_at)->format('F d, Y'),
                'receipt_no' => $sale->receiptno,
                'customer' => $sale->member->nama ?? 'Walk-in Customer',
                'payment_method' => $sale->payment_method ?? 'Cash',
                'amount' => $sale->bayar,
                'paid' => $sale->diterima,
                'balance' => max(0, (float) $sale->bayar - (float) $sale->diterima),
                'payment_status' => \App\Services\CustomerCreditService::statusLabel(
                    method_exists($sale, 'resolvedPaymentStatus') ? $sale->resolvedPaymentStatus() : null
                ),
                'cashier' => $sale->user->name ?? 'N/A',
                'cash_on_hand' => $firstTransactionOfDay ? $dayCashOnHand : null,
                'is_first_of_day' => $firstTransactionOfDay
            ];
            
            $firstTransactionOfDay = false;
            $dayTotal += $sale->bayar;
            $dayNetSales = $dayTotal - $dayCashOnHand;
        }
        
        if ($currentDate !== null) {
            $detailedData[] = [
                'type' => 'daily_total',
                'date' => $currentDate,
                'cash_on_hand' => $dayCashOnHand,
                'total_sales' => $dayTotal,
                'net_sales' => $dayNetSales
            ];
        }
        
        $totalCashOnHand = $dailyCashRecords->sum('opening_cash');
        $totalSales = $sales->sum('bayar');
        $totalNetSales = $totalSales - $totalCashOnHand;
        
        $setting = Setting::first();
        $pdf = PDF::loadView('sales_report.detailed_pdf', compact('detailedData', 'filterType', 'start', 'end', 'totalCashOnHand', 'totalSales', 'totalNetSales', 'setting'));
        return $pdf->download('sales_detailed_' . $start->format('Y-m-d') . '_to_' . $end->format('Y-m-d') . '.pdf');
    }

    /**
     * Export Summary Excel
     */
    public function exportSummaryExcel(Request $request)
    {
        $filterType = $request->get('filter_type', 'monthly');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $dateRange = $this->getDateRange($filterType, $startDate, $endDate);
        $start = $dateRange['start'];
        $end = $dateRange['end'];

        $report = app(SalesItemProfitReport::class)->build(
            $start->format('Y-m-d'),
            $end->format('Y-m-d')
        );

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'Sales Report');
        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A2', 'Period: ' . $start->format('F d, Y') . ' to ' . $end->format('F d, Y'));
        $sheet->mergeCells('A2:F2');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $row = 4;
        $headers = ['Item Name', 'Qty Sold', 'Buying Price (BP)', 'Selling Price (SP)', 'Profit per Unit', 'Total Profit'];
        foreach ($headers as $i => $header) {
            $col = chr(65 + $i);
            $sheet->setCellValue($col . $row, $header);
        }
        $sheet->getStyle('A' . $row . ':F' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row . ':F' . $row)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE0E0E0');

        $row++;
        foreach ($report['rows'] as $item) {
            $sheet->setCellValue('A' . $row, $item['item_name']);
            $sheet->setCellValue('B' . $row, $item['qty_sold']);
            $sheet->setCellValue('C' . $row, $item['buying_price']);
            $sheet->setCellValue('D' . $row, $item['selling_price']);
            $sheet->setCellValue('E' . $row, $item['profit_per_unit']);
            $sheet->setCellValue('F' . $row, $item['total_profit']);
            $row++;
        }

        $sheet->setCellValue('A' . $row, 'Total');
        $sheet->setCellValue('B' . $row, $report['totals']['qty_sold']);
        $sheet->setCellValue('F' . $row, $report['totals']['total_profit']);
        $sheet->getStyle('A' . $row . ':F' . $row)->getFont()->setBold(true);
        $sheet->getStyle('A' . $row . ':F' . $row)->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFD4EDDA');

        foreach (range('B', 'F') as $col) {
            $sheet->getStyle($col . '5:' . $col . $row)->getNumberFormat()->setFormatCode('#,##0');
        }

        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'sales_report_' . $start->format('Y-m-d') . '_to_' . $end->format('Y-m-d') . '.xlsx';

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    /**
     * Export Detailed Excel
     */
    public function exportDetailedExcel(Request $request)
    {
        $filterType = $request->get('filter_type', 'monthly');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        
        $dateRange = $this->getDateRange($filterType, $startDate, $endDate);
        $start = $dateRange['start'];
        $end = $dateRange['end'];
        
        // Get data (same logic as detailed method)
        $dailyCashRecords = DailyCash::whereBetween('date', [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->get()
            ->keyBy(function($item) {
                return $item->date->format('Y-m-d');
            });
        
        $salesQuery = Penjualan::with(['member', 'user'])
            ->whereBetween(DB::raw('DATE(created_at)'), [$start->format('Y-m-d'), $end->format('Y-m-d')])
            ->orderBy('created_at', 'asc');
        
        if (Schema::hasColumn('penjualan', 'status')) {
            $salesQuery->where('status', 'completed');
        }
        
        $sales = $salesQuery->get();
        
        $detailedData = [];
        $currentDate = null;
        $dayTotal = 0;
        $dayCashOnHand = 0;
        $dayNetSales = 0;
        $firstTransactionOfDay = true;
        
        foreach ($sales as $sale) {
            $saleDate = Carbon::parse($sale->created_at)->format('Y-m-d');
            
            if ($currentDate !== null && $currentDate !== $saleDate) {
                $detailedData[] = [
                    'type' => 'daily_total',
                    'date' => $currentDate,
                    'cash_on_hand' => $dayCashOnHand,
                    'total_sales' => $dayTotal,
                    'net_sales' => $dayNetSales
                ];
                $dayTotal = 0;
                $dayCashOnHand = 0;
                $dayNetSales = 0;
                $firstTransactionOfDay = true;
            }
            
            if ($currentDate !== $saleDate) {
                $dailyCash = $dailyCashRecords->get($saleDate);
                $dayCashOnHand = $dailyCash ? $dailyCash->opening_cash : 0;
                $currentDate = $saleDate;
                $firstTransactionOfDay = true;
            }
            
            $detailedData[] = [
                'type' => 'transaction',
                'date' => $saleDate,
                'date_formatted' => Carbon::parse($sale->created_at)->format('F d, Y'),
                'receipt_no' => $sale->receiptno,
                'customer' => $sale->member->nama ?? 'Walk-in Customer',
                'payment_method' => $sale->payment_method ?? 'Cash',
                'amount' => $sale->bayar,
                'paid' => $sale->diterima,
                'balance' => max(0, (float) $sale->bayar - (float) $sale->diterima),
                'payment_status' => \App\Services\CustomerCreditService::statusLabel(
                    method_exists($sale, 'resolvedPaymentStatus') ? $sale->resolvedPaymentStatus() : null
                ),
                'cashier' => $sale->user->name ?? 'N/A',
                'cash_on_hand' => $firstTransactionOfDay ? $dayCashOnHand : null,
                'is_first_of_day' => $firstTransactionOfDay
            ];
            
            $firstTransactionOfDay = false;
            $dayTotal += $sale->bayar;
            $dayNetSales = $dayTotal - $dayCashOnHand;
        }
        
        if ($currentDate !== null) {
            $detailedData[] = [
                'type' => 'daily_total',
                'date' => $currentDate,
                'cash_on_hand' => $dayCashOnHand,
                'total_sales' => $dayTotal,
                'net_sales' => $dayNetSales
            ];
        }
        
        $totalCashOnHand = $dailyCashRecords->sum('opening_cash');
        $totalSales = $sales->sum('bayar');
        $totalNetSales = $totalSales - $totalCashOnHand;
        
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Header
        $sheet->setCellValue('A1', 'Sales Detailed Report');
        $sheet->mergeCells('A1:H1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        $sheet->setCellValue('A2', 'Period: ' . $start->format('F d, Y') . ' to ' . $end->format('F d, Y'));
        $sheet->mergeCells('A2:H2');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        // Column headers
        $row = 4;
        $sheet->setCellValue('A' . $row, 'Date');
        $sheet->setCellValue('B' . $row, 'Receipt No');
        $sheet->setCellValue('C' . $row, 'Customer');
        $sheet->setCellValue('D' . $row, 'Payment Type');
        $sheet->setCellValue('E' . $row, 'Sale Amount');
        $sheet->setCellValue('F' . $row, 'Cash on Hand');
        $sheet->setCellValue('G' . $row, 'Daily Total Sales');
        $sheet->setCellValue('H' . $row, 'Net Sales');
        
        $headerStyle = $sheet->getStyle('A' . $row . ':H' . $row);
        $headerStyle->getFont()->setBold(true);
        $headerStyle->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFE0E0E0');
        $headerStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        // Data rows
        $row++;
        foreach ($detailedData as $data) {
            if ($data['type'] == 'transaction') {
                $sheet->setCellValue('A' . $row, $data['date_formatted']);
                $sheet->setCellValue('B' . $row, $data['receipt_no']);
                $sheet->setCellValue('C' . $row, $data['customer']);
                $sheet->setCellValue('D' . $row, $data['payment_method']);
                $sheet->setCellValue('E' . $row, $data['amount']);
                $sheet->setCellValue('F' . $row, $data['cash_on_hand'] ?? '');
                $sheet->setCellValue('G' . $row, '');
                $sheet->setCellValue('H' . $row, '');
                
                // Format currency columns
                $sheet->getStyle('E' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
                if ($data['cash_on_hand'] !== null) {
                    $sheet->getStyle('F' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
                }
            } else {
                // Daily total row
                $sheet->setCellValue('A' . $row, 'Daily Totals for ' . date('F d, Y', strtotime($data['date'])));
                $sheet->mergeCells('A' . $row . ':E' . $row);
                $sheet->setCellValue('F' . $row, $data['cash_on_hand']);
                $sheet->setCellValue('G' . $row, $data['total_sales']);
                $sheet->setCellValue('H' . $row, $data['net_sales']);
                
                $dailyTotalStyle = $sheet->getStyle('A' . $row . ':H' . $row);
                $dailyTotalStyle->getFont()->setBold(true);
                $dailyTotalStyle->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setARGB('FFF0F0F0');
                
                $sheet->getStyle('F' . $row . ':H' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
            }
            $row++;
        }
        
        // Grand total row
        $sheet->setCellValue('A' . $row, 'Grand Total');
        $sheet->mergeCells('A' . $row . ':E' . $row);
        $sheet->setCellValue('F' . $row, $totalCashOnHand);
        $sheet->setCellValue('G' . $row, $totalSales);
        $sheet->setCellValue('H' . $row, $totalNetSales);
        
        $totalStyle = $sheet->getStyle('A' . $row . ':H' . $row);
        $totalStyle->getFont()->setBold(true);
        $totalStyle->getFill()
            ->setFillType(Fill::FILL_SOLID)
            ->getStartColor()->setARGB('FFD4EDDA');
        $sheet->getStyle('F' . $row . ':H' . $row)->getNumberFormat()->setFormatCode('#,##0.00');
        
        // Auto-size columns
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        $writer = new Xlsx($spreadsheet);
        $filename = 'sales_detailed_' . $start->format('Y-m-d') . '_to_' . $end->format('Y-m-d') . '.xlsx';
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $writer->save('php://output');
        exit;
    }
}
