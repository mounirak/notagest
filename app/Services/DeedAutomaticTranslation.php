<?php

namespace App\Services;

use App\Models\Acte;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class DeedAutomaticTranslation
{
    public function generate(Acte $acte): array
    {
        $snapshot = $acte->sale_snapshot;
        $translations = $snapshot['translations'] ?? [];
        $sources = ['title' => [$acte->title, $acte->locale], 'body' => [$acte->body, $acte->locale],
            'subject' => [$snapshot['subject'], 'auto']];
        $identifiers = [$snapshot['reference']];

        foreach (['sellers', 'buyers', 'other_parties'] as $group) {
            foreach ($snapshot[$group] as $index => $party) {
                if (filled($party['identifier'])) {
                    $identifiers[] = $party['identifier'];
                }
                if (filled($party['address'])) {
                    $sources["parties.$group.$index.address"] = [$party['address'], 'auto'];
                }
            }
        }

        usort($identifiers, fn ($left, $right) => strlen($right) <=> strlen($left));
        $exact = array_map(fn ($id) => preg_quote($id, '~'), array_filter($identifiers));
        $protected = '~('.implode('|', [
            ...$exact,
            '\\b(?:CIN|ICE)\\h*(?:n[°º.]\\h*)?[:#]?\\h*(?=[A-Z0-9-]*[0-9])[A-Z0-9-]+',
            '\\R+',
        ]).')~iu';

        $batches = [];
        $fields = [];
        foreach (['fr', 'en', 'ar'] as $target) {
            foreach ($sources as $path => [$original, $source]) {
                if ($source === $target || filled(Arr::get($translations[$target] ?? [], $path))) {
                    continue;
                }
                $key = "$source:$target";
                $parts = preg_split($protected, $original, -1, PREG_SPLIT_DELIM_CAPTURE);
                foreach ($parts as $index => $part) {
                    if ($index % 2 !== 0 || ! preg_match('/\p{L}/u', $part)) {
                        continue;
                    }
                    preg_match('/\A(\s*)(.*?)(\s*)\z/su', $part, $match);
                    [, $leading, $text, $trailing] = $match;
                    $parts[$index] = [$key, count($batches[$key] ?? []), $leading, $trailing];
                    $batches[$key][] = $text;
                }
                $fields[$target][$path] = $parts;
            }
        }

        if ($batches === []) {
            return $translations;
        }

        $url = rtrim((string) config('services.libretranslate.url'), '/');
        if (! in_array(parse_url($url, PHP_URL_HOST), ['127.0.0.1', 'localhost', '[::1]'], true)
            || ! in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true)) {
            throw $this->unavailable();
        }

        $responses = Http::pool(function (Pool $pool) use ($batches, $url) {
            $requests = [];
            foreach ($batches as $key => $texts) {
                [$source, $target] = explode(':', $key);
                $requests[] = $pool->as($key)->acceptJson()->withoutRedirecting()->withOptions(['proxy' => ''])
                    ->connectTimeout(3)->timeout(40)
                    ->post($url.'/translate', [
                        'q' => $texts, 'source' => $source, 'target' => $target, 'format' => 'text',
                    ]);
            }

            return $requests;
        }, concurrency: 5);

        $results = [];
        foreach ($batches as $key => $texts) {
            $response = $responses[$key] ?? null;
            $result = $response instanceof Response && $response->successful() ? $response->json('translatedText') : null;
            if (! is_array($result) || ! array_is_list($result) || count($result) !== count($texts)
                || array_filter($result, fn ($text) => ! is_string($text) || blank($text))) {
                throw $this->unavailable();
            }
            $results[$key] = $result;
        }

        foreach ($fields as $target => $values) {
            foreach ($values as $path => $parts) {
                $value = implode('', array_map(function ($part) use ($results) {
                    if (is_string($part)) {
                        return $part;
                    }
                    [$key, $index, $leading, $trailing] = $part;

                    return $leading.trim($results[$key][$index]).$trailing;
                }, $parts));
                $translations[$target] ??= [];
                Arr::set($translations[$target], $path, $value);
            }
        }

        return $translations;
    }

    private function unavailable(): ValidationException
    {
        return ValidationException::withMessages(['translation' => __('sale_deeds.auto_translation_unavailable')]);
    }
}
