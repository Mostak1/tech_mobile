<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MetaEventLog extends Model
{
    protected $table = 'meta_event_logs';

    protected $fillable = ['online_order_id', 'event_name', 'event_id', 'status', 'response_body'];
}
