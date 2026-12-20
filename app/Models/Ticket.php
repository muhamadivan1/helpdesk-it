<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property TicketStatus $status
 * @property TicketPriority $priority
 */
class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'title', 'description', 'category_id', 'priority', 'status', 'requester_id', 'assignee_id',
        'first_response_due_at', 'resolution_due_at', 'first_responded_at', 'sla_paused_at', 'sla_paused_minutes',
        'resolved_at', 'closed_at', 'satisfaction_rating', 'satisfaction_comment',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'priority' => TicketPriority::class,
            'first_response_due_at' => 'datetime',
            'resolution_due_at' => 'datetime',
            'first_responded_at' => 'datetime',
            'sla_paused_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
            'satisfaction_rating' => 'integer',
        ];
    }

    /** Catat aktivitas pada tiket (jejak audit). */
    public function log(string $type, ?User $actor, array $properties = []): TicketActivity
    {
        return $this->activities()->create([
            'user_id' => $actor?->id,
            'type' => $type,
            'properties' => $properties ?: null,
        ]);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class)->oldest();
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(TicketActivity::class)->latest('created_at')->latest('id');
    }

    /** Batasi tiket sesuai siapa yang melihat: pelapor hanya tiketnya sendiri. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->isStaff() ? $query : $query->where('requester_id', $user->id);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', TicketStatus::activeValues());
    }

    /** Pencarian sederhana berdasarkan kode atau judul. */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(fn (Builder $q) => $q
            ->where('code', 'like', "%{$term}%")
            ->orWhere('title', 'like', "%{$term}%"));
    }
}
