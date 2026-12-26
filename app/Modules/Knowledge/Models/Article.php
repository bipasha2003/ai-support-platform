<?php

namespace App\Modules\Knowledge\Models;

use App\Modules\Tenancy\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $organization_id
 * @property string $title
 * @property string $body
 * @property bool $is_published
 * @property string $content_hash
 * @property Carbon|null $indexed_at Null while the current text is not searchable yet
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title', 'body', 'is_published', 'content_hash', 'indexed_at'])]
class Article extends Model
{
    use BelongsToOrganization;

    /** @return HasMany<ArticleChunk, $this> */
    public function chunks(): HasMany
    {
        return $this->hasMany(ArticleChunk::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'indexed_at' => 'datetime'];
    }
}
