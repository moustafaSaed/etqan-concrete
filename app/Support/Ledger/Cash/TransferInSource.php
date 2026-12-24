<?php

namespace App\Support\Ledger\Cash;

use App\Enums\CashMovementKind;
use App\Models\CashTransfer;
use App\Support\Ledger\LedgerSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

// التحويل من ناحية الخزنة اللي استلمت ← بيزوّدها
// (نفس التحويل بيظهر في TransferOutSource من ناحية الخزنة اللي دفعت)
class TransferInSource extends LedgerSource
{
    protected string $ownerColumn = 'to_account_id';

    protected string $dateColumn = 'transfer_date';

    protected bool $increases = true;

    protected function query(): Builder
    {
        return CashTransfer::with('fromAccount');
    }

    /** @param CashTransfer $row */
    protected function kind(Model $row): CashMovementKind
    {
        return CashMovementKind::TransferIn;
    }

    /** @param CashTransfer $row */
    protected function description(Model $row): string
    {
        return "من {$row->fromAccount->name}";
    }
}
