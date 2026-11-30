<?php

namespace Tests\Feature\Quality;

use App\Models\Admin;
use App\Models\Instructor;
use App\Models\Member;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * I6: on every page of every role (and the guest pages): a unique, non-empty page title, the language, one
 * <main id="main"> reached by the skip link, one h1, labelled navigation, a label for every form field and
 * alt text on images. Keyboard use, focus rings and contrast were also checked in the browser (progress.md);
 * the token contrast is guarded by tests/Unit/TokenContrastTest.
 */
class AccessibilityTest extends TestCase
{
    use RefreshDatabase;
    use VisitsRolePages;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-01 09:00:00');
    }

    public function test_every_page_has_a_unique_title_landmarks_and_labelled_fields(): void
    {
        $titles = [];

        foreach (['login', 'register', 'password.request'] as $name) {
            $titles[$this->assertAccessible($this->get(route($name))->getContent(), route($name))][] = $name;
        }

        foreach (['admin.' => Admin::factory()->create()->user, 'instructor.' => Instructor::factory()->create()->user, 'member.' => Member::factory()->create()->user] as $prefix => $user) {
            foreach ($this->urlsFor($prefix) as [$name, $url]) {
                $response = $this->actingAs($user)->get($url);
                if ($response->isRedirect()) {
                    continue; // the page it leads to is checked on its own
                }

                $titles[$this->assertAccessible($response->getContent(), $url)][] = $prefix.$name;
            }
            auth()->logout();
        }

        foreach ($titles as $title => $pages) {
            // Tabs and views of one page share its title; two different pages never do.
            $this->assertCount(1, array_unique($pages), "Title \"{$title}\" is used by different pages: ".implode(', ', array_unique($pages)));
        }
    }

    /** @return string the page title */
    private function assertAccessible(string $html, string $url): string
    {
        $dom = new DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new DOMXPath($dom);

        $title = trim($xpath->evaluate('string(//title)'));
        $this->assertNotSame('', $title, "{$url}: no page title.");
        $this->assertSame('en', $xpath->evaluate('string(/html/@lang)'), "{$url}: no lang.");
        $this->assertSame(1, $xpath->query('//main[@id="main"]')->length, "{$url}: needs exactly one <main id=\"main\">.");
        $this->assertSame(1, $xpath->query('//h1')->length, "{$url}: needs exactly one h1.");
        if ($xpath->query('//nav')->length > 0) {
            $this->assertSame('#main', $xpath->evaluate('string((//body//a | //body//button | //body//input | //body//select | //body//textarea)[1]/@href)'), "{$url}: the skip link must be the first thing to tab to.");
        }
        $this->assertSame(0, $xpath->query('//nav[not(@aria-label) and not(@aria-labelledby)]')->length, "{$url}: a <nav> has no label.");
        $this->assertSame(0, $xpath->query('//img[not(@alt)]')->length, "{$url}: an image has no alt text.");

        foreach ($xpath->query('//input[not(@type="hidden") and not(@type="submit") and not(@type="button")] | //select | //textarea') as $field) {
            $this->assertTrue($this->hasLabel($field, $xpath), "{$url}: the field \"".$field->getAttribute('name').'" has no label.');
        }

        return $title;
    }

    private function hasLabel(DOMElement $field, DOMXPath $xpath): bool
    {
        if ($field->getAttribute('aria-label') !== '' || $field->getAttribute('aria-labelledby') !== '') {
            return true;
        }

        $id = $field->getAttribute('id');
        if ($id !== '' && $xpath->query('//label[@for="'.$id.'"]')->length > 0) {
            return true;
        }

        return $xpath->query('ancestor::label', $field)->length > 0;
    }
}
