<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Person extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'persons';

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'nomor_id',
        'nama',
        'tipe_karyawan',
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
     * Get the RFID cards belonging to the person.
     */
    public function cards()
    {
        return $this->hasMany(PersonCard::class);
    }

    /**
     * Get the attendance records for the person.
     */
    public function attendances()
    {
        return $this->hasMany(EventAttendance::class);
    }
}
