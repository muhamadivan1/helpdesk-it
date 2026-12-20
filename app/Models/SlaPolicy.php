<?php

namespace App\Models;

use App\Enums\TicketPriority;
use Illuminate\Database\Eloquent\Model;

/**
 * Target SLA per prioritas, dalam menit jam kerja.
 */
class SlaPolicy extends Model
{
    protected $fillable = ['priority', 'response_minutes', 'resolution_minutes'];

    protected function casts(): array
    {
        return ['priority' => TicketPriority::class];
    }

    public static function for(TicketPriority $priority): self
    {
        // Dibaca sekali per request (bukan sekali per tiket) untuk menghindari N+1 query
        $policies = once(fn () => static::all()->keyBy(fn (self $p) => $p->priority->value));

        return $policies[$priority->value] ?? new self([
            'priority' => $priority,
            'response_minutes' => config("helpdesk.default_sla.{$priority->value}.response"),
            'resolution_minutes' => config("helpdesk.default_sla.{$priority->value}.resolution"),
        ]);
    }
}
