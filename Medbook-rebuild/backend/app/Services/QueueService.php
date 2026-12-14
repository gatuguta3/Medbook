<?php

namespace App\Services;

use App\Enums\Status;
use App\Models\Customer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class QueueService
{
    private const BUSY = 'Another customer is already being served. Complete them or return them to the queue first.';

    /** The only place a customer's status changes. */
    public function changeStatus(Customer $customer, Status $next): Customer
    {
        try {
            return DB::transaction(function () use ($customer, $next) {
                // Re-read under a row lock so we never act on a stale status.
                $fresh = Customer::lockForUpdate()->findOrFail($customer->id);

                if (! in_array($next, $fresh->status->allowedNext(), true)) {
                    throw new ConflictHttpException(
                        "{$fresh->name} cannot go from {$fresh->status->label()} to {$next->label()}."
                    );
                }

                $fresh->status = $next;
                // Unique column: the database itself refuses a second customer being served,
                // even when two requests arrive at the same moment.
                $fresh->serving_slot = $next === Status::BeingServed ? 1 : null;
                $fresh->save();

                return $fresh;
            });
        } catch (UniqueConstraintViolationException) {
            throw new ConflictHttpException(self::BUSY);
        }
    }
}
