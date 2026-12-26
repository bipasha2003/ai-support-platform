<?php

namespace App\Modules\Tickets\Models;

use App\Modules\Tenancy\Models\Concerns\BelongsToOrganization;
use App\Modules\Tickets\Enums\AssignmentMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $organization_id
 * @property AssignmentMode $assignment_mode
 * @property int|null $first_response_minutes
 */
#[Fillable(['assignment_mode', 'first_response_minutes'])]
#[Table('ticket_settings')]
class TicketSettings extends Model
{
    use BelongsToOrganization;

    public const int DEFAULT_FIRST_RESPONSE_MINUTES = 120;

    /**
     * The company's settings, or the defaults if it never changed them.
     */
    public static function current(): self
    {
        return self::query()->first() ?? new self([
            'assignment_mode' => AssignmentMode::Manual,
            'first_response_minutes' => self::DEFAULT_FIRST_RESPONSE_MINUTES,
        ]);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['assignment_mode' => AssignmentMode::class];
    }
}
