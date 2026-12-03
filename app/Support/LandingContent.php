<?php

namespace App\Support;

use App\Models\LandingPage;

/**
 * Editable text and images of the year landing page.
 *
 * schema() is the single list of editable fields: the admin form, saving, copying and
 * file clean-up are all driven by it. A section with no content is hidden on the page.
 *
 * Text may use {year} and {short_year}. Image and video values are paths below the public
 * folder: bundled files start with "front/" or "uploads/videos/", admin uploads with
 * "uploads/landing-pages/{id}/content/".
 */
class LandingContent
{
    public const CARD_ICONS = ['' => 'No icon (highlighted title)', 'trophy' => 'Trophy', 'chart' => 'Chart', 'shield' => 'Shield'];

    public const SPONSOR_STYLES = ['default' => 'Standard heading', 'gold' => 'Gold heading'];

    public const PARTNER_STYLES = ['primary' => 'Primary colour', 'photo' => 'Photo background', 'secondary' => 'Secondary colour'];

    public static function schema(): array
    {
        $text = fn (string $label, array $extra = []) => ['type' => 'text', 'label' => $label] + $extra;
        $area = fn (string $label, array $extra = []) => ['type' => 'textarea', 'label' => $label] + $extra;
        $html = fn (string $label) => ['type' => 'html', 'label' => $label];
        $image = fn (string $label) => ['type' => 'image', 'label' => $label];
        $video = fn (string $label) => ['type' => 'video', 'label' => $label];
        $link = fn (string $label) => ['type' => 'link', 'label' => $label, 'help' => 'Start with https:// or /'];
        $select = fn (string $label, array $options) => ['type' => 'select', 'label' => $label, 'options' => $options];
        $list = fn (string $label, array $fields) => ['type' => 'list', 'label' => $label, 'fields' => $fields];

        return [
            'announcement' => ['label' => 'Announcement', 'help' => 'Strip below the top banner. Hidden when both heading fields are empty.', 'fields' => [
                'heading' => $text('Heading'),
                'highlight' => $text('Highlighted end of heading'),
                'next_year_text' => $text('Text before the next-year link', ['help' => 'Shown only when the next year page is Active.']),
            ]],
            'hero' => ['label' => 'Main banner', 'fields' => [
                'title' => $area('Title', ['help' => 'A new line here is a new line on the page.']),
                'venue' => $text('Venue'),
                'countdown_date' => ['type' => 'date', 'label' => 'Conference start date', 'help' => 'Drives the countdown. The date and time lines are hidden after this day.'],
                'date_line' => $text('Date line'),
                'time_line' => $text('Time line'),
                'background' => $image('Background image'),
            ]],
            'sponsors' => ['label' => 'Sponsors', 'fields' => [
                'cards' => $list('Sponsor cards in the main banner', [
                    'heading' => $text('Card heading'),
                    'style' => $select('Heading style', self::SPONSOR_STYLES),
                    'name' => $text('Sponsor name'),
                    'image' => $image('Logo'),
                    'link' => $link('Website'),
                    'link_text' => $text('Website text under the logo'),
                ]),
                'event_logo' => $image('Event sponsor logo'),
                'event_title' => $text('Event sponsor title'),
                'event_tagline' => $text('Event sponsor tagline'),
            ]],
            'about' => ['label' => 'About', 'fields' => [
                'heading' => $text('Heading'),
                'subheading' => $text('Sub-heading'),
                'body' => $html('Text'),
                'note' => $text('Highlighted note'),
            ]],
            'research' => ['label' => 'Video and research areas', 'fields' => [
                'video_mp4' => $video('Second video (MP4)'),
                'video_webm' => $video('Second video (WebM, optional)'),
                'label' => $text('Section label'),
                'intro' => $area('Introduction'),
                'areas' => $list('Research areas', [
                    'name' => $text('Area'),
                    'code' => $text('Short code'),
                ]),
                'button_text' => $text('Guidelines button text'),
            ]],
            'highlights' => ['label' => 'Highlights', 'fields' => [
                'heading' => $text('Heading'),
                'stats' => $list('Statistics', [
                    'value' => $text('Number'),
                    'label' => $text('Label'),
                ]),
                'cards' => $list('Highlight cards', [
                    'icon' => $select('Icon', self::CARD_ICONS),
                    'title' => $text('Title'),
                    'text' => $area('Text'),
                ]),
            ]],
            'involved' => ['label' => 'Dates and Get Involved', 'fields' => [
                'heading' => $text('Section heading'),
                'dates_heading' => $text('Dates table heading'),
                'dates' => $list('Important dates', [
                    'label' => $text('Label'),
                    'old_date' => $text('Old date (shown struck through)'),
                    'date' => $text('Date'),
                    'note' => $text('Second line'),
                ]),
                'image' => $image('Image under the dates'),
                'body' => $html('Get Involved text'),
            ]],
            'partners' => ['label' => 'Partners', 'fields' => [
                'label' => $text('Small heading'),
                'heading' => $text('Heading'),
                'items' => $list('Partner cards', [
                    'name' => $text('Name'),
                    'text' => $area('Description'),
                    'image' => $image('Logo'),
                    'link' => $link('Website'),
                    'style' => $select('Card style', self::PARTNER_STYLES),
                    'background' => $image('Background photo (photo style only)'),
                ]),
            ]],
            'testimonials' => ['label' => 'Testimonials', 'help' => 'The reviews come from Admin > Reviews. This section appears only when there are reviews.', 'fields' => [
                'label' => $text('Small heading'),
                'heading' => $text('Heading'),
                'text' => $area('Text'),
            ]],
            'closing' => ['label' => 'Bottom banner and footer', 'fields' => [
                'heading' => $text('Bottom banner heading'),
                'button_text' => $text('Abstract book button text'),
                'background' => $image('Bottom banner background'),
                'footer_tagline' => $text('Footer tagline', ['help' => 'Also shown in the footer of other pages while this is the current year.']),
            ]],
        ];
    }

    /**
     * Content to show for a page.
     *
     * - Content column not migrated yet: the built-in text, exactly as the page looked before.
     * - Saved content: that content.
     * - Nothing saved: built-in text for the first year (2026) only. Other years stay empty,
     *   so a new year never silently shows 2026 text.
     */
    public static function forPage(?LandingPage $page, int $year): array
    {
        if ($page && !array_key_exists('content', $page->getAttributes())) {
            return self::defaults($year);
        }

        if ($page && $page->content !== null) {
            return self::normalize($page->content);
        }

        return $year === LandingPage::DEFAULT_YEAR ? self::defaults($year) : self::blank();
    }

    public static function blank(): array
    {
        return self::normalize([]);
    }

    /**
     * Give every schema field a value, so views never meet a missing key.
     */
    public static function normalize(array $content): array
    {
        $result = [];
        foreach (self::schema() as $sectionKey => $section) {
            foreach ($section['fields'] as $key => $field) {
                $value = $content[$sectionKey][$key] ?? null;
                if ($field['type'] === 'list') {
                    $result[$sectionKey][$key] = array_values(array_map(
                        fn ($row) => self::normalizeRow((array) $row, $field['fields']),
                        is_array($value) ? $value : []
                    ));
                } else {
                    $result[$sectionKey][$key] = is_string($value) ? $value : '';
                }
            }
        }

        return $result;
    }

    private static function normalizeRow(array $row, array $fields): array
    {
        $result = [];
        foreach ($fields as $key => $field) {
            $result[$key] = is_string($row[$key] ?? null) ? $row[$key] : '';
        }

        return $result;
    }

    /**
     * Every image and video path used by the content.
     */
    public static function filePaths(array $content): array
    {
        $paths = [];
        self::walkFiles($content, function (string $path) use (&$paths) {
            $paths[] = $path;

            return $path;
        });

        return array_values(array_unique($paths));
    }

    /**
     * Run $callback on every non-empty image and video value and store what it returns.
     */
    public static function walkFiles(array $content, callable $callback): array
    {
        $content = self::normalize($content);
        $isFile = fn (array $field) => in_array($field['type'], ['image', 'video'], true);

        foreach (self::schema() as $sectionKey => $section) {
            foreach ($section['fields'] as $key => $field) {
                if ($isFile($field) && $content[$sectionKey][$key] !== '') {
                    $content[$sectionKey][$key] = $callback($content[$sectionKey][$key]);
                }
                if ($field['type'] !== 'list') {
                    continue;
                }
                foreach ($content[$sectionKey][$key] as $index => $row) {
                    foreach ($field['fields'] as $rowKey => $rowField) {
                        if ($isFile($rowField) && $row[$rowKey] !== '') {
                            $content[$sectionKey][$key][$index][$rowKey] = $callback($row[$rowKey]);
                        }
                    }
                }
            }
        }

        return $content;
    }

    /**
     * Replace the {year} and {short_year} placeholders.
     */
    public static function fill(string $text, int $year): string
    {
        return strtr($text, ['{year}' => (string) $year, '{short_year}' => substr((string) $year, -2)]);
    }

    /**
     * Keep only simple formatting tags. Every attribute is removed except a safe link address.
     */
    public static function cleanHtml(string $html): string
    {
        $html = trim(strip_tags($html, '<p><br><h2><h3><h4><strong><b><em><i><u><ul><ol><li><a><blockquote>'));
        if ($html === '') {
            return '';
        }

        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="utf-8"?><div id="root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        foreach ((new \DOMXPath($document))->query('//*[@*]') as $element) {
            foreach (iterator_to_array($element->attributes) as $attribute) {
                $isSafeLink = $element->nodeName === 'a' && $attribute->nodeName === 'href' && self::isSafeLink($attribute->nodeValue);
                if (!$isSafeLink && !($element->nodeName === 'div' && $attribute->nodeValue === 'root')) {
                    $element->removeAttribute($attribute->nodeName);
                }
            }
        }

        $root = $document->getElementsByTagName('div')->item(0);
        $clean = '';
        foreach ($root->childNodes as $child) {
            $clean .= $document->saveHTML($child);
        }

        return trim($clean);
    }

    public static function isSafeLink(string $link): bool
    {
        return (bool) preg_match('~^(https?://|mailto:|/(?!/))~i', trim($link));
    }

    /**
     * The text the 2026 page had before it became editable. Dates are written for $year;
     * names use the {year} placeholders.
     */
    public static function defaults(int $year): array
    {
        return self::normalize([
            'announcement' => [
                'heading' => 'Thank You for Attending',
                'highlight' => 'IRCC {year}!',
                'next_year_text' => 'Stay tuned for more updates on',
            ],
            'hero' => [
                'title' => "International Research Conference\nfor Children {year}",
                'venue' => '525 Los Coches St, Milpitas, CA 95035.',
                'countdown_date' => "$year-06-06",
                'date_line' => "Conference Date: Saturday & Sunday, June 6-7, $year (Two-Day Event)",
                'time_line' => 'June 6th (Sat): 8:00 AM – 7:00 PM  |  June 7th (Sun): 8:30 AM – 5:00 PM',
                'background' => 'front/images/banner.jpg',
            ],
            'sponsors' => [
                'cards' => [
                    ['heading' => 'Powered By', 'style' => 'default', 'name' => 'Lifology', 'image' => 'front/images/lifology-logo.png', 'link' => 'https://www.lifology.us', 'link_text' => 'www.lifology.us'],
                    ['heading' => 'Gold Sponsor', 'style' => 'gold', 'name' => 'Growing Stars', 'image' => 'front/images/growing-stars-logo.jpeg', 'link' => 'https://www.growingstars.com', 'link_text' => ''],
                ],
                'event_logo' => 'front/images/bayareachampions%20.jpeg',
                'event_title' => 'Bay Area Champions - Event Sponsor',
                'event_tagline' => 'Nurturing Minds. Creating Champions',
            ],
            'about' => [
                'heading' => 'IRCC: A Global Platform for Young Researchers',
                'subheading' => 'Empowering Young Minds on a Global Stage',
                'body' => '<p><strong>IRCC is an international platform that brings together school-level student researchers, eminent scientists, teachers, parents, administrators, and stakeholders from around the world.</strong></p>'
                    . '<p><strong>The conference will feature keynote sessions, plenaries, and special lectures by internationally established scientists, along with talks, poster sessions, and presentations by school students.</strong></p>'
                    . '<h3><strong>Academic Value:</strong></h3>'
                    . '<ul>'
                    . '<li><strong>Category-wise Best Presentation and Poster Awards <a href="/awards">(View Awards)</a></strong></li>'
                    . '<li><strong>Abstract Publication in Official Proceedings</strong></li>'
                    . '<li><strong>Expert Judges from Stanford, MIT &amp; Harvard</strong></li>'
                    . '<li><strong>Authentic Research Presentation Experience</strong></li>'
                    . '<li><strong>International Certificate of Participation</strong></li>'
                    . '<li><strong>STEM and non-STEM Leadership Platform</strong></li>'
                    . '</ul>'
                    . '<h3><strong>College Impact Advantage:</strong></h3>'
                    . '<ul>'
                    . '<li><strong>International Research Presentation Experience</strong></li>'
                    . '<li><strong>Interact with Nobel Laureates &amp; top Scientists</strong></li>'
                    . '<li><strong>Global Academic Networking</strong></li>'
                    . '<li><strong>Distinctive Edge in University Admissions</strong></li>'
                    . '</ul>',
                'note' => 'Note: Submitting a paper is not necessary to attend the conference.',
            ],
            'research' => [
                'video_mp4' => 'uploads/videos/ircc-video.mp4',
                'video_webm' => 'uploads/videos/ircc-video.webm',
                'label' => 'RESEARCH AREAS',
                'intro' => 'IRCC welcomes research abstracts across diverse domains, offering a comprehensive platform for young researchers to explore and present their work. Participants can also transform their school or science fair project into a research paper and present their innovation.',
                'areas' => [
                    ['name' => 'Environment and Earth Science', 'code' => 'EES'],
                    ['name' => 'Engineering and Technology', 'code' => 'ET'],
                    ['name' => 'Life and Basic Science', 'code' => 'LBS'],
                    ['name' => 'Social Science', 'code' => 'SS'],
                    ['name' => 'Cultural Innovation', 'code' => 'CI'],
                ],
                'button_text' => 'View Guidelines',
            ],
            'highlights' => [
                'heading' => 'Conference Highlights',
                'stats' => [
                    ['value' => '400+', 'label' => 'Student Researchers'],
                    ['value' => '10+', 'label' => 'Distinguished Speakers'],
                    ['value' => '15+', 'label' => 'Scientists & Experts'],
                    ['value' => '100+', 'label' => 'Educators & Parents'],
                ],
                'cards' => [
                    ['icon' => 'trophy', 'title' => 'Nobel Laureate Keynote', 'text' => 'Students will be inspired by a prestigious keynote address from a Nobel Laureate, alongside lectures by renowned scientists from diverse STEM and non-STEM disciplines.'],
                    ['icon' => 'chart', 'title' => 'Student Presentations', 'text' => 'Featuring 50+ platform presentations and 100+ student presentations, where young researchers showcase their original work and innovative ideas.'],
                    ['icon' => 'shield', 'title' => 'Safe & Supportive Environment', 'text' => 'Carefully structured to be safe, supportive, and intellectually stimulating, empowering children to be competent on an international stage.'],
                    ['icon' => '', 'title' => 'Students are not only participants but contributors', 'text' => 'IRCC celebrates their role as active knowledge creators, fostering the next generation of researchers and innovators in a nurturing, world-class environment.'],
                ],
            ],
            'involved' => [
                'heading' => 'Get Involved Now',
                'dates_heading' => 'Dates To Remember',
                'dates' => [
                    ['label' => 'Registration opens on', 'old_date' => '', 'date' => "February 7th, $year", 'note' => ''],
                    ['label' => 'Early bird registration deadline', 'old_date' => '', 'date' => "March 31st, $year", 'note' => ''],
                    ['label' => 'Abstract submission deadline', 'old_date' => "April 15th, $year", 'date' => "April 30th, $year", 'note' => ''],
                    ['label' => 'Regular registration starts on', 'old_date' => '', 'date' => "April 1st, $year", 'note' => ''],
                    ['label' => 'Conference date', 'old_date' => '', 'date' => "Saturday & Sunday, June 6-7, $year (Two-Day Event)", 'note' => 'June 6th (Sat): 8:00 AM – 7:00 PM  |  June 7th (Sun): 8:30 AM – 5:00 PM'],
                ],
                'image' => 'front/images/unbound-img3.png',
                'body' => "<p>The International Research Conference for Children {year} (IRCC'{short_year}), organized by <strong>MANCA, STEM4Girls, and the Global Young Researchers' Academy</strong> (GYRA), will take place as a <strong>two-day event on Saturday &amp; Sunday, June 6-7, {$year}, at the India Community Center (ICC), Milpitas, California.</strong></p>"
                    . '<p>This event invites students from elementary to high school around the globe to participate.</p>'
                    . '<p>The conference will feature keynotes, plenary talks, and lectures by internationally established scientists, as well as talks, poster sessions, and presentations by school students.</p>'
                    . '<p>IRCC emphasizes inclusivity, welcoming students with disabilities to present their research papers. Their participation adds immense value to the conference, as their perseverance and dedication highlight the boundless potential of every individual.</p>'
                    . '<p>Students and teachers are encouraged to collaborate in moderating sessions alongside scientists, fostering a supportive international community of young researchers.</p>'
                    . '<p>IRCC serves as an international platform, bringing together student researchers and renowned scientists to share their research and provides a unique opportunity of interaction between the scientists of today and tomorrow.</p>'
                    . '<p><strong>We welcome you all to this celebration of barrier-free research!</strong></p>',
            ],
            'partners' => [
                'label' => 'Who we are',
                'heading' => 'In Association With',
                'items' => [
                    ['name' => 'GYRA', 'text' => "Global Young Researchers' Academy (GYRA) is an international non-profit organization (based on Oregon, United States of America)", 'image' => 'front/images/logo-gyra-inverse.png', 'link' => 'https://thinkgyra.org/', 'style' => 'primary', 'background' => ''],
                    ['name' => 'MANCA', 'text' => 'MANCA is a non-profit organization envisions itself as a leading social and cultural organization for the Malayalee community of Northern California.', 'image' => 'front/images/manca_no_bg.png', 'link' => 'https://www.mancaonline.org/', 'style' => 'photo', 'background' => 'front/images/unbound-img2.jpg'],
                    ['name' => 'STEM4Girls', 'text' => 'STEM4Girls is a non-profit organization aiming to encourage the pursuit of Science, Technology, Engineering, and Math, collectively termed STEM fields.', 'image' => 'front/images/logo-stem4girls.png', 'link' => 'https://stem4girls.org', 'style' => 'secondary', 'background' => ''],
                ],
            ],
            'testimonials' => [
                'label' => 'OUR TESTIMONIALS',
                'heading' => 'What our happy participants say !!',
                'text' => "Our participants' experiences speak for themselves. From overcoming challenges to achieving personal and professional growth, their stories highlight the transformative power of our program. Each testimonial reflects the positive impact we’ve had on their journey and how our support helped them reach their goals",
            ],
            'closing' => [
                'heading' => 'International Research Conference for Children (IRCC)',
                'button_text' => 'View Abstract',
                'background' => 'front/images/unbound-img23.jpg',
                'footer_tagline' => 'A scientific arena for young researchers',
            ],
        ]);
    }
}
