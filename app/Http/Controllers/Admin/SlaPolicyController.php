<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TicketPriority;
use App\Http\Controllers\Controller;
use App\Models\SlaPolicy;
use App\Support\BusinessHours;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SlaPolicyController extends Controller
{
    public function index(BusinessHours $hours): Response
    {
        return Inertia::render('Admin/Sla', [
            'policies' => collect(TicketPriority::cases())->map(fn (TicketPriority $p) => [
                'priority' => $p->value,
                'label' => $p->label(),
                'response_minutes' => SlaPolicy::for($p)->response_minutes,
                'resolution_minutes' => SlaPolicy::for($p)->resolution_minutes,
            ]),
            'businessHours' => [
                'start' => config('helpdesk.business_hours.start'),
                'end' => config('helpdesk.business_hours.end'),
                'minutes_per_day' => $hours->minutesPerDay(),
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'policies' => ['required', 'array'],
            'policies.*.priority' => ['required', 'in:'.implode(',', array_column(TicketPriority::cases(), 'value'))],
            'policies.*.response_minutes' => ['required', 'integer', 'between:5,10000'],
            'policies.*.resolution_minutes' => ['required', 'integer', 'between:15,50000', 'gte:policies.*.response_minutes'],
        ], [
            'policies.*.resolution_minutes.gte' => 'Target penyelesaian harus lebih lama dari target respons.',
        ]);

        foreach ($data['policies'] as $p) {
            SlaPolicy::updateOrCreate(['priority' => $p['priority']], $p);
        }

        return back()->with('success', 'Kebijakan SLA disimpan. Berlaku untuk tiket baru.');
    }
}
