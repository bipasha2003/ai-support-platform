<?php

namespace App\Modules\Knowledge\Models;

use App\Modules\Tenancy\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\AsVector;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A short piece of an article, small enough to compare with one question.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $article_id
 * @property int $position
 * @property string $content
 * @property-read Article $article
 */
#[Fillable(['position', 'content', 'embedding'])]
class ArticleChunk extends Model
{
    use BelongsToOrganization;

    public const null UPDATED_AT = null;

    /** @return BelongsTo<Article, $this> */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['embedding' => AsVector::class];
    }
}
