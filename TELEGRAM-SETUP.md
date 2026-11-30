# Telegram gift card notifications

The public form posts to `/gift-card-request.php`. The endpoint validates the request and calls Telegram Bot API `sendMessage` without exposing the bot token to the browser.

## Private cPanel configuration

1. Create a bot with `@BotFather` and copy its token.
2. Start a conversation with the bot, or add it to the destination group and send at least one message.
3. Obtain the destination `chat_id`.
4. In cPanel File Manager, create this file outside `public_html`:

   `/home/sugarnai/telegram-gift-card.php`

5. Use this content with the real values:

```php
<?php
return [
    'bot_token' => 'YOUR_BOT_TOKEN',
    'chat_id' => 'YOUR_CHAT_ID',
];
```

Do not place the private configuration inside `public_html` or commit it to Git.

The hosting environment may alternatively expose `TELEGRAM_BOT_TOKEN` and `TELEGRAM_CHAT_ID` as PHP environment variables.

