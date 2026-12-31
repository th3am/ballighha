<?php

namespace App\OpenApi;

use OpenApi\Annotations as OA;

/**
 * @OA\Schema(
 *     schema="ReligiousSource",
 *     type="object",
 *     @OA\Property(property="id", type="integer"),
 *     @OA\Property(property="kind", type="string", enum={"hadith","quran"}),
 *     @OA\Property(property="provider", type="string"),
 *     @OA\Property(property="source_id", type="string"),
 *     @OA\Property(property="title", type="string"),
 *     @OA\Property(property="text", type="string", description="Reviewed original text, independent from rendered images"),
 *     @OA\Property(property="grade", type="string", nullable=true),
 *     @OA\Property(property="attribution", type="string", nullable=true),
 *     @OA\Property(property="reference", type="string", nullable=true),
 *     @OA\Property(property="source_url", type="string", format="uri"),
 *     @OA\Property(property="details", type="object", nullable=true),
 *     @OA\Property(property="reviewed_by", type="integer", nullable=true),
 *     @OA\Property(property="reviewed_at", type="string", format="date-time"),
 *     @OA\Property(property="renderings_count", type="integer")
 * )
 *
 * @OA\Get(path="/api/v1/quran-source/surahs", tags={"Religious Content"}, summary="List Quran surahs (admin only)", security={{"sanctum":{}}}, @OA\Response(response=200, description="Surahs", @OA\JsonContent(@OA\Property(property="surahs", type="array", @OA\Items(type="object")))), @OA\Response(response=403, description="Admin only"))
 * @OA\Get(path="/api/v1/quran-source/ayah/{surah}/{ayah}", tags={"Religious Content"}, summary="Read one Uthmani Quran verse from Al Quran Cloud (admin only)", security={{"sanctum":{}}}, @OA\Parameter(name="surah", in="path", required=true, @OA\Schema(type="integer", minimum=1, maximum=114)), @OA\Parameter(name="ayah", in="path", required=true, @OA\Schema(type="integer", minimum=1)), @OA\Response(response=200, description="Verse with source reference"), @OA\Response(response=502, description="Source unavailable or invalid"))
 * @OA\Get(path="/api/v1/quran-source/range/{surah}/{start}/{end}", tags={"Religious Content"}, summary="Read a consecutive Quran verse range (admin only)", description="Returns up to 20 exact verses from one surah, with their verse numbers and a combined preview text.", security={{"sanctum":{}}}, @OA\Parameter(name="surah", in="path", required=true, @OA\Schema(type="integer", minimum=1, maximum=114)), @OA\Parameter(name="start", in="path", required=true, @OA\Schema(type="integer", minimum=1)), @OA\Parameter(name="end", in="path", required=true, @OA\Schema(type="integer", minimum=1)), @OA\Response(response=200, description="Verse range and source reference"), @OA\Response(response=422, description="Invalid range"))
 * @OA\Get(path="/api/v1/religious-sources", tags={"Religious Content"}, summary="List reviewed originals (admin only)", security={{"sanctum":{}}}, @OA\Parameter(name="kind", in="query", required=false, @OA\Schema(type="string", enum={"hadith","quran"})), @OA\Parameter(name="page", in="query", required=false, @OA\Schema(type="integer")), @OA\Response(response=200, description="Paginated reviewed originals"))
 * @OA\Get(path="/api/v1/religious-sources/lookup", tags={"Religious Content"}, summary="Check if a hadith or exact Quran range is already saved (admin only)", description="Returns the reviewed source, total saved content count, and up to eight latest image or text previews. Exact source IDs are matched; overlapping Quran ranges are not considered duplicates.", security={{"sanctum":{}}}, @OA\Parameter(name="kind", in="query", required=true, @OA\Schema(type="string", enum={"hadith","quran"})), @OA\Parameter(name="source_id", in="query", required=true, @OA\Schema(type="string")), @OA\Response(response=200, description="Duplicate check", @OA\JsonContent(@OA\Property(property="exists", type="boolean"), @OA\Property(property="source", ref="#/components/schemas/ReligiousSource"), @OA\Property(property="renderings", type="array", @OA\Items(type="object")))), @OA\Response(response=403, description="Admin only"))
 * @OA\Post(path="/api/v1/religious-sources", tags={"Religious Content"}, summary="Verify and save a reviewed hadith or Quran range (admin only)", description="The server refetches the exact original from HadeethEnc or Al Quran Cloud. Quran source_id accepts surah:start or surah:start-end, for example 1:1-3. Hadith must have grade exactly صحيح. Existing saved originals are returned without replacing the reviewed text.", security={{"sanctum":{}}}, @OA\RequestBody(required=true, @OA\JsonContent(required={"kind","source_id","reviewed"}, @OA\Property(property="kind", type="string", enum={"hadith","quran"}), @OA\Property(property="source_id", type="string", example="1:1-3"), @OA\Property(property="reviewed", type="boolean", example=true))), @OA\Response(response=201, description="Original saved", @OA\JsonContent(@OA\Property(property="source", ref="#/components/schemas/ReligiousSource"))), @OA\Response(response=422, description="Not reviewed, invalid ID, or non-Sahih hadith"))
 * @OA\Get(path="/api/v1/religious-sources/{id}", tags={"Religious Content"}, summary="Get a saved original for redesign without fetching upstream (admin only)", security={{"sanctum":{}}}, @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")), @OA\Response(response=200, description="Saved original", @OA\JsonContent(@OA\Property(property="source", ref="#/components/schemas/ReligiousSource"))))
 */
class ReligiousSourceDocumentation
{
}
