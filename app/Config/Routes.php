<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Dashboard::index', ['filter' => 'auth']);
$routes->get('dashboard', 'Dashboard::index', ['filter' => 'auth']);
$routes->get('docs', 'Docs::index');

$routes->get('login', 'Login::index');
$routes->post('login', 'Login::attempt');
$routes->get('login/code', 'Login::code');
$routes->post('login/code', 'Login::confirmCode');
$routes->get('login/block', 'Login::block');
$routes->post('logout', 'Login::logout');
