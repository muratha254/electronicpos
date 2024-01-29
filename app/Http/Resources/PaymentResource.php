<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array|\Illuminate\Contracts\Support\Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            'id' =>$this->id,
            'type'=>$this->type,
            'supplier_id'=>$this->supplier_id,
            'amount'=>$this->amount,
            'display_amount'=>number_format($this->amount,2),
            'display_subtotal'=>number_format($this->subtotal,2),
            'display_discount'=>number_format($this->discount,2),
            'display_tax'=>number_format($this->tax,2),
            'display_total'=>number_format($this->total,2),
            'date'=>$this->date,
            'display_date'=>date_format(date_create($this->date),'D dS M Y'),
            'mode'=>$this->mode,
            'reference_number'=>$this->reference_number,
            'notes'=>$this->notes,
            'bank_charges'=>$this->bank_charges,
            'paymentItems'=> PaymentItemResource::collection($this->paymentItems),
            'supplier'=>$this->supplier,
            'createdBy'=>$this->createdBy,
        ];
    }
}
