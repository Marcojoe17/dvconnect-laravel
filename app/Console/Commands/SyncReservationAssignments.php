<?php
namespace App\Console\Commands;
use App\Models\Reservation;
use App\Support\ReservationAccounts;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
class SyncReservationAssignments extends Command
{
    protected $signature = 'reservations:sync-assignments';
    protected $description = 'Assign saved units for confirmed reservations that have not been fully provisioned. Sends no emails.';
    public function handle(): int
    {
        $assigned = 0; $failed = 0;
        Reservation::where('status', 'completed')->whereNotNull('confirmed_at')
            ->where(function ($q) {
                $q->whereNull('tenant_id')->orWhereNull('tenancy_id')
                    ->orWhereHas('members', fn ($m) => $m->whereNull('tenant_id')->orWhereNull('tenancy_id'));
            })->orderBy('id')->chunkById(100, function ($records) use (&$assigned, &$failed) {
                foreach ($records as $record) {
                    try {
                        ReservationAccounts::provision($record);
                        $assigned++;
                        $this->info('Reservation #'.$record->id.': reserved unit assigned.');
                    } catch (ValidationException $e) {
                        $failed++;
                        $this->warn('Reservation #'.$record->id.': '.implode(' ', array_merge(...array_values($e->errors()))));
                    } catch (\Throwable $e) {
                        report($e); $failed++;
                        $this->warn('Reservation #'.$record->id.': could not complete assignment. Check the application log.');
                    }
                }
            });
        $this->info("Confirmed reservations assigned: {$assigned}. Require review: {$failed}. No emails sent.");
        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
