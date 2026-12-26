<?php

namespace App\Modules\Tickets\Models;

use App\Modules\Tenancy\Models\Concerns\BelongsToOrganization;
use App\Modules\Tickets\Enums\AuthorType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * The author's name is copied, so messages stay readable after someone leaves the team.
 *
 * @property int $id
 * @property int $organization_id
 * @property int $ticket_id
 * @property AuthorType $author_type
 * @property string $author_name
 * @property int|null $membership_id
 * @property string $body
 * @property Carbon $created_at
 */
#[Fillable(['author_type', 'author_name', 'membership_id', 'body'])]
class TicketMessage extends Model
{
    use BelongsToOrganization;

    public const null UPDATED_AT = null;

    public function isFromAgent(): bool
    {
        return $this->author_type === AuthorType::Agent;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['author_type' => AuthorType::class];
    }
}
