<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Headset;
use App\Models\Loan;
use App\Models\SchoolBreak;
use App\Models\Term;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Funzione 15: i numeri per le statistiche del prof.
 * Si contano solo le prenotazioni non annullate già avvenute (fino a oggi), nel periodo scelto.
 */
class StatsService
{
    /**
     * @param  'trimestre'|'tutto'  $period
     * @return array<string, mixed>
     */
    public function compute(string $period = 'trimestre'): array
    {
        $term = $period === 'trimestre' ? Term::forDate(CarbonImmutable::today()) : null;

        $bookings = Booking::notCancelled()
            ->whereDate('date', '<=', today()->toDateString())
            ->when($term, fn (Builder $q) => $q->whereDate('date', '>=', $term->starts_on->toDateString()))
            ->with('schoolBreak', 'headset')
            ->get();

        $loans = Loan::with('user')
            ->whereIn('status', ['approvato', 'riconsegnato', 'in_ritardo'])
            ->when($term, fn (Builder $q) => $q->whereDate('pickup_date', '>=', $term->starts_on->toDateString()))
            ->get();

        // Visori più usati (pause prenotate), dal più usato.
        $byHeadset = Headset::orderBy('number')->get()
            ->map(fn (Headset $h) => ['label' => $h->label(), 'model' => $h->modelName(), 'count' => $bookings->where('headset_id', $h->id)->count()])
            ->sortByDesc('count')->values();

        // Fasce orarie più piene: per orario della pausa e classe.
        $bySlot = $bookings
            ->groupBy(fn (Booking $b) => $b->schoolBreak->classe.'|'.$b->schoolBreak->timeRange())
            ->map(fn ($group, $key) => ['classe' => explode('|', $key)[0], 'label' => explode('|', $key)[1], 'count' => $group->count()])
            ->sortByDesc('count')->take(8)->values();

        // Giorni della settimana.
        $byWeekday = collect(array_slice(SchoolBreak::WEEKDAYS, 0, 5, true))
            ->map(fn ($name, $wd) => ['label' => $name, 'count' => $bookings->filter(fn (Booking $b) => $b->date->dayOfWeekIso === $wd)->count()])
            ->values();

        // Ritardi nei prestiti per classe: quanti prestiti sono finiti in ritardo, su quanti.
        $delays = collect(User::CLASSI)->mapWithKeys(function (string $classe) use ($loans) {
            $ofClass = $loans->filter(fn (Loan $l) => $l->user?->classe === $classe);
            $late = $ofClass->where('status', 'in_ritardo')->count();

            return [$classe => ['loans' => $ofClass->count(), 'late' => $late, 'rate' => $ofClass->count() ? (int) round($late / $ofClass->count() * 100) : 0]];
        });

        return [
            'period' => $term ? $term->name : 'da sempre',
            'total' => $bookings->count(),
            'byHeadset' => $byHeadset,
            'bySlot' => $bySlot,
            'byWeekday' => $byWeekday,
            'delays' => $delays,
        ];
    }
}
