<?php

namespace App\Http\Controllers;

use App\Services\OpeningHours;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function show()
    {
        return view('home');
    }

    public function bezoeken()
    {
        return view('bezoeken');
    }

    public function privacy()
    {
        return view('privacy');
    }

    public function parkreglement()
    {
        return view('parkreglement');
    }

    public function openingstijden(Request $request, OpeningHours $openingHours)
    {
        $firstMonth = CarbonImmutable::today()->startOfMonth();
        $lastMonth = $firstMonth->addMonths(config('park.calendar_months_ahead'));

        $month = $firstMonth;
        $requestedMonth = $request->query('maand');
        if (is_string($requestedMonth) && preg_match('/^\d{4}-\d{2}$/', $requestedMonth)) {
            $requested = CarbonImmutable::createFromFormat('!Y-m', $requestedMonth);
            $month = $requested->max($firstMonth)->min($lastMonth);
        }

        $weeks = $openingHours->forMonth($month->year, $month->month);
        $days = $weeks->flatten(1)->filter()->values();
        if (!$month->isSameMonth($firstMonth)) {
            // Het detailpaneel toont standaard vandaag, ook als er een andere maand open staat.
            $days->prepend($openingHours->forDate(CarbonImmutable::today()));
        }

        $previousMonth = $month->gt($firstMonth) ? $month->subMonth() : null;
        $nextMonth = $month->lt($lastMonth) ? $month->addMonth() : null;

        return view('openingstijden', compact('month', 'weeks', 'days', 'previousMonth', 'nextMonth'));
    }
}
