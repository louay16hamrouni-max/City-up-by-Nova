<?php
declare(strict_types=1);

$GET_POST = ['GET', 'POST'];

return [
    'home'            => [HomeController::class,          'index',       'public', ['GET']],
    'modules'         => [ModuleController::class,        'index',       'public', ['GET']],
    'reviews'         => [ReviewController::class,        'index',       'public', ['GET']],

    'register'        => [AuthController::class,          'register',    'public', $GET_POST],
    'login'           => [AuthController::class,          'login',       'public', $GET_POST],
    'logout'          => [AuthController::class,          'logout',      'public', ['POST']],
    'forgot-password' => [PasswordResetController::class, 'forgot',      'public', $GET_POST],
    'reset-password'  => [PasswordResetController::class, 'reset',       'public', $GET_POST],

    'account'         => [AuthController::class,          'account',     'auth',   ['GET']],
    'profile'         => [UserController::class,          'profile',     'auth',   $GET_POST],
    'account-delete'  => [UserController::class,          'deleteAccount', 'auth', ['POST']],
    'preferences'     => [UserController::class,          'preferences', 'auth',   $GET_POST],
    'favorites'       => [UserController::class,          'favorites',   'auth',   $GET_POST],
    'favorite-edit'   => [UserController::class,          'favoriteEdit', 'auth',  $GET_POST],
    'suggestions'     => [UserController::class,          'suggestions', 'auth',   ['GET']],
    'review-save'     => [ReviewController::class,        'save',        'auth',   ['POST']],
    'review-delete'   => [ReviewController::class,        'remove',      'auth',   ['POST']],
    'review-report'   => [ReviewController::class,        'report',      'auth',   ['POST']],
    'review-vote'     => [ReviewController::class,        'vote',        'auth',   ['POST']],

    'dashboard'       => [HomeController::class,          'dashboard',   ['admin', 'moderator'], ['GET']],
    'users-count'     => [HomeController::class,          'usersCount',  ['admin', 'moderator'], ['GET']],
    'moderation'      => [ReviewAdminController::class,   'index',       ['admin', 'moderator'], ['GET']],
    'review-moderate' => [ReviewAdminController::class,   'moderate',    ['admin', 'moderator'], ['POST']],
    'review-reply'    => [ReviewAdminController::class,   'reply',       ['admin', 'moderator'], ['POST']],
    'target-add'      => [ReviewAdminController::class,   'targetAdd',   ['admin', 'moderator'], ['POST']],
    'target-edit'     => [ReviewAdminController::class,   'targetEdit',  ['admin', 'moderator'], $GET_POST],

    'target-delete'   => [ReviewAdminController::class,   'targetDelete', ['admin'], ['POST']],
    'users-admin'     => [UserAdminController::class,     'index',       ['admin'], ['GET']],
    'user-show'       => [UserAdminController::class,     'show',        ['admin'], ['GET']],
    'user-create'     => [UserAdminController::class,     'create',      ['admin'], $GET_POST],
    'user-edit'       => [UserAdminController::class,     'edit',        ['admin'], $GET_POST],
    'user-delete'     => [UserAdminController::class,     'delete',      ['admin'], ['POST']],
    'user-status'     => [UserAdminController::class,     'toggleStatus', ['admin'], ['POST']],
    'audit-log'       => [UserAdminController::class,     'audit',       ['admin'], ['GET']],
];
