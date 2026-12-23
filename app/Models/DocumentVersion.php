<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentVersion extends Model
{
    protected $fillable = [
        'number', 'uploaded_by', 'original_name', 'path', 'status',
        'reviewed_by', 'reviewed_at', 'rejection_reason', 'document_request_id',
    ];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function previewMimeType(): ?string
    {
        return match (pathinfo($this->path, PATHINFO_EXTENSION)) {
            'jpg' => 'image/jpeg',
            'png' => 'image/png',
            default => null,
        };
    }
    public function request()
    {
        return $this->belongsTo(DocumentRequest::class, 'document_request_id');
    }
}
