<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MobilePushDevice extends Model
{
    protected $guarded = [];
    protected $hidden = ['token', 'token_hash', 'installation_id'];
    protected $casts = ['token' => 'encrypted', 'enabled' => 'boolean', 'last_seen_at' => 'datetime'];
}
