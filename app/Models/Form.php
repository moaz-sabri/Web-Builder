<?php
declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A user-defined form (table `forms`). `fields` is JSON text. */
final class Form extends Model
{
    protected $table = 'forms';
    public $timestamps = false;
    protected $guarded = [];
}
