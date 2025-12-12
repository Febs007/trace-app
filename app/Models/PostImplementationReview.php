<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\ChangeManagement;
use App\Models\User;

class PostImplementationReview extends Model
{
    use HasFactory;

    protected $table = 'post_implementation_reviews';

    protected $fillable = [
        'deskripsi_perubahan',
        'waktu_implementasi',
        'status',
        'catatan',
        'catatan_rollback',
        'rekomendasi',
        'created_by',
    ];

    /**
     * Relasi balik ke ChangeManagement. Karena FK disimpan di `change_managements`
     * sebagai `post_implementation_review_id`, kita mendefinisikan relasi hasOne.
     */
    public function changeManagement()
    {
        return $this->hasOne(ChangeManagement::class, 'post_implementation_review_id', 'id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
