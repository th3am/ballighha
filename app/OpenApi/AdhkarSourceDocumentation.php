<?php

namespace App\OpenApi;

use OpenApi\Annotations as OA;

/**
 * @OA\Get(
 *     path="/api/v1/adhkar-source/categories",
 *     tags={"Religious Content"},
 *     summary="List external adhkar categories (admin only)",
 *     description="Data is from the CC0 open-azkar dataset. Entries require manual religious source review before publishing.",
 *     security={{"sanctum":{}}},
 *     @OA\Response(response=200, description="Categories", @OA\JsonContent(
 *         @OA\Property(property="categories", type="array", @OA\Items(type="object",
 *             @OA\Property(property="name", type="string"),
 *             @OA\Property(property="count", type="integer")
 *         ))
 *     )),
 *     @OA\Response(response=403, description="Admin only"),
 *     @OA\Response(response=502, description="Source unavailable")
 * )
 *
 * @OA\Get(
 *     path="/api/v1/adhkar-source/items",
 *     tags={"Religious Content"},
 *     summary="List adhkar from one external category (admin only)",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="category", in="query", required=true, @OA\Schema(type="string", maxLength=120)),
 *     @OA\Response(response=200, description="Adhkar", @OA\JsonContent(
 *         @OA\Property(property="category", type="string"),
 *         @OA\Property(property="source_url", type="string", format="uri"),
 *         @OA\Property(property="items", type="array", @OA\Items(type="object",
 *             @OA\Property(property="id", type="string"),
 *             @OA\Property(property="text", type="string"),
 *             @OA\Property(property="counter", type="integer")
 *         ))
 *     )),
 *     @OA\Response(response=403, description="Admin only"),
 *     @OA\Response(response=404, description="Category not found"),
 *     @OA\Response(response=502, description="Source unavailable")
 * )
 */
class AdhkarSourceDocumentation
{
}
