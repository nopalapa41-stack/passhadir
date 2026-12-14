<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DailyAttendanceRecap extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $teacher,
        public string $dateLabel,
        public string $csv,
        public string $filename,
        public array $summary,
        public int $sessionCount,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Rekap Presensi Harian '.$this->dateLabel,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.daily-attendance-recap',
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromData(fn () => $this->csv, $this->filename)
                ->withMime('text/csv'),
        ];
    }
}
