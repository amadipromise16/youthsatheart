<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Security;
use App\Core\View;
use App\Models\Event;
use App\Services\PaymentService;

final class PageController
{
    public static function show(string $slug): void
    {
        $pages = [
            'home' => [
                'view'        => 'pages/home',
                'title'       => 'Youths at Heart Corporation | Rooted in Culture, Rising with Purpose',
                'description' => 'Youths at Heart Corporation empowers young people in Dallas–Fort Worth through cultural heritage, faith, creativity, literacy, mentorship, and community engagement.',
                'canonical'   => app_url('/'),
                'og_image'    => app_url('assets/images/hero.webp'),
                'nav'         => 'home',
            ],
            'about' => [
                'view'        => 'pages/about',
                'title'       => 'About Youths at Heart Corporation | Our Mission and Vision',
                'description' => 'Discover the story, mission, values, and founder Emmanuel Ndubuisi Onyegbule behind Youths at Heart Corporation in Dallas–Fort Worth.',
                'canonical'   => app_url('about'),
                'og_image'    => app_url('assets/images/hero.webp'),
                'nav'         => 'about',
            ],
            'impact' => [
                'view'        => 'pages/impact',
                'title'       => 'Impact and Community Goals | Youths at Heart Corporation',
                'description' => 'Learn how Youths at Heart Corporation works to strengthen heritage, literacy, creative confidence, and youth leadership in Dallas–Fort Worth.',
                'canonical'   => app_url('impact'),
                'og_image'    => app_url('assets/images/event.webp'),
                'nav'         => 'impact',
            ],
            'programs' => [
                'view'        => 'pages/programs',
                'title'       => 'Youth Development Programs | Youths at Heart Corporation',
                'description' => 'Explore Youths at Heart programs across cultural heritage, dance, music, Bible reading, spelling and literacy, Book Club, and youth recognition.',
                'canonical'   => app_url('programs'),
                'og_image'    => app_url('assets/images/spark-creativity.webp'),
                'nav'         => 'programs',
            ],
            'events' => [
                'view'        => 'pages/events',
                'title'       => 'Youth Events and Cultural Activities | Youths at Heart Corporation',
                'description' => 'Annual Youth Award Dinner & Forum, cultural showcases, talent performances, and confirmed community event announcements in Dallas–Fort Worth.',
                'canonical'   => app_url('events'),
                'og_image'    => app_url('assets/images/event.webp'),
                'nav'         => 'events',
            ],
            'book-club' => [
                'view'        => 'pages/book-club',
                'title'       => 'Youth Book Club and Literacy Activities | Youths at Heart Corporation',
                'description' => 'Featured Book Club titles—I Love Mum, I Love Dad, and Basic Things You Should Know—reading benefits, and parent literacy resources.',
                'canonical'   => app_url('book-club'),
                'og_image'    => app_url('assets/images/hero.webp'),
                'nav'         => 'book-club',
            ],
            'gallery' => [
                'view'        => 'pages/gallery',
                'title'       => 'Photo Gallery | Youths at Heart Corporation',
                'description' => 'Community activities, cultural heritage, faith and arts, and youth showcase imagery alongside our verified historical event photo archive.',
                'canonical'   => app_url('gallery'),
                'og_image'    => app_url('assets/images/gallery/yah-01.webp'),
                'nav'         => 'gallery',
            ],
            'get-involved' => [
                'view'        => 'pages/get-involved',
                'title'       => 'Volunteer and Partner With Us | Youths at Heart Corporation',
                'description' => 'Volunteer your skills, partner as a school, church, or local organization, or explore ways to support Youths at Heart Corporation.',
                'canonical'   => app_url('get-involved'),
                'og_image'    => app_url('assets/images/hero.webp'),
                'nav'         => 'get-involved',
            ],
            'donate' => [
                'view'        => 'pages/donate',
                'title'       => 'Support Youths at Heart Corporation',
                'description' => 'Learn how community support helps sustain youth workshops, literacy resources, cultural showcases, and recognition gatherings in Dallas–Fort Worth.',
                'canonical'   => app_url('donate'),
                'og_image'    => app_url('assets/images/hero.webp'),
                'nav'         => 'donate',
            ],
            'contact' => [
                'view'        => 'pages/contact',
                'title'       => 'Contact Youths at Heart Corporation',
                'description' => 'Reach Youths at Heart Corporation in Dallas–Fort Worth by email, telephone, mail, or online inquiry form.',
                'canonical'   => app_url('contact'),
                'og_image'    => app_url('assets/images/hero.webp'),
                'nav'         => 'contact',
            ],
            'faq' => [
                'view'        => 'pages/faq',
                'title'       => 'Frequently Asked Questions | Youths at Heart Corporation',
                'description' => 'Answers to common questions about Youths at Heart Corporation programs, Book Club, volunteering, partnerships, events, and giving.',
                'canonical'   => app_url('faq'),
                'og_image'    => app_url('assets/images/hero.webp'),
                'nav'         => 'faq',
            ],
            'safeguarding' => [
                'view'        => 'pages/safeguarding',
                'title'       => 'Child Safeguarding | Youths at Heart Corporation',
                'description' => 'Youths at Heart Corporation principles for child dignity, supervision, parent communication, media consent, and reporting safety concerns.',
                'canonical'   => app_url('safeguarding'),
                'og_image'    => app_url('assets/images/hero.webp'),
                'nav'         => 'safeguarding',
            ],
            'privacy' => [
                'view'        => 'pages/privacy',
                'title'       => 'Privacy Policy | Youths at Heart Corporation',
                'description' => 'How Youths at Heart Corporation handles website inquiries, newsletter subscriptions, cookies, and children’s privacy.',
                'canonical'   => app_url('privacy'),
                'og_image'    => app_url('assets/images/hero.webp'),
                'nav'         => 'privacy',
            ],
            'terms' => [
                'view'        => 'pages/terms',
                'title'       => 'Terms of Use | Youths at Heart Corporation',
                'description' => 'Acceptable use, content permissions, media notices, external links, and disclaimers for the Youths at Heart Corporation website.',
                'canonical'   => app_url('terms'),
                'og_image'    => app_url('assets/images/hero.webp'),
                'nav'         => 'terms',
            ],
        ];

        if (!isset($pages[$slug])) {
            self::notFound();
            return;
        }

        $meta = $pages[$slug];
        $extra = [
            'csrfToken'       => Security::csrfToken(),
            'events'          => in_array($slug, ['home', 'events'], true) ? Event::published() : [],
            'paymentsEnabled' => $slug === 'donate' ? PaymentService::isEnabled() : false,
        ];

        View::render($meta['view'], array_merge($meta, $extra));
    }

    public static function notFound(): void
    {
        http_response_code(404);
        View::render('pages/404', [
            'title'       => 'Page Not Found | Youths at Heart Corporation',
            'description' => 'The requested page could not be found.',
            'robots'      => 'noindex, follow',
            'nav'         => '',
            'csrfToken'   => Security::csrfToken(),
        ]);
    }
}
