<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class TicketReply extends Model
{
    public $timestamps = false;

    protected $table = 'gm_ticket_replies';

    protected $fillable = ['ticket_id', 'user_id', 'is_admin', 'content', 'created_at'];

    protected function casts(): array
    {
        return [
            'is_admin'   => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'ticket_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
