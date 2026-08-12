<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    title: 'Product Inventory Management System API',
    description: 'Swagger documentation for the Product Inventory Management System REST API'
)]
#[OA\Server(
    url: '/api',
    description: 'Local API server'
)]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Sanctum',
    description: 'Bearer token authentication'
)]
class InventoryApi
{
    #[OA\Post(
        path: '/register',
        tags: ['Authentication'],
        summary: 'Register a user',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'email', 'password', 'password_confirmation'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Jane Doe'),
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'jane@example.com'),
                    new OA\Property(property: 'password', type: 'string', example: 'password123'),
                    new OA\Property(property: 'password_confirmation', type: 'string', example: 'password123'),
                ],
                type: 'object'
            )
        ),
        responses: [
            new OA\Response(
                response: 201,
                description: 'User registered',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'user',
                                    type: 'object',
                                    properties: [
                                        new OA\Property(property: 'id', type: 'integer', example: 1),
                                        new OA\Property(property: 'name', type: 'string', example: 'Jane Doe'),
                                        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'jane@example.com'),
                                    ]
                                ),
                                new OA\Property(property: 'token', type: 'string', example: 'plain-text-sanctum-token'),
                            ]
                        ),
                    ]
                )
            )
        ]
    )]
    public function register(): void
    {
    }

    #[OA\Post(
        path: '/login',
        tags: ['Authentication'],
        summary: 'Login and receive a Sanctum token',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'jane@example.com'),
                    new OA\Property(property: 'password', type: 'string', example: 'password123'),
                ],
                type: 'object'
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Authenticated',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'data',
                            type: 'object',
                            properties: [
                                new OA\Property(
                                    property: 'user',
                                    type: 'object',
                                    properties: [
                                        new OA\Property(property: 'id', type: 'integer', example: 1),
                                        new OA\Property(property: 'name', type: 'string', example: 'Jane Doe'),
                                        new OA\Property(property: 'email', type: 'string', format: 'email', example: 'jane@example.com'),
                                    ]
                                ),
                                new OA\Property(property: 'token', type: 'string', example: 'plain-text-sanctum-token'),
                            ]
                        ),
                    ]
                )
            )
        ]
    )]
    public function login(): void
    {
    }

    #[OA\Post(
        path: '/logout',
        tags: ['Authentication'],
        summary: 'Revoke the current access token',
        security: [['sanctum' => []]],
        responses: [
            new OA\Response(response: 204, description: 'No content'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ]
    )]
    public function logout(): void
    {
    }

    #[OA\Get(
        path: '/products',
        tags: ['Products'],
        summary: 'List products',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'category_id', in: 'query', required: false, schema: new OA\Schema(type: 'integer'), example: 1),
            new OA\Parameter(name: 'min_price', in: 'query', required: false, schema: new OA\Schema(type: 'number', format: 'float'), example: 10),
            new OA\Parameter(name: 'max_price', in: 'query', required: false, schema: new OA\Schema(type: 'number', format: 'float'), example: 50),
            new OA\Parameter(name: 'stock_level', in: 'query', required: false, schema: new OA\Schema(type: 'string', enum: ['in_stock', 'out_of_stock', 'low_stock']), example: 'in_stock'),
            new OA\Parameter(name: 'size', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 100), example: 15),
            new OA\Parameter(name: 'page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 0), example: 0),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Product list'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
        ]
    )]
    public function productsIndex(): void
    {
    }

    #[OA\Post(
        path: '/products',
        tags: ['Products'],
        summary: 'Create a product',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['category_id', 'name', 'sku', 'price', 'stock_quantity', 'status'],
                properties: [
                    new OA\Property(property: 'category_id', type: 'integer', example: 1),
                    new OA\Property(property: 'name', type: 'string', example: 'Mechanical Keyboard'),
                    new OA\Property(property: 'sku', type: 'string', example: 'kb-001'),
                    new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Wireless mechanical keyboard'),
                    new OA\Property(property: 'price', type: 'number', format: 'float', example: 299.9),
                    new OA\Property(property: 'stock_quantity', type: 'integer', example: 50),
                    new OA\Property(property: 'status', type: 'string', enum: ['active', 'inactive'], example: 'active'),
                    new OA\Property(
                        property: 'supplier_ids',
                        type: 'array',
                        items: new OA\Items(type: 'integer'),
                        example: [1, 2]
                    ),
                ],
                type: 'object'
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Product created'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function productsStore(): void
    {
    }

    #[OA\Get(
        path: '/products/{product}',
        tags: ['Products'],
        summary: 'Show a product',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'product', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Product details'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Not found'),
        ]
    )]
    public function productsShow(): void
    {
    }

    #[OA\Patch(
        path: '/products/{product}',
        tags: ['Products'],
        summary: 'Update a product',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'product', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                type: 'object',
                properties: [
                    new OA\Property(property: 'category_id', type: 'integer', example: 1),
                    new OA\Property(property: 'name', type: 'string', example: 'Mechanical Keyboard'),
                    new OA\Property(property: 'sku', type: 'string', example: 'kb-001'),
                    new OA\Property(property: 'description', type: 'string', nullable: true, example: 'Wireless mechanical keyboard'),
                    new OA\Property(property: 'price', type: 'number', format: 'float', example: 299.9),
                    new OA\Property(property: 'stock_quantity', type: 'integer', example: 50),
                    new OA\Property(property: 'status', type: 'string', enum: ['active', 'inactive'], example: 'active'),
                    new OA\Property(
                        property: 'supplier_ids',
                        type: 'array',
                        items: new OA\Items(type: 'integer'),
                        example: [1, 2]
                    ),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Product updated'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Not found'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function productsUpdate(): void
    {
    }

    #[OA\Delete(
        path: '/products/{product}',
        tags: ['Products'],
        summary: 'Delete a product',
        security: [['sanctum' => []]],
        parameters: [
            new OA\Parameter(name: 'product', in: 'path', required: true, schema: new OA\Schema(type: 'integer'), example: 1),
        ],
        responses: [
            new OA\Response(response: 204, description: 'No content'),
            new OA\Response(response: 401, description: 'Unauthenticated'),
            new OA\Response(response: 404, description: 'Not found'),
        ]
    )]
    public function productsDestroy(): void
    {
    }
}
