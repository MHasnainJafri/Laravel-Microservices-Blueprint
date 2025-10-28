<?php

namespace App\Application\Users\Commands;

readonly class UploadAvatarCommand
{
    public function __construct(
        public string $userId,
        public mixed $file,
        public array $metadata = [],
    ) {}
}
