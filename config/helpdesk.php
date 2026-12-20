<?php

return [
    /*
    | Jam layanan helpdesk. SLA dihitung hanya pada jam ini.
    | workdays memakai ISO day-of-week: 1 = Senin ... 7 = Minggu.
    | holidays: tanggal libur nasional / cuti bersama (Y-m-d) yang tidak dihitung.
    */
    'business_hours' => [
        'start' => env('HELPDESK_BUSINESS_START', '08:00'),
        'end' => env('HELPDESK_BUSINESS_END', '17:00'),
        'workdays' => [1, 2, 3, 4, 5],
        'holidays' => [],
    ],

    // Tiket "Selesai" yang tidak dikonfirmasi pelapor otomatis ditutup setelah N hari.
    'auto_close_days' => (int) env('HELPDESK_AUTO_CLOSE_DAYS', 3),

    // Sisa waktu (persen dari target) yang dianggap "hampir terlambat".
    'at_risk_threshold' => 0.25,

    // Lampiran
    'attachments' => [
        'max_files' => 3,
        'max_kb' => 5120,
        'mimes' => ['jpg', 'jpeg', 'png', 'pdf', 'txt', 'log', 'docx', 'xlsx', 'csv', 'zip'],
    ],

    // Nilai awal kebijakan SLA (menit jam kerja), dipakai seeder & bisa diubah admin.
    'default_sla' => [
        'urgent' => ['response' => 30, 'resolution' => 240],
        'high' => ['response' => 60, 'resolution' => 480],
        'medium' => ['response' => 240, 'resolution' => 1080],
        'low' => ['response' => 480, 'resolution' => 2700],
    ],
];
