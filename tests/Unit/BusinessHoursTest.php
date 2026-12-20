<?php

use App\Support\BusinessHours;
use Carbon\CarbonImmutable;

// Jam kerja 08:00-17:00 Senin-Jumat. 14 Desember 2026 = Senin.
$at = fn (string $s) => CarbonImmutable::parse($s, 'Asia/Jakarta');

beforeEach(fn () => $this->hours = new BusinessHours('08:00', '17:00', [1, 2, 3, 4, 5], ['2026-12-25']));

it('menambah menit dalam hari yang sama', function () use ($at) {
    expect($this->hours->addMinutes($at('2026-12-14 09:00'), 120)->format('Y-m-d H:i'))->toBe('2026-12-14 11:00');
});

it('melanjutkan sisa waktu ke hari kerja berikutnya', function () use ($at) {
    // Jumat 15:00 + 8 jam = sisa 2 jam Jumat, lompati akhir pekan, Senin 14:00
    expect($this->hours->addMinutes($at('2026-12-18 15:00'), 480)->format('Y-m-d H:i'))->toBe('2026-12-21 14:00');
});

it('memulai hitungan pada jam kerja bila dibuat di luar jam kerja', function () use ($at) {
    expect($this->hours->addMinutes($at('2026-12-14 06:30'), 30)->format('Y-m-d H:i'))->toBe('2026-12-14 08:30')
        ->and($this->hours->addMinutes($at('2026-12-14 19:00'), 60)->format('Y-m-d H:i'))->toBe('2026-12-15 09:00')
        ->and($this->hours->addMinutes($at('2026-12-19 10:00'), 60)->format('Y-m-d H:i'))->toBe('2026-12-21 09:00');
});

it('melewati hari libur', function () use ($at) {
    // Kamis 24 Des 16:00 + 2 jam: 1 jam Kamis, Jumat 25 libur, lanjut Senin 28 09:00
    expect($this->hours->addMinutes($at('2026-12-24 16:00'), 120)->format('Y-m-d H:i'))->toBe('2026-12-28 09:00');
});

it('tepat di jam tutup kantor tetap di hari yang sama', function () use ($at) {
    expect($this->hours->addMinutes($at('2026-12-14 16:00'), 60)->format('Y-m-d H:i'))->toBe('2026-12-14 17:00');
});

it('menghitung menit jam kerja di antara dua waktu', function () use ($at) {
    expect($this->hours->minutesBetween($at('2026-12-14 09:00'), $at('2026-12-14 10:30')))->toBe(90)
        // Jumat 16:00 sampai Senin 09:00 = 60 + 60
        ->and($this->hours->minutesBetween($at('2026-12-18 16:00'), $at('2026-12-21 09:00')))->toBe(120)
        // malam hari tidak dihitung
        ->and($this->hours->minutesBetween($at('2026-12-14 18:00'), $at('2026-12-15 07:00')))->toBe(0)
        ->and($this->hours->minutesBetween($at('2026-12-15 10:00'), $at('2026-12-14 10:00')))->toBe(0);
});

it('menolak jam kerja yang tidak masuk akal', function () {
    new BusinessHours('17:00', '08:00');
})->throws(InvalidArgumentException::class);
