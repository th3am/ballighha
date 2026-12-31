<?php

namespace App\OpenApi;

use OpenApi\Annotations as OA;

/**
 * @OA\Get(
 *     path="/api/v1/hadith-source/search",
 *     tags={"Religious Content"},
 *     summary="Search Arabic hadiths in HadeethEnc (admin only)",
 *     description="Returns up to 30 search matches. Open a result to inspect its grade before creating a status image. HadeethEnc.com must be credited on saved images.",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="phrase", in="query", required=true, @OA\Schema(type="string", minLength=3, maxLength=120)),
 *     @OA\Response(response=200, description="Search matches", @OA\JsonContent(
 *         @OA\Property(property="hadiths", type="array", @OA\Items(type="object",
 *             @OA\Property(property="id", type="string"),
 *             @OA\Property(property="title", type="string"),
 *             @OA\Property(property="text", type="string")
 *         ))
 *     )),
 *     @OA\Response(response=403, description="Admin only"),
 *     @OA\Response(response=502, description="Source unavailable")
 * )
 *
 * @OA\Get(
 *     path="/api/v1/hadith-source/{id}",
 *     tags={"Religious Content"},
 *     summary="Get a full Arabic hadith and its authenticity grade (admin only)",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", pattern="^[0-9]+$")),
 *     @OA\Response(response=200, description="Full hadith", @OA\JsonContent(
 *         @OA\Property(property="hadith", type="object",
 *             @OA\Property(property="id", type="string"),
 *             @OA\Property(property="title", type="string"),
 *             @OA\Property(property="text", type="string"),
 *             @OA\Property(property="grade", type="string"),
 *             @OA\Property(property="attribution", type="string"),
 *             @OA\Property(property="reference", type="string"),
 *             @OA\Property(property="source_url", type="string", format="uri")
 *         )
 *     )),
 *     @OA\Response(response=403, description="Admin only"),
 *     @OA\Response(response=404, description="Hadith not found"),
 *     @OA\Response(response=502, description="Source unavailable")
 * )
 */
class HadithSourceDocumentation
{
}
