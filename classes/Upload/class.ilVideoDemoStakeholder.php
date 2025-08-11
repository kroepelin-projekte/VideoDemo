<?php

declare(strict_types=1);

use ILIAS\ResourceStorage\Stakeholder\AbstractResourceStakeholder;

class ilVideoDemoStakeholder extends AbstractResourceStakeholder
{
    public function __construct()
    {
    }

    public function getId(): string
    {
        return 'video_demo_stakeholder';
    }

    public function getOwnerOfNewResources(): int
    {
        return SYSTEM_USER_ID;
    }
}