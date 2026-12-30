<?php

namespace App\Enums;

/**
 * Stock movement convention (applied consistently across the system):
 * quantities are stored SIGNED in stock_movements.quantity.
 *  - Positive = stock in, negative = stock out.
 *  - Reservation (+) / ReservationRelease (-) affect quantity_reserved only, never on-hand.
 * The sign of every posted movement always equals direction().
 */
enum MovementType: string
{
    case Receipt = 'receipt';
    case Issue = 'issue';
    case ReturnToStock = 'return';
    case TransferOut = 'transfer_out';
    case TransferIn = 'transfer_in';
    case AdjustmentIn = 'adjustment_in';
    case AdjustmentOut = 'adjustment_out';
    case ProductionReceipt = 'production_receipt';
    case Sale = 'sale';
    case Reservation = 'reservation';
    case ReservationRelease = 'reservation_release';
    case CustomerReturn = 'customer_return';
    case Wastage = 'wastage';

    public function direction(): int
    {
        return match ($this) {
            self::Receipt,
            self::ReturnToStock,
            self::TransferIn,
            self::AdjustmentIn,
            self::ProductionReceipt,
            self::CustomerReturn,
            self::Reservation => 1,
            self::Issue,
            self::TransferOut,
            self::AdjustmentOut,
            self::Sale,
            self::Wastage,
            self::ReservationRelease => -1,
        };
    }

    public function affectsReserved(): bool
    {
        return in_array($this, [self::Reservation, self::ReservationRelease], true);
    }

    public function isTransfer(): bool
    {
        return in_array($this, [self::TransferIn, self::TransferOut], true);
    }

    public function requiresReason(): bool
    {
        return in_array($this, [self::AdjustmentIn, self::AdjustmentOut, self::Wastage], true);
    }

    public function label(): string
    {
        return match ($this) {
            self::Receipt => 'Receipt',
            self::Issue => 'Issue',
            self::ReturnToStock => 'Return',
            self::TransferOut => 'Transfer Out',
            self::TransferIn => 'Transfer In',
            self::AdjustmentIn => 'Adjustment (+)',
            self::AdjustmentOut => 'Adjustment (−)',
            self::ProductionReceipt => 'Production Receipt',
            self::Sale => 'Sale',
            self::Reservation => 'Reservation',
            self::ReservationRelease => 'Reservation Release',
            self::CustomerReturn => 'Customer Return',
            self::Wastage => 'Wastage',
        };
    }

    public function badgeClass(): string
    {
        if ($this->affectsReserved()) {
            return 'text-bg-info';
        }

        return $this->direction() > 0 ? 'text-bg-success' : 'text-bg-danger';
    }
}
