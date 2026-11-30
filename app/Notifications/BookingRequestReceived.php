<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells an organiser their booking request arrived. It is not a confirmation yet.
 */
class BookingRequestReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->booking->loadMissing(['venue', 'room']);
        $locale = $booking->locale ?? $booking->venue->default_locale;
        $copy = $this->copy($locale);
        $summary = GuestBookingSummary::lines($booking, $locale);

        return (new MailMessage)
            ->subject(sprintf($copy['subject'], $booking->reference))
            ->greeting(sprintf($copy['greeting'], $booking->guest_name))
            ->line(sprintf($copy['intro'], $booking->venue->name))
            ->lines($summary)
            ->line($copy['next'])
            ->salutation($booking->venue->name);
    }

    /**
     * @return array{subject: string, greeting: string, intro: string, next: string}
     */
    private function copy(string $locale): array
    {
        return [
            'en' => [
                'subject' => 'We received your booking request %s',
                'greeting' => 'Hello %s,',
                'intro' => 'Thank you for your booking request at %s. Our team will check it and reply shortly. This is not a confirmation yet.',
                'next' => 'Keep your reference handy if you contact us.',
            ],
            'ja' => [
                'subject' => '研修ルームのご予約リクエストを受け付けました %s',
                'greeting' => '%s 様',
                'intro' => '%s へのご予約リクエストありがとうございます。スタッフが確認のうえ、まもなくご連絡します。まだ確定ではありません。',
                'next' => 'お問い合わせの際は予約番号をお知らせください。',
            ],
            'th' => [
                'subject' => 'เราได้รับคำขอจองห้องของคุณแล้ว %s',
                'greeting' => 'สวัสดีค่ะ คุณ%s',
                'intro' => 'ขอบคุณสำหรับคำขอจองที่ %s ทีมงานของเราจะตรวจสอบและตอบกลับโดยเร็วที่สุด ขณะนี้ยังไม่ใช่การยืนยัน',
                'next' => 'โปรดเก็บหมายเลขอ้างอิงนี้ไว้ เพื่อใช้เมื่อติดต่อเรา',
            ],
            'zh' => [
                'subject' => '我們已收到您的預約申請 %s',
                'greeting' => '%s 您好，',
                'intro' => '感謝您向 %s 提出預約申請。我們的團隊會確認後盡快回覆您。目前尚未確認。',
                'next' => '與我們聯繫時，請備妥您的預約編號。',
            ],
            'id' => [
                'subject' => 'Permintaan booking %s kami terima',
                'greeting' => 'Halo %s,',
                'intro' => 'Terima kasih atas permintaan booking Anda di %s. Tim kami akan memeriksanya dan segera membalas. Ini belum merupakan konfirmasi.',
                'next' => 'Simpan nomor referensi ini bila Anda menghubungi kami.',
            ],
        ][$locale] ?? $this->copy('en');
    }
}
