<?php

namespace App\Models;

use App\Enums\PromptStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prompt extends Model
{
    use HasFactory;

    protected $table = 'prompts';

    protected $fillable = [
        'user_id',
        'title',
        'content',
        'image_url',
        'status',
    ];

    /**
     * Default attribute values. Mirrors the DB column default so
     * the in-memory model returned by Prompt::create() exposes a
     * non-null status without an extra refresh() round trip.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PromptStatus::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Schedule, $this> */
    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    /** @return HasMany<PostLog, $this> */
    public function logs(): HasMany
    {
        return $this->hasMany(PostLog::class);
    }
}
