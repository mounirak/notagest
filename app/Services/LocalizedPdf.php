<?php

namespace App\Services;

use ArPHP\I18N\Arabic;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\HtmlString;

class LocalizedPdf
{
    public function render(string $view, array $data, string $locale): string
    {
        $arabic = new Arabic;

        // Dompdf lays out already-shaped glyphs left to right. Preserve logical text in the database.
        $text = function (?string $value, int $lineLength = 72) use ($arabic): HtmlString {
            $lines = preg_split('/\R/u', $value ?? '');
            $lines = array_map(function (string $line) use ($arabic, $lineLength): string {
                return preg_match('/\p{Arabic}/u', $line) ? $this->shape($arabic, $line, $lineLength) : $line;
            }, $lines);

            return new HtmlString(nl2br(e(implode("\n", $lines)), false));
        };

        return Pdf::setOption([
            'defaultFont' => 'DejaVu Sans',
            'isRemoteEnabled' => false,
            'isPhpEnabled' => false,
            'isJavascriptEnabled' => false,
        ])->setPaper('a4')
            ->loadView($view, $data + ['pdfLocale' => $locale, 'pdfText' => $text])
            ->output();
    }

    private function shape(Arabic $arabic, string $line, int $lineLength): string
    {
        // Preserve the internal order of Arabic-Indic numbers and Latin currency amounts.
        $amounts = [];
        $codepoint = 0xE000;
        $protected = preg_replace_callback('/(?<![\p{L}\p{N}])\d+(?:[.,]\d+)*\h+[A-Z]{3}(?![\p{L}\p{N}])|[٠-٩۰-۹]+(?:[.,٬٫\/-][٠-٩۰-۹]+)*/u',
            static function (array $match) use ($line, &$amounts, &$codepoint): string {
                do {
                    $marker = mb_chr($codepoint++);
                } while (str_contains($line, $marker));

                $token = str_repeat($marker, mb_strlen($match[0]));
                $amounts[$token] = "\u{00A0}".$match[0]."\u{00A0}";

                return $token;
            }, $line);

        return strtr($arabic->utf8Glyphs($protected, $lineLength, false), $amounts);
    }
}
