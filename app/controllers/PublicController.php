<?php
declare(strict_types=1);

class PublicController
{
    public function home(): void
    {
        $categories = Service::getAllCategories();
        $featuredServices = Service::getAllWithCategories(true);
        $reviews = Review::getRecentPublic(3);

        View::render('public/home', [
            'pageTitle'        => 'HomeCare — Your Home, Our Responsibility',
            'categories'       => $categories,
            'featuredServices' => array_slice($featuredServices, 0, 6),
            'reviews'          => $reviews,
        ], 'public');
    }

    public function services(): void
    {
        $categoryId = isset($_GET['category']) && ctype_digit((string) $_GET['category'])
            ? (int) $_GET['category']
            : null;

        $categories = Service::getAllCategories();
        $services = Service::getAllWithCategories(true, $categoryId);

        View::render('public/services', [
            'pageTitle'        => 'Maintenance Services Catalog — HomeCare',
            'categories'       => $categories,
            'services'         => $services,
            'selectedCategory' => $categoryId,
        ], 'public');
    }

    public function about(): void
    {
        View::render('public/about', [
            'pageTitle' => 'About HomeCare',
        ], 'public');
    }

    public function contact(): void
    {
        View::render('public/contact', [
            'pageTitle' => 'Contact Us — HomeCare',
            'errors'    => [],
            'old'       => [],
        ], 'public');
    }

    public function submitContact(): void
    {
        $v = new Validator($_POST);
        $v->required('name', 'Full name')->minLength('name', 2, 'Full name')
          ->required('email', 'Email')->email('email')
          ->required('subject', 'Subject')->minLength('subject', 3, 'Subject')
          ->required('message', 'Message')->minLength('message', 10, 'Message');

        if (!$v->passes()) {
            View::render('public/contact', [
                'pageTitle' => 'Contact Us — HomeCare',
                'errors'    => $v->errors(),
                'old'       => $_POST,
            ], 'public');
            return;
        }

        set_flash('success', 'Thank you! Your inquiry has been received. Our coordination desk will respond within 1 business day.');
        redirect('contact');
    }
}
