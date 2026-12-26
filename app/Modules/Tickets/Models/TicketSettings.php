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
 */
#[Fillable(['assignment_mode'])]
#[Table('ticket_settings')]
class TicketSettings extends Model
{
    use BelongsToOrganization;

    public static function assignmentMode(): AssignmentMode
    {
        return self::query()->first()->assignment_mode ?? AssignmentMode::Manual;
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['assignment_mode' => AssignmentMode::class];
    }
}
