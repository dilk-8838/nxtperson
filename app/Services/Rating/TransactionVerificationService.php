<?php

namespace App\Services\Rating;

use App\Models\ProduceLot;
use App\Models\ProduceReservation;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Rating;
use App\Models\SupplierOrganization;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class TransactionVerificationService
{
    /**
     * Resolve and verify transaction model from string type and ID.
     */
    public function resolveTransaction(string $type, int|string $id): Model
    {
        $class = match ($type) {
            'purchase_order', PurchaseOrder::class, 'App\Models\PurchaseOrder' => PurchaseOrder::class,
            'produce_reservation', ProduceReservation::class, 'App\Models\ProduceReservation' => ProduceReservation::class,
            default => null,
        };

        if (! $class) {
            throw ValidationException::withMessages([
                'transaction_type' => ['Invalid transaction type specified.'],
            ]);
        }

        $transaction = $class::find($id);
        if (! $transaction) {
            throw ValidationException::withMessages([
                'transaction_id' => ['The specified transaction record was not found.'],
            ]);
        }

        return $transaction;
    }

    /**
     * Verify whether a transaction is completed and eligible for rating.
     */
    public function isTransactionCompleted(Model $transaction): bool
    {
        if ($transaction instanceof PurchaseOrder) {
            return $transaction->isCompletedForRating();
        }

        if ($transaction instanceof ProduceReservation) {
            return $transaction->isCompletedForRating();
        }

        return false;
    }

    /**
     * Resolve eligible rating targets for a user on a given transaction.
     *
     * @return array<int, array{type: string, id: int, name: string, entity_category: string, already_rated: bool}>
     */
    public function getEligibleTargets(User $user, Model $transaction): array
    {
        if (! $this->isTransactionCompleted($transaction)) {
            return [];
        }

        $targets = [];

        if ($transaction instanceof PurchaseOrder) {
            $isBuyer = (int) $user->id === (int) $transaction->buyer_id;
            $isSeller = (int) $user->id === (int) $transaction->seller_user_id
                || ($transaction->supplier_organization_id && $user->supplierOrganizations()->where('supplier_organizations.id', $transaction->supplier_organization_id)->exists());

            if ($isBuyer) {
                // Buyer can rate Farmer / Seller User
                if ($transaction->sellerUser && $transaction->sellerUser->id !== $user->id) {
                    $targets[] = [
                        'type' => User::class,
                        'id' => $transaction->sellerUser->id,
                        'name' => $transaction->sellerUser->name.' (Producer / Farmer)',
                        'entity_category' => 'farmer',
                        'already_rated' => $this->hasAlreadyRated($user, User::class, $transaction->sellerUser->id, $transaction),
                    ];
                }

                // Buyer can rate Supplier Organization (if input purchase)
                if ($transaction->supplierOrganization) {
                    $targets[] = [
                        'type' => SupplierOrganization::class,
                        'id' => $transaction->supplierOrganization->id,
                        'name' => $transaction->supplierOrganization->name.' (Supplier)',
                        'entity_category' => 'supplier',
                        'already_rated' => $this->hasAlreadyRated($user, SupplierOrganization::class, $transaction->supplierOrganization->id, $transaction),
                    ];
                }

                // Buyer can rate Produce Lot
                if ($transaction->produceLot) {
                    $targets[] = [
                        'type' => ProduceLot::class,
                        'id' => $transaction->produceLot->id,
                        'name' => 'Produce Lot #'.$transaction->produceLot->lot_number.' ('.($transaction->produceLot->variety ?? 'Farm Produce').')',
                        'entity_category' => 'produce_lot',
                        'already_rated' => $this->hasAlreadyRated($user, ProduceLot::class, $transaction->produceLot->id, $transaction),
                    ];
                }

                // Buyer can rate Product (Agri input)
                if ($transaction->product) {
                    $targets[] = [
                        'type' => Product::class,
                        'id' => $transaction->product->id,
                        'name' => $transaction->product->name.' ('.($transaction->product->brand_name ?? 'Agri Input').')',
                        'entity_category' => 'product',
                        'already_rated' => $this->hasAlreadyRated($user, Product::class, $transaction->product->id, $transaction),
                    ];
                }
            } elseif ($isSeller) {
                // Seller can rate Buyer
                if ($transaction->buyer && $transaction->buyer->id !== $user->id) {
                    $targets[] = [
                        'type' => User::class,
                        'id' => $transaction->buyer->id,
                        'name' => $transaction->buyer->name.' (Buyer)',
                        'entity_category' => 'buyer',
                        'already_rated' => $this->hasAlreadyRated($user, User::class, $transaction->buyer->id, $transaction),
                    ];
                }
            }
        } elseif ($transaction instanceof ProduceReservation) {
            $isBuyer = (int) $user->id === (int) $transaction->buyer_id;
            $farmer = $transaction->lot?->farmer;
            $isFarmer = $farmer && (int) $user->id === (int) $farmer->id;

            if ($isBuyer) {
                if ($farmer && $farmer->id !== $user->id) {
                    $targets[] = [
                        'type' => User::class,
                        'id' => $farmer->id,
                        'name' => $farmer->name.' (Producer / Farmer)',
                        'entity_category' => 'farmer',
                        'already_rated' => $this->hasAlreadyRated($user, User::class, $farmer->id, $transaction),
                    ];
                }

                if ($transaction->lot) {
                    $targets[] = [
                        'type' => ProduceLot::class,
                        'id' => $transaction->lot->id,
                        'name' => 'Produce Lot #'.$transaction->lot->lot_number.' ('.($transaction->lot->variety ?? 'Farm Produce').')',
                        'entity_category' => 'produce_lot',
                        'already_rated' => $this->hasAlreadyRated($user, ProduceLot::class, $transaction->lot->id, $transaction),
                    ];
                }
            } elseif ($isFarmer) {
                if ($transaction->buyer && $transaction->buyer->id !== $user->id) {
                    $targets[] = [
                        'type' => User::class,
                        'id' => $transaction->buyer->id,
                        'name' => $transaction->buyer->name.' (Buyer)',
                        'entity_category' => 'buyer',
                        'already_rated' => $this->hasAlreadyRated($user, User::class, $transaction->buyer->id, $transaction),
                    ];
                }
            }
        }

        return $targets;
    }

    /**
     * Check if a user has already rated a specific target on this transaction.
     */
    public function hasAlreadyRated(User $user, string $targetType, int|string $targetId, Model $transaction): bool
    {
        return Rating::where('reviewer_id', $user->id)
            ->where('target_type', $targetType)
            ->where('target_id', $targetId)
            ->where('transaction_type', get_class($transaction))
            ->where('transaction_id', $transaction->id)
            ->exists();
    }

    /**
     * Validate eligibility before rating submission. Throws ValidationException if not eligible.
     */
    public function validateEligibility(User $user, Model $transaction, string $targetType, int|string $targetId): void
    {
        if (! $this->isTransactionCompleted($transaction)) {
            throw ValidationException::withMessages([
                'transaction' => ['Ratings can only be submitted for completed or delivered transactions.'],
            ]);
        }

        $eligibleTargets = $this->getEligibleTargets($user, $transaction);
        $found = false;

        foreach ($eligibleTargets as $t) {
            if ($t['type'] === $targetType && (int) $t['id'] === (int) $targetId) {
                $found = true;
                if ($t['already_rated']) {
                    throw ValidationException::withMessages([
                        'target' => ['You have already submitted a verified rating for this entity on this transaction.'],
                    ]);
                }
                break;
            }
        }

        if (! $found) {
            throw ValidationException::withMessages([
                'target' => ['You are not authorized to rate this target entity for this transaction.'],
            ]);
        }
    }
}
