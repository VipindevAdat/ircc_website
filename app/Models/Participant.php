<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Participant extends Model
{
    use HasFactory;

    protected $casts = [
        'is_gyra_affiliated' => 'boolean',
    ];

    protected $fillable = [
        'type',
        'role', // 'student' or 'adult'
        'is_gyra_affiliated', // null = unanswered, true/false; set on creation only
        'age', // Required for students
        'email', // Optional for students, required for adults
        'first_name',
        'last_name',
        'class',
        'registration_id',
    ];

    /**
     * Whether this participant can be listed as a student author.
     * `role` wins when set; legacy rows without a role fall back to `type`
     * (0 or null = student). Type 2 marks a deleted participant.
     */
    public function isStudent(): bool
    {
        if ((int) $this->type === 2) {
            return false;
        }

        if (! empty($this->role)) {
            return $this->role === 'student';
        }

        return $this->type === null || (int) $this->type === 0;
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function registration()
    {
        return $this->belongsTo(Registration::class, 'registration_id', 'id');
    }
}
