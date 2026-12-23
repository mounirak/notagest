@php
    $label = fn (string $key) => __('sale_deeds.'.$key, [], $pdfLocale);
    $rtl = $pdfLocale === 'ar';
    $notice = match ($acte->status) {
        \App\Models\Acte::DRAFT => 'draft_notice',
        \App\Models\Acte::VALIDATED => 'validated_notice',
        \App\Models\Acte::SIGNED => 'signed_notice',
    };
    $isSale = ($sale['type'] ?? 'vente') === 'vente';
    $title = $isSale ? 'title' : 'types.'.$sale['type'];
    $signatureColumns = $isSale
        ? ['sellers' => 'seller_signatures', 'buyers' => 'buyer_signatures']
        : ['other_parties' => 'party_signatures'];
    if (!empty($signatureUri)) {
        $signatureColumns['notary'] = 'notary_signature';
    }
@endphp
<!DOCTYPE html>
<html lang="{{ $pdfLocale }}">
<head>
    <meta charset="utf-8">
    <title>{{ $label($title) }}</title>
    <style>
        @page { margin: 17mm 22mm 18mm; }
        body {
            font-family: "DejaVu Sans", sans-serif;
            color: #242328;
            font-size: 10pt;
            line-height: 1.4;
            text-align: {{ $rtl ? 'right' : 'left' }};
        }
        .brand { border-bottom: 2px solid #792530; color: #792530; padding-bottom: 3mm; font-size: 12pt; font-weight: bold; }
        h1 { margin: 5mm 0 1mm; color: #471e24; font-size: 25pt; line-height: 1.2; text-align: center; }
        .subtitle { text-align: center; color: #555158; margin: 0 0 4mm; }
        .meta { border-collapse: collapse; width: 100%; margin-bottom: 4mm; }
        .meta td { padding: 1.5mm 3mm; border-bottom: 1px solid #ded5d5; vertical-align: top; text-align: {{ $rtl ? 'right' : 'left' }}; }
        .meta .label { width: 37%; color: #61555a; }
        .value { font-weight: bold; overflow-wrap: break-word; }
        .code { direction: ltr; unicode-bidi: embed; }
        h2 {
            margin: 4mm 0 1.5mm;
            padding-bottom: 1mm;
            color: #792530;
            font-size: 12pt;
            border-bottom: 1px solid #ded5d5;
            page-break-after: avoid;
        }
        .party { padding: 0 0 1mm; page-break-inside: avoid; overflow-wrap: break-word; }
        .party p { margin: 0; }
        .details { color: #61555a; }
        .body { overflow-wrap: break-word; }
        .signatures { page-break-inside: avoid; }
        .signatures table { width: 100%; border-collapse: collapse; }
        .signatures td { width: {{ 100 / count($signatureColumns) }}%; padding: 1.5mm; vertical-align: top; text-align: {{ $rtl ? 'right' : 'left' }}; }
        .sign-line { border-bottom: 1px solid #b6a4a8; height: 11mm; margin-bottom: 2mm; }
        .notary-signature img { max-width: 42mm; max-height: 16mm; }
    </style>
</head>
<body>
    <div class="brand">NotaGest</div>
    <h1>{{ $pdfText($label($title)) }}</h1>
    <p class="subtitle">{{ $pdfText($documentTitle ?? $acte->title) }}</p>

    <table class="meta">
        @foreach([
            'case_ref' => $sale['reference'],
            'notary' => $sale['notary'],
            'status' => $label($notice),
        ] + ($acte->signed_on ? ['signed_on' => $acte->signed_on->format('d/m/Y')] : []) as $key => $value)
            <tr>
                @if($rtl)
                    <td class="value">{{ $pdfText($value, 45) }}</td>
                    <td class="label">{{ $pdfText($label($key), 32) }}</td>
                @else
                    <td class="label">{{ $pdfText($label($key), 32) }}</td>
                    <td class="value">{{ $pdfText($value, 45) }}</td>
                @endif
            </tr>
        @endforeach
    </table>

    @foreach(['sellers', 'buyers', 'other_parties'] as $group)
        @if($sale[$group])
            <h2>{{ $pdfText($label(!$isSale && $group === 'other_parties' ? 'case_parties' : $group)) }}</h2>
            @foreach($sale[$group] as $party)
                <div class="party">
                    <p><strong>{{ $pdfText($party['name']) }}</strong>@if($group === 'other_parties') · {{ $pdfText($party['role']) }}@endif</p>
                    @if($party['identifier'])
                        <p class="details">
                            @if($rtl)
                                <span class="code">{{ $party['identifier'] }}</span> · {{ $pdfText($label($party['id_label'])) }}
                            @else
                                <span class="code">{{ $label($party['id_label']) }} {{ $party['identifier'] }}</span>
                            @endif
                        </p>
                    @endif
                    @foreach(['address', 'representative'] as $field)
                        @if($party[$field])
                            <p class="details">
                                @if($rtl)
                                    {{ $pdfText($party[$field]) }} &nbsp;·&nbsp; {{ $pdfText($label($field)) }}
                                @else
                                    {{ $pdfText($label($field)) }} &nbsp;·&nbsp; {{ $pdfText($party[$field]) }}
                                @endif
                            </p>
                        @endif
                    @endforeach
                </div>
            @endforeach
        @endif
    @endforeach

    <h2>{{ $pdfText($label($isSale ? 'subject' : 'deed_subject')) }}</h2>
    <div class="body">{{ $pdfText($sale['subject']) }}</div>

    <h2>{{ $pdfText($label($isSale ? 'terms' : 'deed_content')) }}</h2>
    <div class="body">{{ $pdfText($documentBody ?? $acte->body) }}</div>

    <div class="signatures">
        <h2>{{ $pdfText($label(!empty($signatureUri) ? 'signature_block' : 'signatures')) }}</h2>
        <table><tr>
            @foreach($rtl ? array_reverse($signatureColumns, true) : $signatureColumns as $group => $role)
                @if($group === 'notary')
                    <td class="notary-signature">
                        <strong>{{ $pdfText($label($role), 31) }}</strong>
                        <div><img src="{{ $signatureUri }}" alt=""></div>
                    </td>
                    @continue
                @endif
                <td>
                    @unless($acte->signed_on)
                        <div class="sign-line"></div>
                    @endunless
                    <strong>{{ $pdfText($label($role), 31) }}</strong>
                    @if($acte->signed_on)
                        @foreach($sale[$group] as $party)
                            <div>{{ $pdfText($party['name'], 33) }}</div>
                        @endforeach
                    @endif
                </td>
            @endforeach
        </tr></table>
    </div>
</body>
</html>
