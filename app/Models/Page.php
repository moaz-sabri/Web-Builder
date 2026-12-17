<?php
declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A site page (table `pages`). */
final class Page extends Model
{
    protected $table = 'pages';
    public $timestamps = false;
    protected $guarded = [];
}
