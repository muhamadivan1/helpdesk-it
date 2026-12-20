<?php

namespace App\Http\Resources;

use App\Models\Ticket;
use App\Services\SlaService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Bentuk data tiket untuk daftar dan detail di frontend.
 *
 * @mixin Ticket
 */
class TicketResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'title' => $this->title,
            'status' => ['value' => $this->status->value, 'label' => $this->status->label()],
            'priority' => ['value' => $this->priority->value, 'label' => $this->priority->label()],
            'category' => $this->whenLoaded('category', fn () => ['id' => $this->category->id, 'name' => $this->category->name]),
            'requester' => $this->whenLoaded('requester', fn () => $this->person($this->requester)),
            'assignee' => $this->whenLoaded('assignee', fn () => $this->assignee ? $this->person($this->assignee) : null),
            'sla' => app(SlaService::class)->state($this->resource),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
            'comments_count' => $this->whenCounted('comments'),
        ];
    }

    private function person($user): array
    {
        return ['id' => $user->id, 'name' => $user->name, 'department' => $user->department];
    }
}
