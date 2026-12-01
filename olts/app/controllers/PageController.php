<?php
declare(strict_types=1);

// Public pages that need no database.
final class PageController
{
    public function home(): void
    {
        View::render('pages/landing', ['title' => 'Track every shipment']);
    }

    public function forgotPassword(): void
    {
        Auth::redirectIfLoggedIn();   // a logged-in user does not need this page
        View::render('pages/forgot_password', ['title' => 'Forgot your password?']);
    }
}