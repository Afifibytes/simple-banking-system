<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'transaction_id' => $this->transaction_id,
            'type' => $this->type,
            'amount' => (float) $this->amount,
            'balance_before' => (float) $this->balance_before,
            'balance_after' => (float) $this->balance_after,
            'description' => $this->getFullDescription(),
            'user_description' => $this->description,
            'system_description' => $this->getSystemDescription(),
            'status' => $this->status,
            'related_account' => $this->when($this->relatedAccount, function () {
                return [
                    'account_number' => $this->relatedAccount->account_number,
                    'user_name' => $this->relatedAccount->user->name,
                ];
            }),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }

    /**
     * Get the system-generated description based on transaction type.
     */
    private function getSystemDescription(): string
    {
        return match ($this->type) {
            'deposit' => 'Deposit',
            'transfer_out' => 'Transfer Out to account ' . ($this->relatedAccount?->account_number ?? 'Unknown'),
            'transfer_in' => 'Transfer In from account ' . ($this->relatedAccount?->account_number ?? 'Unknown'),
            default => ucfirst($this->type),
        };
    }

    /**
     * Get the full description combining system and user descriptions.
     */
    private function getFullDescription(): string
    {
        $systemDescription = $this->getSystemDescription();
        $userDescription = $this->description;

        if (empty($userDescription)) {
            return $systemDescription;
        }

        return $systemDescription . ' - ' . $userDescription;
    }
}

