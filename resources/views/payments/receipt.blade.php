<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('payments_ui.receipt') }} {{ $payment->reference }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: DejaVu Sans, Arial, sans-serif;
            font-size: 11px;
            color: #1f2937;
            margin: 0;
            padding: 30px 40px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .brand { display: flex; align-items: center; gap: 10px; }
        .brand-logo {
            width: 34px; height: 34px;
            background: #b91c1c; color: #fff;
            border-radius: 6px;
            text-align: center; line-height: 34px;
            font-weight: bold; font-size: 18px;
        }
        .brand-name { font-weight: bold; font-size: 15px; color: #111827; }
        .brand-sub  { font-size: 10px; color: #6b7280; }
        .receipt-meta { text-align: right; }
        .receipt-meta .title { font-weight: bold; font-size: 12px; color: #111827; letter-spacing: 1px; }
        .receipt-meta .ref  { color: #b91c1c; font-weight: bold; font-size: 11px; }
        .receipt-meta .date { color: #6b7280; font-size: 10px; }

        .amount-box {
            background: #fef3c7;
            border: 1px solid #fde68a;
            border-radius: 6px;
            padding: 14px 18px;
            margin-bottom: 18px;
        }
        .amount-box .label { font-size: 10px; color: #92400e; }
        .amount-box .value { font-size: 22px; font-weight: bold; color: #111827; margin: 4px 0; }
        .amount-box .words { font-size: 10px; color: #78350f; font-style: italic; }

        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .info-table td { padding: 5px 0; vertical-align: top; font-size: 11px; }
        .info-table td.label { color: #6b7280; width: 35%; }
        .info-table td.value { text-align: right; font-weight: bold; color: #111827; }

        .section-title {
            font-size: 10px; font-weight: bold; color: #374151;
            letter-spacing: 0.5px; text-transform: uppercase;
            margin: 18px 0 8px;
        }

        .situation-table { width: 100%; border-collapse: collapse; }
        .situation-table td { padding: 6px 0; font-size: 11px; }
        .situation-table td.label { color: #6b7280; }
        .situation-table td.value { text-align: right; font-weight: bold; color: #111827; }
        .situation-table td.value.danger { color: #b91c1c; }

        .signature {
            margin-top: 40px;
            width: 220px;
            margin-left: auto;
            border: 1px dashed #d1d5db;
            padding: 30px 12px;
            text-align: center;
            font-size: 9px;
            color: #9ca3af;
        }

        .footer {
            position: fixed;
            bottom: 18px; left: 40px; right: 40px;
            font-size: 9px; color: #9ca3af;
            border-top: 1px solid #e5e7eb;
            padding-top: 6px;
            display: flex; justify-content: space-between;
        }

        .annule-stamp {
            position: absolute;
            top: 40%; left: 50%;
            transform: translate(-50%, -50%) rotate(-15deg);
            font-size: 48px; font-weight: bold;
            color: rgba(185, 28, 28, 0.15);
            border: 4px solid rgba(185, 28, 28, 0.15);
            padding: 8px 30px;
        }

        /* RTL adjustments */
        [dir="rtl"] .receipt-meta { text-align: left; }
        [dir="rtl"] .info-table td.value,
        [dir="rtl"] .situation-table td.value { text-align: left; }
        [dir="rtl"] .signature { margin-left: 0; margin-right: auto; }
    </style>
</head>
<body>

    @if ($payment->statut === 'annule')
        <div class="annule-stamp">{{ __('payments_ui.cancelled_stamp') }}</div>
    @endif

    <div class="header">
        <div class="brand">
            <div class="brand-logo">N</div>
            <div>
                <div class="brand-name">NotaGest</div>
                <div class="brand-sub">Étude Me Benali · Marrakech</div>
                <div class="brand-sub">12, avenue Mohammed V, Guéliz — Marrakech</div>
            </div>
        </div>
        <div class="receipt-meta">
            <div class="title">{{ __('payments_ui.receipt_title') }}</div>
            <div class="ref">N° {{ $payment->reference }}</div>
            <div class="date">{{ $payment->date_paiement?->format('d/m/Y') }}</div>
        </div>
    </div>

    <div class="amount-box">
        <div class="label">{{ __('payments_ui.amount_received') }}</div>
        <div class="value">{{ number_format($payment->montant, 0, ',', ' ') }} DH</div>
        <div class="words">{{ $montantLettres }}</div>
    </div>

    <table class="info-table">
        <tr>
            <td class="label">{{ __('payments_ui.dossier') }}</td>
            <td class="value">
                {{ $dossier?->reference ?? '—' }}
                @if($dossier?->type) — {{ ucfirst($dossier->type) }} @endif
                @if($dossier?->objet) — {{ $dossier->objet }} @endif
            </td>
        </tr>
        <tr>
            <td class="label">{{ __('payments_ui.received_from') }}</td>
            <td class="value">
                {{ $client?->display_name ?? '—' }}
                @if($participation->qualite) ({{ $participation->qualite }}) @endif
            </td>
        </tr>
        <tr>
            <td class="label">{{ __('payments_ui.mode') }}</td>
            <td class="value">
                @switch($payment->mode_paiement)
                    @case('especes') {{ __('payments_ui.cash') }} @break
                    @case('cheque') {{ __('payments_ui.cheque') }} @break
                    @case('virement') {{ __('payments_ui.transfer') }} @break
                @endswitch
            </td>
        </tr>
        <tr>
            <td class="label">{{ __('payments_ui.payment_date') }}</td>
            <td class="value">{{ $payment->date_paiement?->format('d/m/Y') }}</td>
        </tr>
    </table>

    <div class="section-title">{{ __('payments_ui.payer_situation') }}</div>
    <table class="situation-table">
        <tr>
            <td class="label">{{ __('payments_ui.amount_due') }}</td>
            <td class="value">{{ number_format($montantDu, 0, ',', ' ') }} DH</td>
        </tr>
        <tr>
            <td class="label">{{ __('payments_ui.total_paid') }}</td>
            <td class="value">{{ number_format($totalPaye, 0, ',', ' ') }} DH</td>
        </tr>
        <tr>
            <td class="label">{{ __('payments_ui.remaining_balance') }}</td>
            <td class="value danger">{{ number_format($soldeRestant, 0, ',', ' ') }} DH</td>
        </tr>
    </table>

    <div class="signature">{{ __('payments_ui.signature') }}</div>

    <div class="footer">
        <span>{{ __('payments_ui.footer_generated') }}</span>
        <span>Étude Me Benali</span>
    </div>

</body>
</html>