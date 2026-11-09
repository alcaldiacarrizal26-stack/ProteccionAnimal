<?php

namespace Tests\Feature;

use Tests\TestCase;

class PortalAuthorizationTest extends TestCase
{
    public function test_guest_is_redirected_from_admin_portal_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
    }

    public function test_guest_is_redirected_from_director_portal_to_login(): void
    {
        $this->get('/director')->assertRedirect(route('login'));
    }

    public function test_guest_is_redirected_from_citizen_portal_to_login(): void
    {
        $this->get('/ciudadano/panel')->assertRedirect(route('login'));
    }

    public function test_protected_portals_validate_the_session_password_hash(): void
    {
        $router = app('router');

        foreach (['ciudadano.panel', 'director.panel', 'admin.panel'] as $name) {
            $route = $router->getRoutes()->getByName($name);

            $this->assertNotNull($route, "No está registrada la ruta {$name}.");
            $this->assertContains('auth.session', $route->gatherMiddleware());
        }
    }

    public function test_google_oauth_routes_are_registered_and_throttled(): void
    {
        $router = app('router');
        $redirect = $router->getRoutes()->getByName('google.redirect');
        $callback = $router->getRoutes()->getByName('google.callback');

        $this->assertNotNull($redirect, 'No está registrada la ruta google.redirect.');
        $this->assertNotNull($callback, 'No está registrada la ruta google.callback.');
        $this->assertContains('throttle:10,1', $redirect->gatherMiddleware());
        $this->assertContains('throttle:10,1', $callback->gatherMiddleware());
    }
}
