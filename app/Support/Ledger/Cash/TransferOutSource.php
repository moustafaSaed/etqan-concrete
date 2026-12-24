<?php

namespace App\Support\Ledger\Cash;

use App\Enums\CashMovementKind;
use App\Models\CashTransfer;
use App\Support\Ledger\LedgerSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

// التحويل من ناحية الخزنة اللي دفعت ← بيقلّلها
class TransferOutSource extends LedgerSource
{
    protected string $ownerColumn = 'from_account_id';

    protected string $dateColumn = 'transfer_date';

    protected function query(): Builder
    {
        return CashTransfer::with('toAccount');
    }

    /** @param CashTransfer $row */
    protected function kind(Model $row): CashMovementKind
    {
        return CashMovementKind::TransferOut;
    }

    /** @param CashTransfer $row */
    protected function description(Model $row): string
    {
        return "لـ {$row->toAccount->name}";
    }
}
