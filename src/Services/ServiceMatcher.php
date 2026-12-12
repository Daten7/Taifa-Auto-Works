<?php

declare(strict_types=1);

namespace CareKar\Services;

/**
 * Checks that the problem a customer describes fits the service they picked, using the
 * `keywords` of each service in config/site.php.
 *
 * It only objects when the description clearly points at another service: it contains that
 * service's words and none of the chosen one's. Anything it doesn't recognise (other languages,
 * "please call me") is accepted, and a service with `accepts_any_problem` is never refused, so
 * customers who don't know what is wrong always have a category to choose.
 */
final class ServiceMatcher
{
    /** @param list<array<string, mixed>> $services config/site.php → services */
    public function __construct(private array $services)
    {
    }

    /**
     * @return array{slug: string, name: string, message: string}|null the service that fits
     *         better, or null when the description fits (or can't be judged)
     */
    public function mismatch(string $slug, string $problem): ?array
    {
        $text = self::normalise($problem);
        $chosen = null;
        $best = null;
        $bestScore = 0;
        foreach ($this->services as $service) {
            $score = self::score($text, $service['keywords'] ?? []);
            if ($service['slug'] === $slug) {
                $chosen = $service;
                if ($score > 0) {
                    return null;
                }
            } elseif ($score > $bestScore) {
                $best = $service;
                $bestScore = $score;
            }
        }
        if ($chosen === null || $best === null || !empty($chosen['accepts_any_problem'])) {
            return null;
        }

        $message = "Your description sounds like “{$best['name']}”, but you chose “{$chosen['name']}”. Pick the service that matches the problem, or correct the description.";
        foreach ($this->services as $service) {
            if (!empty($service['accepts_any_problem']) && $service['slug'] !== $best['slug']) {
                $message .= " Not sure what’s wrong? Choose “{$service['name']}”.";
                break;
            }
        }

        return ['slug' => $best['slug'], 'name' => $best['name'], 'message' => $message];
    }

    /** Longer phrases count for more, so "check engine light" beats "engine". @param list<string> $keywords */
    private static function score(string $text, array $keywords): int
    {
        $score = 0;
        foreach ($keywords as $keyword) {
            $prefix = str_ends_with($keyword, '*');
            $pattern = '/\b' . preg_quote(rtrim($keyword, '*'), '/') . ($prefix ? '' : '\b') . '/u';
            if (preg_match($pattern, $text) === 1) {
                $score += substr_count($keyword, ' ') + 1;
            }
        }

        return $score;
    }

    /** "The A/C won't cool!" → "the ac wont cool" */
    private static function normalise(string $text): string
    {
        $text = mb_strtolower($text);
        $text = (string) preg_replace('~\ba\s?[/.]\s?c\b~u', 'ac', $text);
        $text = str_replace(["'", '’'], '', $text);

        return trim((string) preg_replace('/[^\p{L}\p{N}]+/u', ' ', $text));
    }
}
