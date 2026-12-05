<?php

namespace App\Documentation\Schemas;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'User',
    type: 'object',
    required: ['name', 'email', 'password'],
    properties: [
        new OA\Property(
            property: 'email',
            type: 'string',
            format: 'email',
            example: 'example@email.com'
        ),

        new OA\Property(
            property: 'password',
            type: 'string',
            format: 'password',
            example: 'password123'
        ),

        new OA\Property(
            property: 'device_name',
            type: 'string',
            example: 'HP ENVY DV7'
        )
    ],
    additionalProperties: false
)]
class User {}


#[OA\Schema(
    schema: 'UserLoginRequest',
    type: 'object',
    required: ['email', 'password'],
    properties: [
        new OA\Property(
            property: 'email',
            type: 'string',
            format: 'email',
            example: 'example@email.com'
        ),

        new OA\Property(
            property: 'password',
            type: 'string',
            format: 'password',
            example: 'password123'
        ),

        new OA\Property(
            property: 'device_name',
            type: 'string',
            example: 'HP ENVY DV7'
        )
    ],
    additionalProperties: false
)]
class UserLoginRequest {}


#[OA\Schema(
    schema: 'UserLogoutRequest',
    type: 'object',
    required: [],
    properties: [],
    additionalProperties: false
)]
class UserLogoutRequest {}


#[OA\Schema(
    schema: 'UserLogoutAllRequest',
    type: 'object',
    required: [],
    properties: [],
    additionalProperties: false
)]
class UserLogoutAllRequest {}


#[OA\Schema(
    schema: 'UserMeRequest',
    type: 'object',
    required: [],
    properties: [],
    additionalProperties: false
)]
class UserMeRequest {}


#[OA\Schema(
    schema: 'UserUpdateRequest',
    type: 'object',
    required: ['name', 'email'],
    properties: [

        new OA\Property(
            property: 'name',
            type: 'string',
            example: 'Ikenna'
        ),
        new OA\Property(
            property: 'email',
            type: 'string',
            format: 'email',
            example: 'example@email.com'
        )
    ],
    additionalProperties: false
)]
class UserUpdateRequest {}


#[OA\Schema(
    schema: 'UserChangePasswordRequest',
    type: 'object',
    required: ['name', 'email'],
    properties: [

        new OA\Property(
            property: 'current_password',
            type: 'string',
            format: 'password',
            example: 'password123'
        ),
        new OA\Property(
            property: 'password',
            type: 'string',
            format: 'password',
            example: 'password123'
        ),

        new OA\Property(
            property: 'password_confirmation',
            type: 'string',
            format: 'password',
            example: 'password123'
        )
    ],
    additionalProperties: false
)]
class UserChangePasswordRequest {}


#[OA\Schema(
    schema: 'UserForgotPasswordRequest',
    type: 'object',
    required: ['email'],
    properties: [
        
        new OA\Property(
            property: 'email',
            type: 'string',
            format: 'email',
            example: 'example@email.com'
        )
    ],
    additionalProperties: false
)]
class UserForgotPasswordRequest {}


#[OA\Schema(
    schema: 'UserResetPasswordRequest',
    type: 'object',
    required: ['email', 'token', 'password', 'password_confirmation'],
    properties: [
        
        new OA\Property(
            property: 'email',
            type: 'string',
            format: 'email',
            example: 'example@email.com'
        ),

        new OA\Property(
            property: 'token',
            type: 'string',
            example: 'TOKEN_FROM_EMAIL'
        ),

        new OA\Property(
            property: 'password',
            type: 'string',
            format: 'password',
            example: 'password123'
        ),

        new OA\Property(
            property: 'password_confirmation',
            type: 'string',
            format: 'password',
            example: 'password123'
        )
    ],
    additionalProperties: false
)]
class UserResetPasswordRequest {}
