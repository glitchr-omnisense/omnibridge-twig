<?php

namespace Omnibridge\Twig\Tests;

use Omnibridge\Twig\HelperExtension;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

/** omnibase's helpers, as the Symfony site's templates use them, with omnibase's results. */
final class HelperExtensionTest extends TestCase
{
    private function render(string $template, array $context = [], string $locale = 'fr'): string
    {
        $twig = new Environment(new ArrayLoader(['page' => $template]));
        $twig->addExtension(new HelperExtension($locale, 'UTC'));

        return $twig->render('page', $context);
    }

    public function testTheHelpersOfTheSitesTemplates(): void
    {
        self::assertSame('class="transparent loading" data-offline-title="Hors ligne"', $this->render('{{ html_attributes({class: " transparent loading ", "data-offline-title": "Hors ligne"}) }}'));
        self::assertSame('Ruban rose', $this->render('{{ "Ruban rose"|str_shorten(15, 1, "..") }}'), 'short enough: as it is');
        self::assertSame('Covid ou Silver..', $this->render('{{ "Covid ou Silver Week ?"|str_shorten(15, 1, "..") }}'));
        self::assertSame('Été', $this->render('{{ "été"|mb_ucfirst }}'));
        self::assertSame('b', $this->render('{{ ["a", "b", "c"]|second }}'));
        self::assertSame('Articles - Les Ringo Stars', $this->render('{{ ["Articles", null, "", "Les Ringo Stars"]|join_if_exists(" - ") }}'));
        self::assertSame('fr FR GB', $this->render('{{ "fr-FR"|lang }} {{ "fr"|country }} {{ "en_GB"|country }}'));
        self::assertSame('anglais', $this->render('{{ "en-GB"|lang_name }}'));
        self::assertSame("L'été", $this->render('{{ "L&#039;&eacute;t&eacute;"|html_decode|raw }}'));
    }

    /** Measured and cut in characters: a text of multibyte characters is cut where a text of ASCII is. */
    public function testAMultibyteTextIsShortenedByItsCharacters(): void
    {
        $e = str_repeat('é', 41);
        self::assertSame('[..] '.str_repeat('é', 10), HelperExtension::shorten($e, 10, HelperExtension::SHORTEN_FRONT));
        self::assertSame(str_repeat('é', 10).' [..]', HelperExtension::shorten($e, 10, HelperExtension::SHORTEN_BACK));
        self::assertSame(str_repeat('é', 5).' [..] '.str_repeat('é', 5), HelperExtension::shorten($e, 10, HelperExtension::SHORTEN_MIDDLE));
        self::assertSame('Été à Kyōto', HelperExtension::shorten('Été à Kyōto', 10), 'eleven characters, within 10 and the separator: as it is');
    }

    public function testAnEntryAndEmojiAlone(): void
    {
        self::assertSame('b|', $this->render('{{ ["a", "b"]|at(1) }}|{{ ["a", "b"]|at(5) }}'), 'none at an index it has not');
        self::assertSame('<i>published</i>', $this->render('{{ {published: "<i>published</i>"}|at("published")|raw }}'));
        self::assertSame('yes no no no', $this->render('{{ "🎉 👍"|emoji_only ? "yes" : "no" }} {{ "bravo 🎉"|emoji_only ? "yes" : "no" }} {{ ""|emoji_only ? "yes" : "no" }} {{ none|emoji_only ? "yes" : "no" }}', ['none' => null]));
    }

    public function testDatesInThePagesLanguageAndWordsAsTheyAre(): void
    {
        $date = new \DateTimeImmutable('2022-03-10 05:02:00', new \DateTimeZone('UTC'));

        self::assertSame('Mars 2022', $this->render('{{ date|datetime("MMMM yyyy")|title }}', ['date' => $date]));
        self::assertSame('mars 2022', $this->render('{{ date|datetime("MMMM yyyy") }}', ['date' => $date]));
        self::assertSame('March 2022', $this->render('{{ date|datetime("MMMM yyyy")|title }}', ['date' => $date], 'en'));
        self::assertSame('10 mars 2022 05:02', $this->render('{{ date|datetime("dd MMMM yyyy HH:mm") }}', ['date' => $date]));
        self::assertSame('on 10 march 2022', $this->render('on {{ date|datetime("dd MMMM yyyy") }}', ['date' => $date], 'en'), 'lower case, as omnibase gives it');
        self::assertSame('présent now', $this->render('{{ "Présent"|datetime("MMMM YYYY") }} {{ "Now"|datetime("MMMM YYYY") }}'), 'a string is not read as a date: "now" would be today');
        self::assertSame('MMMM YYYY', $this->render('{{ none|datetime("MMMM YYYY") }}', ['none' => null]), 'none: the pattern, as omnibase answers');
    }

    /** "yyyy" is the calendar year, ICU's "YYYY" the year of the ISO week: the 29th of December 2025 is in 2026's first week. */
    public function testTheDefaultPatternSaysTheCalendarYear(): void
    {
        $date = new \DateTimeImmutable('2025-12-29 12:00:00', new \DateTimeZone('UTC'));

        self::assertSame('2025-12-29 12:00:00', $this->render('{{ date|datetime }}', ['date' => $date]));
        self::assertSame('29 décembre 2025', $this->render('{{ date|datetime("dd MMMM yyyy") }}', ['date' => $date]));
        self::assertSame('29 décembre 2026', $this->render('{{ date|datetime("dd MMMM YYYY") }}', ['date' => $date]), 'what the week\'s year prints');
    }

    public function testRecentAndHighlighted(): void
    {
        self::assertSame('yes no', $this->render('{{ recent|less_than("+2 day") ? "yes" : "no" }} {{ old|less_than("+2 day") ? "yes" : "no" }}', [
            'recent' => new \DateTimeImmutable('-1 day'),
            'old' => new \DateTimeImmutable('-3 days'),
        ]));
        self::assertSame('Le <mark class="markdown-word"><mark class="markdown-pattern">Fuji</mark>-san</mark>', $this->render('{{ "Le Fuji-san"|highlight(["fuji"])|raw }}'));
        self::assertSame('Le Fuji', $this->render('{{ "Le Fuji"|highlight([]) }}'));
    }

    /** A screen's moment (an ISO 8601 string) prints what the DateTime it came from printed, as omnibase's |datetime. */
    public function testAMomentInIso8601IsThatMoment(): void
    {
        foreach ([new \DateTime('2022-03-15 23:30:00', new \DateTimeZone('Europe/Paris')), new \DateTime('2026-04-10 18:05:00', new \DateTimeZone('UTC'))] as $date) {
            $moment = (clone $date)->setTimezone(new \DateTimeZone('UTC'))->format(\DATE_ATOM);
            foreach (['dd MMMM YYYY', 'HH:mm', 'dd MMMM YYYY HH:mm', "'on' EEEE d MMMM"] as $pattern) {
                foreach (['fr', 'en'] as $locale) {
                    $template = "{{ date|datetime('".str_replace("'", "\\'", $pattern)."') }}";
                    self::assertSame($this->render($template, ['date' => $date], $locale), $this->render($template, ['date' => $moment], $locale), $moment.', '.$pattern.', '.$locale);
                }
            }
        }
        self::assertSame('2026-04-10', $this->render("{{ date|datetime('YYYY-MM-dd') }}", ['date' => '2026-04-10T18:05:00Z']));
        // A string that is no moment is still a word, lowered.
        self::assertSame('2026-04-10 or later', $this->render("{{ '2026-04-10 or later'|datetime('MMMM YYYY') }}"));
        self::assertSame('présent', $this->render("{{ 'Présent'|datetime('MMMM YYYY') }}"));
    }
}
