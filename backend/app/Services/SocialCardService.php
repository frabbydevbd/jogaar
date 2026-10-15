<?php

namespace App\Services;

use App\Models\Problem;
use App\Models\ProblemChallenge;
use App\Models\Solution;
use App\Models\WeeklyChallenge;
use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Generates branded 1200×630 PNG "social cards" for the five approved
 * card types — see docs/SOCIAL_CARDS_DESIGN.md. Pure PHP GD (bundled with
 * this PHP install already, confirmed via audit — no new Composer
 * package, no external image service). Pulls every number/title straight
 * from the same Services every public page already uses
 * (ProblemValidationService/ProblemBuilderService/SolutionService/
 * ProblemChallengeService/WeeklyChallengeService/ProblemPulseService) —
 * nothing here is a duplicate metric, nothing is stored on a card record,
 * because no card record exists; a card is a rendered PNG file, not a
 * row.
 */
class SocialCardService
{
    public const TYPE_PROBLEM = 'problem';

    public const TYPE_CAN_YOU_SOLVE_THIS = 'can_you_solve_this';

    public const TYPE_WEEKLY_CHALLENGE = 'weekly_challenge';

    public const TYPE_PROBLEM_PULSE = 'problem_pulse';

    public const TYPE_SOLUTION = 'solution';

    public const TYPES = [
        self::TYPE_PROBLEM, self::TYPE_CAN_YOU_SOLVE_THIS, self::TYPE_WEEKLY_CHALLENGE,
        self::TYPE_PROBLEM_PULSE, self::TYPE_SOLUTION,
    ];

    protected const WIDTH = 1200;

    protected const HEIGHT = 630;

    protected const DISK = 'public';

    protected const DIR = 'social-cards';

    protected const MARGIN = 64;

    // Brand tokens — see frontend/app/assets/css/main.css's own `@theme`
    // (`--color-primary`/`--color-secondary`), duplicated here as plain
    // RGB since GD has no CSS-variable concept. Keep these two in sync if
    // the brand palette ever changes.
    protected const COLOR_SECONDARY = [0x13, 0x4E, 0x6C];

    protected const COLOR_PRIMARY = [0x5A, 0xC4, 0xD4];

    protected const COLOR_MUTED = [0x6B, 0x69, 0x7A];

    protected const COLOR_BG = [0xF6, 0xF6, 0xFA];

    protected const FONT_BOLD = 'resources/fonts/PlusJakartaSans-Bold.ttf';

    protected const FONT_REGULAR = 'resources/fonts/PlusJakartaSans-Regular.ttf';

    public function __construct(
        protected ProblemValidationService $problemValidationService,
        protected ProblemBuilderService $problemBuilderService,
        protected SolutionService $solutionService,
        protected ProblemChallengeService $problemChallengeService,
        protected WeeklyChallengeService $weeklyChallengeService,
        protected ProblemPulseService $problemPulseService,
    ) {}

    /**
     * `null` when the Problem isn't published — a card is never generated
     * for private/draft/pending/rejected/archived content.
     */
    public function problemCardPath(Problem $problem): ?string
    {
        if ($problem->status !== Problem::STATUS_PUBLISHED) {
            return null;
        }

        $fingerprint = $this->contentFingerprint([$problem->title, $problem->description, $problem->location_id]);

        return $this->cached(self::TYPE_PROBLEM, $problem->id, $fingerprint, fn () => $this->renderProblem($problem));
    }

    public function canYouSolveThisCardPath(): ?string
    {
        $challenge = $this->problemChallengeService->findPublicCurrent();

        if (! $challenge) {
            return null;
        }

        $fingerprint = $this->contentFingerprint([$challenge->title, $challenge->intro, $challenge->problem->title, $challenge->problem->description]);

        return $this->cached(self::TYPE_CAN_YOU_SOLVE_THIS, $challenge->id, $fingerprint, fn () => $this->renderCanYouSolveThis($challenge));
    }

    public function weeklyChallengeCardPath(): ?string
    {
        $challenge = $this->weeklyChallengeService->findCurrentPublic();

        if (! $challenge) {
            return null;
        }

        $fingerprint = $this->contentFingerprint([$challenge->title, $challenge->problem->title, $challenge->week_start, $challenge->week_end]);

        return $this->cached(self::TYPE_WEEKLY_CHALLENGE, $challenge->id, $fingerprint, fn () => $this->renderWeeklyChallenge($challenge));
    }

    /**
     * No single entity/id to key on — the pulse's own period is already a
     * rolling 7-day window, so an hourly cache bucket (see cacheKey())
     * alone is a fine invalidation granularity here.
     */
    public function problemPulseCardPath(): string
    {
        return $this->cached(self::TYPE_PROBLEM_PULSE, 0, 'pulse', fn () => $this->renderProblemPulse());
    }

    public function solutionCardPath(Solution $solution): ?string
    {
        if ($solution->status !== Solution::STATUS_PUBLISHED) {
            return null;
        }

        $fingerprint = $this->contentFingerprint([$solution->title, $solution->description]);

        return $this->cached(self::TYPE_SOLUTION, $solution->id, $fingerprint, fn () => $this->renderSolution($solution));
    }

    /**
     * @param  array<int, mixed>  $parts
     */
    protected function contentFingerprint(array $parts): string
    {
        return substr(md5(implode('|', array_map('strval', $parts))), 0, 12);
    }

    /**
     * Deterministic cache key: entity id + a fingerprint of the exact
     * text content being rendered (so an edited title/description/intro
     * regenerates immediately and correctly, even across two writes
     * inside the same database-timestamp second — `updated_at` alone is
     * only whole-second precision in this schema, not fine-grained enough
     * on its own) + a one-hour time bucket (so live counts —
     * validations/builders/solutions — can never drift stale for more
     * than an hour, without regenerating on every single request).
     * Generation itself is a handful of GD draw calls (sub-millisecond,
     * confirmed while building this) — not expensive enough to justify
     * queueing, per the task's own explicit instruction not to add a
     * queue "because it sounds scalable."
     */
    protected function cacheKey(string $type, int $id, string $fingerprint): string
    {
        $bucket = now()->format('YmdH');

        return "{$type}-{$id}-{$fingerprint}-{$bucket}";
    }

    protected function cached(string $type, int $id, string $fingerprint, callable $render): string
    {
        $key = $this->cacheKey($type, $id, $fingerprint);
        $path = self::DIR."/{$key}.png";
        $disk = Storage::disk(self::DISK);

        if (! $disk->exists($path)) {
            $disk->put($path, $render());
        }

        return $disk->path($path);
    }

    // --- Renderers -----------------------------------------------------

    protected function renderProblem(Problem $problem): string
    {
        $problem->loadMissing(['category', 'location']);
        $validation = $this->problemValidationService->summary($problem);
        $builderCount = count($this->problemBuilderService->listPublic($problem));

        $im = $this->newCanvas();
        $y = $this->drawHeader($im, 'PROBLEM');
        $y = $this->drawHeadline($im, $problem->title ?: 'A real problem from Jogaar Bangladesh', $y);
        $y = $this->drawBody($im, Str::limit((string) $problem->description, 140), $y);

        $location = $problem->location?->name;
        if ($location) {
            $y = $this->drawBody($im, "Location: {$location}", $y, bold: true);
        }

        $this->drawMetrics($im, [
            "{$validation['have_problem']} people have this problem",
            "{$builderCount} builders working on it",
        ]);

        return $this->finish($im);
    }

    protected function renderCanYouSolveThis(ProblemChallenge $challenge): string
    {
        $problem = $challenge->problem;
        $problem->loadMissing(['category', 'location']);
        $validation = $this->problemValidationService->summary($problem);
        $builderCount = count($this->problemBuilderService->listPublic($problem));

        $title = $challenge->title ?: $problem->title;
        $location = $problem->location?->name;

        $im = $this->newCanvas();
        $y = $this->drawHeader($im, 'CAN YOU SOLVE THIS?');
        $y = $this->drawHeadline($im, (string) $title, $y);

        if ($location) {
            $y = $this->drawBody($im, "Location: {$location}", $y, bold: true);
        }

        $this->drawMetrics($im, [
            "{$validation['have_problem']} people face this problem",
            "{$builderCount} builders are working on it",
        ]);

        return $this->finish($im);
    }

    protected function renderWeeklyChallenge(WeeklyChallenge $challenge): string
    {
        $problem = $challenge->problem;
        $problem->loadMissing(['location']);
        $validation = $this->problemValidationService->summary($problem);
        $builderCount = count($this->problemBuilderService->listPublic($problem));

        $im = $this->newCanvas();
        $y = $this->drawHeader($im, 'WEEKLY CHALLENGE');
        $y = $this->drawHeadline($im, $challenge->title, $y);

        $week = $challenge->week_start && $challenge->week_end
            ? $challenge->week_start->format('M j').' - '.$challenge->week_end->format('M j')
            : null;
        if ($week) {
            $y = $this->drawBody($im, "Week of {$week}", $y, bold: true);
        }

        $this->drawMetrics($im, [
            "{$validation['have_problem']} people have this problem",
            "{$builderCount} builders are working on it",
        ]);

        return $this->finish($im);
    }

    protected function renderProblemPulse(): string
    {
        $pulse = $this->problemPulseService->getPulse();
        $summary = $pulse['summary'];
        $period = $pulse['period']['label'] ?? 'This Week';

        $im = $this->newCanvas();
        $y = $this->drawHeader($im, 'PROBLEM PULSE');
        $y = $this->drawHeadline($im, "What's happening on Jogaar — {$period}", $y);

        $this->drawMetrics($im, [
            "{$summary['new_problems']} new problems",
            "{$summary['new_validations']} validations · {$summary['new_builders']} builders · {$summary['new_solutions']} solutions",
        ]);

        return $this->finish($im);
    }

    protected function renderSolution(Solution $solution): string
    {
        $solution->loadMissing('problem:id,title');

        $im = $this->newCanvas();
        $y = $this->drawHeader($im, 'SOLUTION');
        $y = $this->drawHeadline($im, $solution->title, $y);
        $y = $this->drawBody($im, Str::limit((string) $solution->description, 140), $y);

        if ($solution->problem?->title) {
            $this->drawMetrics($im, ["For: {$solution->problem->title}"]);
        }

        return $this->finish($im);
    }

    // --- Drawing primitives ---------------------------------------------

    protected function newCanvas(): GdImage
    {
        $im = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        $bg = imagecolorallocate($im, ...self::COLOR_BG);
        imagefill($im, 0, 0, $bg);

        // A thin brand accent bar along the bottom — the one decorative
        // touch, not a photo/illustration (none exists to composite in).
        $accent = imagecolorallocate($im, ...self::COLOR_PRIMARY);
        imagefilledrectangle($im, 0, self::HEIGHT - 14, self::WIDTH, self::HEIGHT, $accent);

        return $im;
    }

    /**
     * Wordmark top-left + the card-type eyebrow pill beneath it. Returns
     * the y coordinate the headline should start at.
     */
    protected function drawHeader(GdImage $im, string $eyebrow): int
    {
        $secondary = imagecolorallocate($im, ...self::COLOR_SECONDARY);
        $white = imagecolorallocate($im, 255, 255, 255);
        $primaryTint = imagecolorallocate($im, 0xE4, 0xF6, 0xF8);

        imagettftext($im, 22, 0, self::MARGIN, 76, $secondary, base_path(self::FONT_BOLD), 'JOGAAR BANGLADESH');

        $pillY = 110;
        $pillHeight = 46;
        $pillWidth = $this->textWidth($eyebrow, 20, base_path(self::FONT_BOLD)) + 48;
        imagefilledrectangle($im, self::MARGIN, $pillY, self::MARGIN + $pillWidth, $pillY + $pillHeight, $primaryTint);
        imagettftext($im, 20, 0, self::MARGIN + 24, $pillY + 31, $secondary, base_path(self::FONT_BOLD), $eyebrow);

        unset($white);

        return $pillY + $pillHeight + 56;
    }

    /**
     * Large, bold, word-wrapped headline (up to 3 lines — truncated with
     * an ellipsis on the 3rd if there's more). Returns the next free y.
     */
    protected function drawHeadline(GdImage $im, string $text, int $y): int
    {
        $secondary = imagecolorallocate($im, ...self::COLOR_SECONDARY);
        $fontSize = 44;
        $lineHeight = 56;
        $maxLines = 3;
        $maxWidth = self::WIDTH - (self::MARGIN * 2);

        $lines = $this->wrapText($text, $fontSize, base_path(self::FONT_BOLD), $maxWidth, $maxLines);

        foreach ($lines as $line) {
            imagettftext($im, $fontSize, 0, self::MARGIN, $y, $secondary, base_path(self::FONT_BOLD), $line);
            $y += $lineHeight;
        }

        return $y + 18;
    }

    /**
     * A single supporting line (description/location/week range) —
     * word-wrapped to at most 2 lines, truncated beyond that.
     */
    protected function drawBody(GdImage $im, string $text, int $y, bool $bold = false): int
    {
        if ($text === '') {
            return $y;
        }

        $color = imagecolorallocate($im, ...self::COLOR_MUTED);
        $font = base_path($bold ? self::FONT_BOLD : self::FONT_REGULAR);
        $fontSize = 24;
        $lineHeight = 34;
        $maxWidth = self::WIDTH - (self::MARGIN * 2);

        $lines = $this->wrapText($text, $fontSize, $font, $maxWidth, 2);

        foreach ($lines as $line) {
            imagettftext($im, $fontSize, 0, self::MARGIN, $y, $color, $font, $line);
            $y += $lineHeight;
        }

        return $y + 12;
    }

    /**
     * One or two real-metric lines, anchored near the bottom of the card
     * (above the accent bar) — never more than this project's own "do not
     * overload the card with data" instruction allows.
     *
     * @param  array<int, string>  $lines
     */
    protected function drawMetrics(GdImage $im, array $lines): void
    {
        $secondary = imagecolorallocate($im, ...self::COLOR_SECONDARY);
        $font = base_path(self::FONT_BOLD);
        $fontSize = 27;
        $lineHeight = 38;

        $startY = self::HEIGHT - 14 - 24 - (count($lines) * $lineHeight);

        foreach ($lines as $i => $line) {
            imagettftext($im, $fontSize, 0, self::MARGIN, $startY + ($i * $lineHeight), $secondary, $font, $line);
        }

        $this->drawFooterDomain($im);
    }

    protected function drawFooterDomain(GdImage $im): void
    {
        $secondary = imagecolorallocate($im, ...self::COLOR_SECONDARY);
        $font = base_path(self::FONT_BOLD);
        $fontSize = 24;
        $text = 'jogaar.bd';
        $width = $this->textWidth($text, $fontSize, $font);

        imagettftext($im, $fontSize, 0, self::WIDTH - self::MARGIN - $width, self::HEIGHT - 40, $secondary, $font, $text);
    }

    /**
     * @return array<int, string>
     */
    protected function wrapText(string $text, int $fontSize, string $font, int $maxWidth, int $maxLines): array
    {
        $words = preg_split('/\s+/', trim($text));
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : "{$current} {$word}";

            if ($this->textWidth($candidate, $fontSize, $font) <= $maxWidth) {
                $current = $candidate;

                continue;
            }

            if ($current !== '') {
                $lines[] = $current;
            }
            $current = $word;

            if (count($lines) >= $maxLines) {
                break;
            }
        }

        if ($current !== '' && count($lines) < $maxLines) {
            $lines[] = $current;
        }

        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);
        }

        $remainingWords = count($words) > 0 && implode(' ', $lines) !== trim($text);
        if ($remainingWords && count($lines) === $maxLines) {
            $lines[$maxLines - 1] = rtrim($lines[$maxLines - 1]).'…';
        }

        return $lines;
    }

    protected function textWidth(string $text, int $fontSize, string $font): int
    {
        $box = imagettfbbox($fontSize, 0, $font, $text);

        return (int) ($box[2] - $box[0]);
    }

    protected function finish(GdImage $im): string
    {
        // No imagedestroy() call — PHP 8.0+'s GdImage is a normal
        // reference-counted object, freed by the garbage collector;
        // imagedestroy() has been a deprecated no-op since 8.0.
        ob_start();
        imagepng($im);

        return ob_get_clean();
    }
}
