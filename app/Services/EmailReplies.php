<?php

namespace App\Services;

use Anthropic\Core\Exceptions\AnthropicException;
use Anthropic\Vertex\Client;
use App\Exceptions\NoEmailReply;
use App\Models\EmailReplyText;
use App\Support\GoogleAccessToken;
use GuzzleHttp\Client as HttpClient;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Support\Facades\Http;

/**
 * Drafts replies to the emails that the club gets, with Claude on Google Cloud. Nothing about the emails is saved. See
 * docs/email-replies.md.
 */
class EmailReplies
{
    private const MODEL = 'claude-sonnet-5-6';

    /** Google handles the emails in the EU only. */
    private const REGION = 'eu';

    /** Shorter than the time that MoreTime gives. */
    private const TIMEOUT_SECONDS = 80;

    /** The pages with what new members ask about, so that the replies have the same fees and dates as the website. */
    private const PAGES = [
        'https://goteborgkk.se/medlem' => ['pages/Site/Member.vue'],
        'https://goteborgkk.se/prova-pa' => ['pages/Site/ProvaPa.vue', 'components/site/ProvaPaRegistration.vue'],
    ];

    public static function isConfigured(): bool
    {
        return (bool) config('services.email_replies.google_key');
    }

    /**
     * @param  string  $sender  The first name of the one who will send it
     * @param  ?string  $draft  An earlier draft to change
     * @param  ?string  $change  What to change in it
     * @return array{reply: string, notes: list<string>}
     *
     * @throws NoEmailReply
     */
    public static function draft(string $email, string $sender, ?string $draft = null, ?string $change = null): array
    {
        $request = [
            'Today is '.now('Europe/Stockholm')->format('l j F Y').". The sender's first name is {$sender}.",
            self::tag('email', self::withoutPersonalData($email)),
        ];

        if ($draft !== null && $change !== null) {
            $request[] = self::tag('draft', self::withoutPersonalData($draft));
            $request[] = self::tag('requested_change', self::withoutPersonalData($change));
        }

        try {
            $message = self::client()->messages->create(
                model: self::MODEL,
                maxTokens: 8000,
                system: [['type' => 'text', 'text' => self::instructions(), 'cache_control' => ['type' => 'ephemeral']]],
                messages: [['role' => 'user', 'content' => \implode("\n\n", $request)]],
                outputConfig: ['effort' => 'medium', 'format' => ['type' => 'json_schema', 'schema' => [
                    'type' => 'object',
                    'properties' => [
                        'reply' => ['type' => 'string'],
                        'notes' => ['type' => 'array', 'items' => ['type' => 'string']],
                    ],
                    'required' => ['reply', 'notes'],
                    'additionalProperties' => false,
                ]]],
            );
        } catch (AnthropicException|HttpClientException $exception) {
            throw new NoEmailReply('Claude could not be reached', previous: $exception);
        }

        // Such as when it is cut off, or when Claude refuses.
        if ($message->stopReason !== 'end_turn') {
            throw new NoEmailReply("Claude stopped with {$message->stopReason}");
        }

        foreach ($message->content as $block) {
            if ($block->type === 'text') {
                return \json_decode($block->text, true, flags: JSON_THROW_ON_ERROR);
            }
        }

        throw new NoEmailReply('Claude answered without a text');
    }

    /** Claude doesn't need these to write a reply. Names and postal addresses are still there. */
    public static function withoutPersonalData(string $text): string
    {
        $date = '\d{2}(?:0[1-9]|1[0-2])(?:[0-3]\d|[6-9]\d)';

        return \preg_replace([
            '/[\w.%+-]+@(?!(?:gkk-styrkelyft|goteborgkk)\.se\b)[\w-]+(?:\.[\w-]+)+/u',
            // With the century or a separator. Ten digits in a row may also be a phone number.
            "/(?<!\d)(?:(?:19|20){$date}\s?[-+–]?\s?|{$date}\s?[-+–]\s?|(?:19|20)\d{2}-\d{2}-\d{2}[\s-])\d{4}(?!\d)/u",
            // With a country code, and otherwise mobile numbers and those in Gothenburg.
            '/(?<![\d+])(?:\+|00)\d{2}[\s-]?(?:\(0\))?(?:[\s\/-]{0,3}\d){7,10}(?!\d)/u',
            '/(?<![\d+])0(?=[\s-]?7|31)(?:[\s\/-]{0,3}\d){8,9}(?!\d)/u',
            "/(?<!\d){$date}\s?\d{4}(?!\d)/u",
        ], ['[e-postadress]', '[personnummer]', '[telefonnummer]', '[telefonnummer]', '[personnummer]'], $text);
    }

    private static function instructions(): string
    {
        $pages = collect(self::PAGES)->map(fn (array $files, string $url) => self::tag(
            'page',
            collect($files)->map(fn (string $file) => self::source($file))->implode("\n"),
            ['url' => $url],
        ));
        $texts = EmailReplyText::orderBy('title')->get()
            ->map(fn (EmailReplyText $text) => self::tag('text', $text->body, ['title' => $text->title]));

        return \implode("\n\n", [
            \file_get_contents(resource_path('prompts/email-reply.md')),
            "# The website\n\nThe source code of the pages.",
            ...$pages->values(),
            "# The club's texts",
            ...$texts,
        ]);
    }

    /** The code of a page, without what only decides how it looks. */
    private static function source(string $file): string
    {
        return \preg_replace(
            ['/\s:?class="[^"]*"/', '/\s*\n\s*/'],
            ['', "\n"],
            \file_get_contents(resource_path("js/{$file}")),
        );
    }

    /** @param  array<string, string>  $attributes */
    private static function tag(string $name, string $content, array $attributes = []): string
    {
        $attributes = collect($attributes)->map(fn (string $value, string $key) => " {$key}=\"{$value}\"")->implode('');

        return "<{$name}{$attributes}>\n{$content}\n</{$name}>";
    }

    private static function client(): Client
    {
        $key = \json_decode(\base64_decode(config('services.email_replies.google_key')), true, flags: JSON_THROW_ON_ERROR);

        return Client::withAccessToken(
            GoogleAccessToken::for($key['client_email'], $key['private_key'], 'https://www.googleapis.com/auth/cloud-platform'),
            region: self::REGION,
            projectId: $key['project_id'],
            requestOptions: [
                // Trying again could take longer than the page waits. The sender can do that.
                'maxRetries' => 0,
                // Laravel's own, so that the tests can fake the answers.
                'transporter' => new HttpClient(['handler' => Http::buildHandlerStack(), 'timeout' => self::TIMEOUT_SECONDS]),
            ],
        );
    }
}
