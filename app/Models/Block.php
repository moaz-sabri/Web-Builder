<?php
declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A block of a page (table `blocks`). `data` is JSON text; BlockService decodes it. */
final class Block extends Model
{
    protected $table = 'blocks';
    public $timestamps = false;
    protected $guarded = [];
}
