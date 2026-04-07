<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Item extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'vote_id'];

    // Обратная связь: пункт принадлежит голосу
    public function vote(): BelongsTo
    {
        return $this->belongsTo(Vote::class);
    }
}