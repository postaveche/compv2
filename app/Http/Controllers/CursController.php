<?php

namespace App\Http\Controllers;

use App\Models\Curs;
use App\Services\PricingService;
use Illuminate\Support\Facades\Log;

class CursController extends Controller
{
    private const DEFAULT_CURS_MD_URL = 'https://www.curs.md/api/json/120254e1893558b9a30e9f0b3a404ab762a6e1b97ec262';

    public function index()
    {
        $force = request()->boolean('force', false);
        $result = self::updateRates($force);

        if (!$result['ok']) {
            return response()->json($result, 502);
        }

        return response()->json($result);
    }

    /**
     * Fetch and save daily commercial exchange rates (MAIB) from curs.md.
     */
    public static function updateRates(bool $force = false): array
    {
        $today = date('Y-m-d');
        $existingToday = Curs::where('datacurs', $today)->latest('id')->first();

        if ($existingToday && !$force) {
            return [
                'ok' => true,
                'updated' => false,
                'date' => $today,
                'usd_sell' => (float) $existingToday->usd_sell,
                'eur_sell' => (float) $existingToday->eur_sell,
                'message' => 'Cursul pentru ' . $today . ' este deja actualizat.',
            ];
        }

        $baseUrl = rtrim((string) env('CURS_MD_API_URL', self::DEFAULT_CURS_MD_URL), '/');
        $url = $baseUrl . '?lang=ru&date=' . $today;

        $ctx = stream_context_create([
            'http' => [
                'timeout' => 15,
                'ignore_errors' => true,
                'header' => "Accept: application/json\r\nUser-Agent: CompMD/1.0\r\n",
            ],
        ]);

        $raw = @file_get_contents($url, false, $ctx);
        if ($raw === false || trim($raw) === '') {
            Log::warning('CursController: curs.md nu a răspuns pentru data ' . $today);
            return [
                'ok' => false,
                'updated' => false,
                'date' => $today,
                'message' => 'Nu s-a putut contacta curs.md.',
            ];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded) || empty($decoded['valcurs'][0]['banks'])) {
            Log::warning('CursController: răspuns invalid sau fără bănci de la curs.md pentru ' . $today);
            return [
                'ok' => false,
                'updated' => false,
                'date' => $today,
                'message' => 'Răspuns invalid sau incomplet de la curs.md.',
            ];
        }

        $banks = $decoded['valcurs'][0]['banks'];
        $selectedBank = $banks[0];
        foreach ($banks as $bank) {
            $bName = strtoupper((string) ($bank['name'] ?? ''));
            if (strpos($bName, 'MAIB') !== false) {
                $selectedBank = $bank;
                break;
            }
        }

        $valutes = $selectedBank['valute'] ?? [];
        $byCode = [];
        foreach ($valutes as $v) {
            $code = strtoupper(trim((string) ($v['char_code'] ?? '')));
            if ($code === '') {
                continue;
            }
            $nominal = max(1, (float) ($v['nominal'] ?? 1));
            $byCode[$code] = [
                'sell' => round(((float) ($v['sell'] ?? 0)) / $nominal, 4),
                'buy' => round(((float) ($v['buy'] ?? 0)) / $nominal, 4),
            ];
        }

        $usdSell = $byCode['USD']['sell'] ?? 0.0;
        $eurSell = $byCode['EUR']['sell'] ?? 0.0;

        if ($usdSell <= 0 || $eurSell <= 0) {
            Log::warning('CursController: curs USD/EUR lipsă sau 0 din curs.md pentru ' . $today);
            return [
                'ok' => false,
                'updated' => false,
                'date' => $today,
                'message' => 'Cursul USD sau EUR lipsește în răspunsul curs.md.',
            ];
        }

        $curses = $existingToday ?: new Curs();
        $curses->datacurs = $today;
        $curses->usd_sell = $usdSell;
        $curses->usd_buy = $byCode['USD']['buy'] ?? 0.0;
        $curses->eur_sell = $eurSell;
        $curses->eur_buy = $byCode['EUR']['buy'] ?? 0.0;
        $curses->ron_sell = $byCode['RON']['sell'] ?? 0.0;
        $curses->ron_buy = $byCode['RON']['buy'] ?? 0.0;
        $curses->uah_sell = $byCode['UAH']['sell'] ?? 0.0;
        $curses->uah_buy = $byCode['UAH']['buy'] ?? 0.0;
        $curses->chf_sell = $byCode['CHF']['sell'] ?? 0.0;
        $curses->chf_buy = $byCode['CHF']['buy'] ?? 0.0;
        $curses->gbp_sell = $byCode['GBP']['sell'] ?? 0.0;
        $curses->gbp_buy = $byCode['GBP']['buy'] ?? 0.0;
        $curses->save();

        PricingService::clearCache();

        return [
            'ok' => true,
            'updated' => true,
            'date' => $today,
            'bank' => (string) ($selectedBank['name'] ?? 'MAIB'),
            'usd_sell' => (float) $curses->usd_sell,
            'eur_sell' => (float) $curses->eur_sell,
            'message' => sprintf(
                'Curs actualizat (%s): USD=%.2f, EUR=%.2f',
                $selectedBank['name'] ?? 'MAIB',
                $curses->usd_sell,
                $curses->eur_sell
            ),
        ];
    }
}
