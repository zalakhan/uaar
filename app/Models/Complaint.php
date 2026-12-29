<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Complaint extends Model
{
    public const STATUS_PENDING = 'pending';

    protected $fillable = [
        'name',
        'email',
        'cnic',
        'complaint',
        'status',
    ];
}
