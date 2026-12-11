<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\CursController;
use App\Models\Curs;
use App\Services\PricingService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminCursController extends Controller
{
    public function index()
    {
        $latest = Curs::latest('id')->first();
        $history = Curs::orderByDesc('datacurs')->orderByDesc('id')->limit(30)->get();

        $today = date('Y-m-d');
        $isToday = $latest && $latest->datacurs === $today;
        $daysOld = null;
        if ($latest && !empty($latest->datacurs)) {
            try {
                $daysOld = Carbon::parse($latest->datacurs)->diffInDays(Carbon::today());
            } catch (\Throwable $e) {
                $daysOld = null;
            }
        }

        // Next scheduled run at 09:30
        $now = Carbon::now();
        $nextRun = Carbon::today()->setTime(9, 30);
        if ($now->greaterThanOrEqualTo($nextRun)) {
            $nextRun->addDay();
        }

        return view('admin.curs.index', [
            'latest' => $latest,
            'history' => $history,
            'today' => $today,
            'isToday' => $isToday,
            'daysOld' => $daysOld,
            'nextRun' => $nextRun,
        ]);
    }

    public function sync()
    {
        $result = CursController::updateRates(true);

        if (!$result['ok']) {
            return redirect()->route('admin.curs')->with('danger', $result['message'] ?? 'Nu s-a putut actualiza cursul de pe curs.md.');
        }

        return redirect()->route('admin.curs')->with('success', $result['message']);
    }

    public function storeManual(Request $request)
    {
        $validated = $request->validate([
            'usd_sell' => 'required|numeric|min:1|max:100',
            'usd_buy' => 'nullable|numeric|min:0|max:100',
            'eur_sell' => 'required|numeric|min:1|max:100',
            'eur_buy' => 'nullable|numeric|min:0|max:100',
        ]);

        $today = date('Y-m-d');
        $latest = Curs::latest('id')->first();
        $curs = Curs::where('datacurs', $today)->latest('id')->first() ?: new Curs();

        $curs->datacurs = $today;
        $curs->usd_sell = round((float) $validated['usd_sell'], 4);
        $curs->usd_buy = isset($validated['usd_buy']) && $validated['usd_buy'] !== ''
            ? round((float) $validated['usd_buy'], 4)
            : (float) ($curs->usd_buy ?? ($latest->usd_buy ?? 0));
        $curs->eur_sell = round((float) $validated['eur_sell'], 4);
        $curs->eur_buy = isset($validated['eur_buy']) && $validated['eur_buy'] !== ''
            ? round((float) $validated['eur_buy'], 4)
            : (float) ($curs->eur_buy ?? ($latest->eur_buy ?? 0));

        // Preserve other currencies from today's row or latest row
        foreach (['ron_sell', 'ron_buy', 'uah_sell', 'uah_buy', 'chf_sell', 'chf_buy', 'gbp_sell', 'gbp_buy'] as $col) {
            if ($curs->{$col} === null) {
                $curs->{$col} = (float) ($latest->{$col} ?? 0);
            }
        }

        $curs->save();
        PricingService::clearCache();

        return redirect()->route('admin.curs')->with(
            'success',
            sprintf('Cursul manual a fost salvat pentru %s: USD=%.2f, EUR=%.2f (cache prețuri reîmprospătat).', $today, $curs->usd_sell, $curs->eur_sell)
        );
    }
}
