<?php

declare(strict_types=1);

namespace App\Mail\Lifecycle;

use App\Models\User;
use App\Support\Mail\RecipientTime;
use Carbon\CarbonInterface;

/**
 * Two days before a trial ends. A trial with a card (the Dodo checkout) is charged when
 * it ends, so the email says when and how much, and how to cancel; a trial without a
 * card stops, so it asks the owner to subscribe.
 */
class TrialEndingMail extends FounderMail
{
    public function __construct(
        User $user,
        public CarbonInterface $endsAt,
        public bool $cardOnFile,
        public string $planName,
        public string $price,
    ) {
        parent::__construct($user);
    }

    protected function template(): string
    {
        return 'founder-trial-ending';
    }

    protected function subjectLine(): string
    {
        return "Your PostSensei trial ends on {$this->endDate()}";
    }

    protected function preview(): string
    {
        if ($this->cardOnFile) {
            return 'A heads-up before your first charge.';
        }

        return 'Subscribe to keep your posts going.';
    }

    protected function data(): array
    {
        return [
            'cardOnFile' => $this->cardOnFile,
            'endDate' => $this->endDate(),
            'planName' => $this->planName,
            'price' => $this->price,
            'url' => route('app.billing.index'),
        ];
    }

    private function endDate(): string
    {
        return $this->endsAt->copy()->setTimezone(RecipientTime::timezone($this->user))->format('F j');
    }
}
