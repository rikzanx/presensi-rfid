<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EventAttendance extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'event_attendances';

    /**
     * Indicates if the model should be timestamped.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'event_id',
        'person_id',
        'person_card_id',
        'card_uid_snapshot',
        'tapped_at',
        'keterangan',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'tapped_at' => 'datetime',
    ];

    /**
     * Get the event associated with the attendance.
     */
    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Get the person associated with the attendance.
     */
    public function person()
    {
        return $this->belongsTo(Person::class);
    }

    /**
     * Get the card used for the attendance.
     */
    public function personCard()
    {
        return $this->belongsTo(PersonCard::class);
    }
}
