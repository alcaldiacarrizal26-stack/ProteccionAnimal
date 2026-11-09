<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AnimalRabiesVaccination extends Model
{
    protected $fillable = ['animal_id','vaccinated_at','vaccine_name','health_entity','registered_by'];
    protected $casts = ['vaccinated_at' => 'date'];
    public function animal(){ return $this->belongsTo(Animal::class); }
    public function registrar(){ return $this->belongsTo(User::class, 'registered_by'); }
}
