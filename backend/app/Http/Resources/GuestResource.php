<?php
namespace App\Http\Resources;
use Illuminate\Http\Resources\Json\JsonResource;
class GuestResource extends JsonResource {public function toArray($r):array{return ['id'=>$this->id,'user_id'=>$this->user_id,'first_name'=>$this->first_name,'last_name'=>$this->last_name,'email'=>$this->email,'phone'=>$this->phone,'preferences'=>$this->preferences,'document_type'=>$this->when($r->user()->hasAccess('guests.documents'),$this->document_type),'document_number'=>$this->when($r->user()->hasAccess('guests.documents'),$this->document_number),'notes'=>$this->when($r->user()->hasAccess('guests.notes'),$this->notes)];}}
