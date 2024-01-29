<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceItemResource extends JsonResource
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
            'document'=>$this->document,
            'document_id'=>$this->document_id,
            'uniqid'=>$this->uniqid,
            'produk_id'=>$this->produk_id,
            'tax_amount'=>round($this->tax_amount,2),
            'display_tax_amount'=>number_format($this->tax_amount,2),
            'description'=>$this->description,
            'quantity'=>$this->quantity,
            'unit'=>$this->unit,
            'display_unit'=>number_format($this->unit,2),
            'subtotal'=>round($this->unit * $this->quantity,2),
            'amount'=>round($this->amount,2),
            'display_amount'=>number_format($this->amount,2),
            'discount'=>round($this->discount,2),
            'display_discount'=>number_format($this->discount,2),
            'status'=>$this->status,
            'product'=> $this->product,
            'createdBy'=>$this->createdBy,
        ];
    }
}
