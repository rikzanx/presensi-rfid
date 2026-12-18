<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'events';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'nama_event',
        'deskripsi',
        'lokasi',
        'tanggal',
        'waktu_mulai',
        'waktu_selesai',
        'target_peserta',
        'status',
        'auto_collect_enabled',
        'subscribed_door_codes',
        'access_event_types',
        'last_auto_collect_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'tanggal' => 'date',
        'auto_collect_enabled' => 'boolean',
        'subscribed_door_codes' => 'array',
        'last_auto_collect_at' => 'datetime',
    ];

    /**
     * Get the attendance records for the event.
     */
    public function attendances()
    {
        return $this->hasMany(EventAttendance::class);
    }
}
