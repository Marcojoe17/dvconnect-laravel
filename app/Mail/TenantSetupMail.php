<?php
namespace App\Mail;
use Illuminate\Mail\Mailable;
class TenantSetupMail extends Mailable {
    public function __construct(public string $tenantName,public string $unitName,public string $setupUrl) {}
    public function build() { return $this->subject('DVConnect — Set up your tenant account')->view('emails.tenant-setup'); }
}
