<?php

namespace App\Modules\Assist\Models;

use App\Modules\Tenancy\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $organization_id
 * @property int $ai_draft_id
 * @property int|null $article_id
 * @property string $title
 * @property string $excerpt
 * @property float $similarity
 */
#[Fillable(['article_id', 'title', 'excerpt', 'similarity'])]
class AiDraftSource extends Model
{
    use BelongsToOrganization;

    public const null UPDATED_AT = null;
}
