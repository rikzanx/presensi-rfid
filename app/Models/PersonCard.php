<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PersonCard extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'person_cards';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'person_id',
        'card_uid',
        'label',
        'is_active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'is_active' => 'boolean',
    ];

    /**
     * Normalize card_uid (trimmed, no newlines, uppercase) on assignment.
     *
     * @param  string  $value
     * @return void
     */
    public function setCardUidAttribute($value)
    {
        $this->attributes['card_uid'] = strtoupper(trim(preg_replace('/[\r\n]+/', '', (string) $value)));
    }

    /**
     * Get the person that owns the card.
     */
    public function person()
    {
        return $this->belongsTo(Person::class);
    }

    /**
     * Get the attendance records using this card.
     */
    public function attendances()
    {
        return $this->hasMany(EventAttendance::class);
    }
}
