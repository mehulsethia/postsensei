<?php

declare(strict_types=1);

namespace App\Enums\Intelligence;

use App\Enums\SocialAccount\Platform;

/**
 * A network with a writing playbook: how a native post is shaped there. Served to an AI client
 * (Claude through MCP) next to the Brand Brain context, so a draft fits the network and the voice.
 * The playbook text lives in resources/views/prompts/playbooks/<value>.blade.php.
 */
enum Playbook: string
{
    case LinkedIn = 'linkedin';
    case Threads = 'threads';
    case X = 'x';

    public function label(): string
    {
        return match ($this) {
            self::LinkedIn => 'LinkedIn',
            self::Threads => 'Threads',
            self::X => 'X',
        };
    }

    /** The publishing platform whose limits apply. */
    public function platform(): Platform
    {
        return match ($this) {
            self::LinkedIn => Platform::LinkedIn,
            self::Threads => Platform::Threads,
            self::X => Platform::X,
        };
    }

    /** The target the Intelligence service ranks writing samples by. X has no samples of its own yet. */
    public function targetPlatform(): TargetPlatform
    {
        return match ($this) {
            self::LinkedIn => TargetPlatform::LinkedIn,
            self::Threads => TargetPlatform::Threads,
            self::X => TargetPlatform::Generic,
        };
    }

    public function render(): string
    {
        return view("prompts.playbooks.{$this->value}", [
            'maxLength' => $this->platform()->maxContentLength(),
        ])->render();
    }
}
