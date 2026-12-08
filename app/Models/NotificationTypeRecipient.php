<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotificationTypeRecipient extends Model
{
    public $timestamps = false;

    public const KINDS = ['user', 'permission', 'role', 'rank', 'assignment'];

    protected $fillable = ['notification_type_id', 'recipient_type', 'recipient_id'];
}
