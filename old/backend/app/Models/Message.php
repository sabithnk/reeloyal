<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Message extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'conversation_id',
        'user_id',
        'content',
        'type',
        'metadata',
        'is_edited',
        'is_deleted',
        'deleted_at',
        'deleted_by_user_id'
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_edited' => 'boolean',
        'is_deleted' => 'boolean',
        'deleted_at' => 'datetime'
    ];

    // Message types
    const TYPE_TEXT = 'text';
    const TYPE_IMAGE = 'image';
    const TYPE_DOCUMENT = 'document';
    const TYPE_SYSTEM = 'system';

    /**
     * Get the conversation that owns the message
     */
    public function conversation()
    {
        return $this->belongsTo(Conversation::class);
    }

    /**
     * Get the user that owns the message
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the user who deleted the message
     */
    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by_user_id');
    }

    /**
     * Get the read receipts for the message
     */
    public function readReceipts()
    {
        return $this->hasMany(MessageReadReceipt::class);
    }

    /**
     * Scope a query to only include text messages
     */
    public function scopeText($query)
    {
        return $query->where('type', self::TYPE_TEXT);
    }

    /**
     * Scope a query to only include image messages
     */
    public function scopeImage($query)
    {
        return $query->where('type', self::TYPE_IMAGE);
    }

    /**
     * Scope a query to only include document messages
     */
    public function scopeDocument($query)
    {
        return $query->where('type', self::TYPE_DOCUMENT);
    }

    /**
     * Scope a query to only include system messages
     */
    public function scopeSystem($query)
    {
        return $query->where('type', self::TYPE_SYSTEM);
    }

    /**
     * Scope a query to only include non-deleted messages
     */
    public function scopeNotDeleted($query)
    {
        return $query->where('is_deleted', false);
    }

    /**
     * Check if the message is read by a user
     */
    public function isReadBy(User $user): bool
    {
        return $this->readReceipts()
            ->where('user_id', $user->id)
            ->exists();
    }

    /**
     * Mark the message as read by a user
     */
    public function markAsRead(User $user): void
    {
        if (!$this->isReadBy($user)) {
            $this->readReceipts()->create([
                'user_id' => $user->id,
                'read_at' => now()
            ]);
        }
    }

    /**
     * Edit the message
     */
    public function edit(string $content): bool
    {
        return $this->update([
            'content' => $content,
            'is_edited' => true,
            'metadata' => array_merge($this->metadata ?? [], [
                'edit_history' => array_merge(
                    $this->metadata['edit_history'] ?? [],
                    [[
                        'content' => $this->content,
                        'edited_at' => now()->toIso8601String()
                    ]]
                )
            ])
        ]);
    }

    /**
     * Delete the message
     */
    public function deleteMessage(User $user): bool
    {
        return $this->update([
            'is_deleted' => true,
            'deleted_at' => now(),
            'deleted_by_user_id' => $user->id
        ]);
    }

    /**
     * Get the message content for display
     */
    public function getDisplayContent(): string
    {
        if ($this->is_deleted) {
            return 'This message was deleted';
        }

        return $this->content;
    }

    /**
     * Get the message type label
     */
    public function getTypeLabel(): string
    {
        return match($this->type) {
            self::TYPE_TEXT => 'Text',
            self::TYPE_IMAGE => 'Image',
            self::TYPE_DOCUMENT => 'Document',
            self::TYPE_SYSTEM => 'System',
            default => ucfirst($this->type)
        };
    }

    /**
     * Get the file URL for media messages
     */
    public function getFileUrl(): ?string
    {
        if (!in_array($this->type, [self::TYPE_IMAGE, self::TYPE_DOCUMENT])) {
            return null;
        }

        return $this->metadata['file_url'] ?? null;
    }

    /**
     * Get the file name for media messages
     */
    public function getFileName(): ?string
    {
        if (!in_array($this->type, [self::TYPE_IMAGE, self::TYPE_DOCUMENT])) {
            return null;
        }

        return $this->metadata['file_name'] ?? null;
    }

    /**
     * Get the file size for media messages
     */
    public function getFileSize(): ?int
    {
        if (!in_array($this->type, [self::TYPE_IMAGE, self::TYPE_DOCUMENT])) {
            return null;
        }

        return $this->metadata['file_size'] ?? null;
    }

    /**
     * Get the file type for media messages
     */
    public function getFileType(): ?string
    {
        if (!in_array($this->type, [self::TYPE_IMAGE, self::TYPE_DOCUMENT])) {
            return null;
        }

        return $this->metadata['file_type'] ?? null;
    }
} 