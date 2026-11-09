<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class SupportTicket extends Model { protected $fillable=['user_id','asunto','tipo_falla','descripcion','estado','numero_ticket']; public function user(){return $this->belongsTo(User::class);} }
