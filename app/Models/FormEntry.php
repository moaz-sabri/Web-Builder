<?php
declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One visitor submission (table `form_entries`). `data` is JSON text: label => answer. */
final class FormEntry extends Model
{
    protected $table = 'form_entries';
    public $timestamps = false;
    protected $guarded = [];
}
