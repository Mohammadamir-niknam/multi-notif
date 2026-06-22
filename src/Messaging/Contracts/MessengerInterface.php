<?php

namespace MultiNotif\Messaging\Contracts;

interface ProviderInterface
{
    public function checkToken(): array;

    public function sendMessage(string $chatId, string $text): array;
}
