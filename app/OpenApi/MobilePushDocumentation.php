<?php

namespace App\OpenApi;

use OpenApi\Annotations as OA;

class MobilePushDocumentation
{
    /**
     * @OA\Put(path="/api/v1/mobile-push/device", tags={"Mobile Notifications"}, summary="Register or refresh this user's opted-in Android installation", security={{"sanctum":{}}},
     * @OA\RequestBody(required=true, @OA\JsonContent(required={"installation_id","token","enabled"},
     * @OA\Property(property="installation_id", type="string", format="uuid"), @OA\Property(property="token", type="string", writeOnly=true),
     * @OA\Property(property="enabled", type="boolean"), @OA\Property(property="app_version", type="string", example="0.1.2"))),
     * @OA\Response(response=200, description="Preference saved; token is never returned"), @OA\Response(response=401, description="Authentication required"), @OA\Response(response=422, description="Invalid device data"))
     */
    public function register() {}

    /**
     * @OA\Delete(path="/api/v1/mobile-push/device/{installation}", tags={"Mobile Notifications"}, summary="Disable this user's installation", security={{"sanctum":{}}},
     * @OA\Parameter(name="installation", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     * @OA\Response(response=200, description="Disabled"), @OA\Response(response=401, description="Authentication required"))
     */
    public function disable() {}

    /**
     * @OA\Get(path="/api/v1/admin/mobile-notifications", tags={"Mobile Notifications"}, summary="Admin-only paginated broadcast history, counters and eligible device count", security={{"sanctum":{}}},
     * @OA\Parameter(name="page", in="query", @OA\Schema(type="integer", minimum=1)),
     * @OA\Response(response=200, description="Campaign counts indicate Firebase acceptance, not confirmed display"), @OA\Response(response=403, description="Admin required"))
     */
    public function index() {}

    /**
     * @OA\Post(path="/api/v1/admin/mobile-notifications", tags={"Mobile Notifications"}, summary="Admin-only enqueue an announcement to opted-in installations", security={{"sanctum":{}}},
     * @OA\RequestBody(required=true, @OA\JsonContent(required={"title","body"}, @OA\Property(property="title", type="string", maxLength=120), @OA\Property(property="body", type="string", maxLength=1000))),
     * @OA\Response(response=202, description="Queued for the server scheduler"), @OA\Response(response=403, description="Admin required"), @OA\Response(response=422, description="Invalid content"), @OA\Response(response=503, description="Firebase not configured"))
     */
    public function store() {}

    /**
     * @OA\Post(path="/api/v1/admin/mobile-notifications/{campaign}/cancel", tags={"Mobile Notifications"}, summary="Admin-only cancel remaining sends; already accepted notifications cannot be recalled", security={{"sanctum":{}}},
     * @OA\Parameter(name="campaign", in="path", required=true, @OA\Schema(type="integer")),
     * @OA\Response(response=200, description="Remaining delivery cancelled"), @OA\Response(response=403, description="Admin required"))
     */
    public function cancel() {}
}
