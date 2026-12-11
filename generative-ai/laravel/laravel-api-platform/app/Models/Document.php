<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Document extends Model implements HasMedia
{
    use InteractsWithMedia;

    protected $fillable = [
        'user_id',
        'document_type',
        'processing_type',
        'status',
        'extracted_text',
        'extracted_data',
        'error_message',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'extracted_data' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('documents')->useDisk('documents');
    }

    public function mediaFolder(): string
    {
        return 'documents';
    }

    protected static function booted(): void
    {
        static::creating(function (Document $document) {
            $document->uuid ??= (string) \Illuminate\Support\Str::uuid();
        });
    }
}