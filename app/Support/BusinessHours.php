<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Kalender jam kerja untuk perhitungan SLA.
 *
 * Contoh: tiket "Tinggi" dengan target 8 jam dibuat Jumat 15:00.
 * Jam kerja 08:00-17:00 Senin-Jumat, maka sisa Jumat = 2 jam,
 * Sabtu-Minggu dilewati, dan tenggatnya Senin 14:00 (bukan Sabtu 23:00).
 *
 * Kelas ini murni (tanpa database) sehingga mudah diuji unit.
 */
final class BusinessHours
{
    private int $startMinute;

    private int $endMinute;

    /**
     * @param  list<int>  $workdays  ISO day-of-week (1 = Senin ... 7 = Minggu)
     * @param  list<string>  $holidays  tanggal libur "Y-m-d"
     */
    public function __construct(
        string $start = '08:00',
        string $end = '17:00',
        private readonly array $workdays = [1, 2, 3, 4, 5],
        private readonly array $holidays = [],
    ) {
        $this->startMinute = self::toMinutes($start);
        $this->endMinute = self::toMinutes($end);

        if ($this->endMinute <= $this->startMinute) {
            throw new \InvalidArgumentException('Jam selesai harus setelah jam mulai.');
        }
    }

    public static function fromConfig(): self
    {
        return new self(
            config('helpdesk.business_hours.start'),
            config('helpdesk.business_hours.end'),
            config('helpdesk.business_hours.workdays'),
            config('helpdesk.business_hours.holidays'),
        );
    }

    /** Lama jam kerja per hari dalam menit (08:00-17:00 = 540). */
    public function minutesPerDay(): int
    {
        return $this->endMinute - $this->startMinute;
    }

    public function isWorkingDay(DateTimeInterface $date): bool
    {
        $d = CarbonImmutable::instance($date);

        return in_array($d->dayOfWeekIso, $this->workdays, true)
            && ! in_array($d->toDateString(), $this->holidays, true);
    }

    /**
     * Tambahkan sejumlah menit jam kerja ke sebuah waktu.
     * Waktu di luar jam kerja dianggap mulai pada jam kerja berikutnya.
     */
    public function addMinutes(DateTimeInterface $from, int $minutes): CarbonImmutable
    {
        $cursor = $this->nextWorkingMoment(CarbonImmutable::instance($from));
        $remaining = max(0, $minutes);

        while (true) {
            $dayEnd = $cursor->startOfDay()->addMinutes($this->endMinute);
            $available = (int) $cursor->diffInMinutes($dayEnd);

            if ($remaining <= $available) {
                return $cursor->addMinutes($remaining);
            }

            $remaining -= $available;
            $cursor = $this->nextWorkingMoment($dayEnd->addDay()->startOfDay());
        }
    }

    /** Jumlah menit jam kerja di antara dua waktu (0 bila $to <= $from). */
    public function minutesBetween(DateTimeInterface $from, DateTimeInterface $to): int
    {
        $a = CarbonImmutable::instance($from);
        $b = CarbonImmutable::instance($to);
        if ($b <= $a) {
            return 0;
        }

        $total = 0;
        for ($day = $a->startOfDay(); $day <= $b; $day = $day->addDay()) {
            if (! $this->isWorkingDay($day)) {
                continue;
            }
            $open = $day->addMinutes($this->startMinute);
            $close = $day->addMinutes($this->endMinute);
            $start = $a > $open ? $a : $open;
            $end = $b < $close ? $b : $close;
            if ($end > $start) {
                $total += (int) $start->diffInMinutes($end);
            }
        }

        return $total;
    }

    /** Geser waktu ke momen kerja terdekat (bila sudah di jam kerja, tidak berubah). */
    public function nextWorkingMoment(CarbonImmutable $at): CarbonImmutable
    {
        for ($i = 0; $i < 370; $i++) {
            $open = $at->startOfDay()->addMinutes($this->startMinute);
            $close = $at->startOfDay()->addMinutes($this->endMinute);

            if ($this->isWorkingDay($at)) {
                if ($at < $open) {
                    return $open;
                }
                if ($at < $close) {
                    return $at;
                }
            }
            $at = $at->addDay()->startOfDay();
        }

        throw new \RuntimeException('Tidak ada hari kerja dalam satu tahun ke depan.');
    }

    private static function toMinutes(string $hhmm): int
    {
        [$h, $m] = array_map('intval', explode(':', $hhmm));

        return $h * 60 + $m;
    }
}
