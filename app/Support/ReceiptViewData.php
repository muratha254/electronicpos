<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class ReceiptViewData
{
    public static function for($setting, $penjualan): array
    {
        $receiptTitle = trim((string) ($setting->receipt_title ?? ''));
        if ($receiptTitle === '') {
            $receiptTitle = 'Sales Receipt';
        }

        $receiptTagline = trim((string) ($setting->receipt_tagline ?? ''));

        $receiptLocations = collect(preg_split('/\r\n|\r|\n/', trim((string) ($setting->receipt_location ?? ''))))
            ->map(function ($line) {
                return trim((string) $line);
            })
            ->filter()
            ->values();

        if ($receiptLocations->isEmpty()) {
            $fallbackAddress = trim((string) ($setting->alamat ?? ''));
            if ($fallbackAddress !== '') {
                $receiptLocations = collect(preg_split('/\r\n|\r|\n/', $fallbackAddress))
                    ->map(function ($line) {
                        return trim((string) $line);
                    })
                    ->filter()
                    ->values();
            }
        }

        $receiptTel = trim((string) ($setting->receipt_telephone ?? ''));
        if ($receiptTel === '') {
            $receiptTel = trim((string) ($setting->telepon ?? ''));
        }

        $receiptWhatsapp = trim((string) ($setting->receipt_whatsapp ?? ''));

        $receiptPolicy = trim((string) ($setting->receipt_policy_text ?? ''));
        if ($receiptPolicy === '') {
            $receiptPolicy = 'Goods once sold are not re-accepted.';
        }

        $receiptEoe = trim((string) ($setting->receipt_eoe_text ?? ''));
        if ($receiptEoe === '') {
            $receiptEoe = 'E.&O.E.';
        }

        $saleDate = $penjualan->saledate ?? $penjualan->created_at ?? now();
        if (! $saleDate instanceof \DateTimeInterface) {
            $saleDate = Carbon::parse($saleDate);
        }

        $customerName = '';
        $customerPhone = '';
        if (! empty($penjualan->member) && trim((string) ($penjualan->member->nama ?? '')) !== '') {
            $customerName = trim((string) $penjualan->member->nama);
            $customerPhone = trim((string) ($penjualan->member->telepon ?? ''));
        }
        if ($customerName === '') {
            $customerName = 'Walk-in Customer';
        }

        $receiptPayable = (float) ($penjualan->bayar ?? 0);
        if ($receiptPayable <= 0) {
            $receiptPayable = (float) ($penjualan->total_harga ?? 0);
        }
        $receiptPaid = (float) ($penjualan->diterima ?? 0);
        $receiptBalance = max(0, $receiptPayable - $receiptPaid);
        $receiptPaymentStatus = \App\Services\CustomerCreditService::statusLabel(
            method_exists($penjualan, 'resolvedPaymentStatus')
                ? $penjualan->resolvedPaymentStatus()
                : \App\Services\CustomerCreditService::statusFromAmounts($receiptPayable, $receiptPaid)
        );

        $logoPath = trim((string) ($setting->path_logo ?? ''));

        $servedByName = '';
        if (! empty($penjualan->user) && trim((string) ($penjualan->user->name ?? '')) !== '') {
            $servedByName = trim((string) $penjualan->user->name);
        } elseif (auth()->check()) {
            $servedByName = trim((string) auth()->user()->name);
        }

        return compact(
            'receiptTitle',
            'receiptTagline',
            'receiptLocations',
            'receiptTel',
            'receiptWhatsapp',
            'receiptPolicy',
            'receiptEoe',
            'saleDate',
            'customerName',
            'customerPhone',
            'receiptPayable',
            'receiptPaid',
            'receiptBalance',
            'receiptPaymentStatus',
            'logoPath',
            'servedByName'
        );
    }
}
