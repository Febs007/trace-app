<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChangeCalendarEvent extends Model
{
    use HasFactory;

    protected $table = 'change_calendar_events';

    protected $fillable = [
        'change_management_id',
        'ci_id',
        'type',
        'title',
        'description',
        'jadwal_mulai',
        'jadwal_selesai',
        'is_all_day',
        'dijadwalkan_oleh',
        'status',
        'color',
    ];

    protected $casts = [
        'is_all_day' => 'boolean',
        'jadwal_mulai' => 'datetime',
        'jadwal_selesai' => 'datetime',
    ];

    public function changeManagement()
    {
        return $this->belongsTo(ChangeManagement::class, 'change_management_id');
    }

    public function configurationItem()
    {
        return $this->belongsTo(ConfigurationItem::class, 'ci_id');
    }

    // Note: `dijadwalkan_oleh` is now stored as a string (display name / email / identifier).
    // If you need a relation to `User`, map and resolve it in application code.
}
