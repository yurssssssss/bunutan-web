<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Participant extends Model
{
    public const GROUPS = ['matanda' => 'Matanda', 'bata' => 'Bata'];

    protected $fillable = ['name', 'group', 'previous_pick_id', 'preset_pick_id'];
}
