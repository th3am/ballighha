<?php

namespace App\OpenApi;

use OpenApi\Annotations as OA;

/**
 * @OA\Info(
 *     title="WhaStatus Laravel API",
 *     version="1.0.0",
 *     description="Token-authenticated Laravel API for user accounts and WhatsApp session management."
 * )
 *
 * @OA\Server(
 *     url="/",
 *     description="Current host"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="sanctum",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="Sanctum token",
 *     description="Paste only the token value or use: Bearer YOUR_TOKEN"
 * )
 *
 * @OA\Schema(
 *     schema="User",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Ahmed"),
 *     @OA\Property(property="email", type="string", format="email", example="ahmed@example.com"),
 *     @OA\Property(property="timezone", type="string", nullable=true, example="Africa/Cairo"),
 *     @OA\Property(property="role", type="string", enum={"user","admin"}, example="user"),
 *     @OA\Property(property="is_admin", type="boolean", example=false),
 *     @OA\Property(property="created_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="updated_at", type="string", format="date-time", nullable=true)
 * )
 *
 * @OA\Schema(
 *     schema="AuthResponse",
 *     type="object",
 *     @OA\Property(property="user", ref="#/components/schemas/User"),
 *     @OA\Property(property="token", type="string", example="1|plain-text-sanctum-token"),
 *     @OA\Property(property="token_type", type="string", example="Bearer")
 * )
 *
 * @OA\Schema(
 *     schema="WhatsappSession",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="user_id", type="integer", example=1),
 *     @OA\Property(property="gateway_session_id", type="string", example="u1-201234567890"),
 *     @OA\Property(property="whatsapp_number", type="string", example="201234567890"),
 *     @OA\Property(property="name", type="string", example="201234567890"),
 *     @OA\Property(property="status", type="string", example="ready"),
 *     @OA\Property(property="phone", type="string", nullable=true, example="201234567890"),
 *     @OA\Property(property="push_name", type="string", nullable=true, example="Ahmed"),
 *     @OA\Property(property="connected_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="last_active_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="last_error", type="string", nullable=true),
 *     @OA\Property(property="created_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="updated_at", type="string", format="date-time", nullable=true)
 * )
 *
 * @OA\Schema(
 *     schema="GatewaySession",
 *     type="object",
 *     @OA\Property(property="id", type="string", example="u1-201234567890"),
 *     @OA\Property(property="connection", type="string", example="open"),
 *     @OA\Property(property="registered", type="boolean", example=true),
 *     @OA\Property(property="hasQr", type="boolean", example=false)
 * )
 *
 * @OA\Schema(
 *     schema="StatusResult",
 *     type="object",
 *     @OA\Property(property="messageId", type="string", example="3EB0ABCDEF"),
 *     @OA\Property(property="key", type="object")
 * )
 *
 * @OA\Schema(
 *     schema="ErrorResponse",
 *     type="object",
 *     @OA\Property(property="message", type="string", example="Validation failed.")
 * )
 *
 * @OA\Post(
 *     path="/api/v1/auth/register",
 *     tags={"Auth"},
 *     summary="Register a user and return a Sanctum token",
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"name","email","password","password_confirmation"},
 *             @OA\Property(property="name", type="string", example="Ahmed"),
 *             @OA\Property(property="email", type="string", format="email", example="ahmed@example.com"),
 *             @OA\Property(property="password", type="string", format="password", minLength=8, example="password123"),
 *             @OA\Property(property="password_confirmation", type="string", format="password", example="password123"),
 *             @OA\Property(property="timezone", type="string", example="Africa/Cairo", description="IANA timezone detected by the browser or selected by the user")
 *         )
 *     ),
 *     @OA\Response(response=201, description="Registered", @OA\JsonContent(ref="#/components/schemas/AuthResponse")),
 *     @OA\Response(response=422, description="Validation error", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
 * )
 *
 * @OA\Post(
 *     path="/api/v1/auth/login",
 *     tags={"Auth"},
 *     summary="Login with email/password and return a Sanctum token",
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"email","password"},
 *             @OA\Property(property="email", type="string", format="email", example="ahmed@example.com"),
 *             @OA\Property(property="password", type="string", format="password", example="password123")
 *         )
 *     ),
 *     @OA\Response(response=200, description="Logged in", @OA\JsonContent(ref="#/components/schemas/AuthResponse")),
 *     @OA\Response(response=422, description="Invalid credentials", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
 * )
 *
 * @OA\Get(
 *     path="/api/v1/auth/me",
 *     tags={"Auth"},
 *     summary="Get the authenticated user",
 *     security={{"sanctum":{}}},
 *     @OA\Response(response=200, description="Current user", @OA\JsonContent(@OA\Property(property="user", ref="#/components/schemas/User"))),
 *     @OA\Response(response=401, description="Unauthenticated")
 * )
 *
 * @OA\Patch(
 *     path="/api/v1/auth/timezone",
 *     tags={"Auth"},
 *     summary="Update the account timezone for future schedules",
 *     security={{"sanctum":{}}},
 *     @OA\RequestBody(required=true, @OA\JsonContent(
 *         required={"timezone"},
 *         @OA\Property(property="timezone", type="string", example="Africa/Cairo")
 *     )),
 *     @OA\Response(response=200, description="Updated user", @OA\JsonContent(@OA\Property(property="user", ref="#/components/schemas/User"))),
 *     @OA\Response(response=422, description="Invalid timezone")
 * )
 *
 * @OA\Patch(
 *     path="/api/v1/auth/password",
 *     tags={"Auth"},
 *     summary="Change password and revoke all access tokens",
 *     security={{"sanctum":{}}},
 *     @OA\RequestBody(required=true, @OA\JsonContent(
 *         required={"current_password","password","password_confirmation"},
 *         @OA\Property(property="current_password", type="string", format="password"),
 *         @OA\Property(property="password", type="string", format="password", minLength=8),
 *         @OA\Property(property="password_confirmation", type="string", format="password")
 *     )),
 *     @OA\Response(response=200, description="Password changed; sign in again on every device"),
 *     @OA\Response(response=422, description="Validation failed or current password incorrect")
 * )
 *
 * @OA\Post(
 *     path="/api/v1/auth/logout",
 *     tags={"Auth"},
 *     summary="Delete the current access token",
 *     security={{"sanctum":{}}},
 *     @OA\Response(response=200, description="Logged out", @OA\JsonContent(@OA\Property(property="message", type="string", example="Logged out successfully."))),
 *     @OA\Response(response=401, description="Unauthenticated")
 * )
 *
 * @OA\Get(
 *     path="/api/v1/whatsapp-sessions",
 *     tags={"WhatsApp Sessions"},
 *     summary="List the authenticated user's WhatsApp sessions",
 *     security={{"sanctum":{}}},
 *     @OA\Response(
 *         response=200,
 *         description="Session list",
 *         @OA\JsonContent(@OA\Property(property="sessions", type="array", @OA\Items(ref="#/components/schemas/WhatsappSession")))
 *     ),
 *     @OA\Response(response=401, description="Unauthenticated")
 * )
 *
 * @OA\Post(
 *     path="/api/v1/whatsapp-sessions",
 *     tags={"WhatsApp Sessions"},
 *     summary="Create a WhatsApp session for a WhatsApp number",
 *     description="Each user can create up to three sessions by default. The gateway id is scoped to the user and number.",
 *     security={{"sanctum":{}}},
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"whatsapp_number"},
 *             @OA\Property(property="whatsapp_number", type="string", example="201234567890")
 *         )
 *     ),
 *     @OA\Response(
 *         response=201,
 *         description="Session created",
 *         @OA\JsonContent(
 *             @OA\Property(property="session", ref="#/components/schemas/WhatsappSession"),
 *             @OA\Property(property="gateway", ref="#/components/schemas/GatewaySession")
 *         )
 *     ),
 *     @OA\Response(response=401, description="Unauthenticated"),
 *     @OA\Response(response=422, description="Validation error or session limit reached", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
 *     @OA\Response(response=503, description="WhatsApp gateway unreachable", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
 * )
 *
 * @OA\Get(
 *     path="/api/v1/whatsapp-sessions/{id}",
 *     tags={"WhatsApp Sessions"},
 *     summary="Show and sync one owned WhatsApp session",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"), example=1),
 *     @OA\Response(response=200, description="Gateway session details", @OA\JsonContent(ref="#/components/schemas/GatewaySession")),
 *     @OA\Response(response=401, description="Unauthenticated"),
 *     @OA\Response(response=404, description="Session not found")
 * )
 *
 * @OA\Get(
 *     path="/api/v1/whatsapp-sessions/{id}/info",
 *     tags={"WhatsApp Sessions"},
 *     summary="Get the linked account's current profile information",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="Profile", @OA\JsonContent(
 *         @OA\Property(property="session", type="string"),
 *         @OA\Property(property="jid", type="string", nullable=true),
 *         @OA\Property(property="lid", type="string", nullable=true),
 *         @OA\Property(property="phoneNumber", type="string", nullable=true),
 *         @OA\Property(property="name", type="string", nullable=true),
 *         @OA\Property(property="profilePictureUrl", type="string", nullable=true),
 *         @OA\Property(property="profilePicturePreviewUrl", type="string", nullable=true),
 *         @OA\Property(property="about", type="string", nullable=true),
 *         @OA\Property(property="aboutSetAt", type="string", format="date-time", nullable=true)
 *     )),
 *     @OA\Response(response=404, description="Session not owned or not found"),
 *     @OA\Response(response=503, description="Session not connected")
 * )
 *
 * @OA\Get(
 *     path="/api/v1/whatsapp-sessions/{id}/statuses",
 *     tags={"Status"},
 *     summary="List current statuses published by this account",
 *     description="Includes statuses published from the phone and API, collected by the linked session during the last 24 hours.",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="Current statuses", @OA\JsonContent(
 *         @OA\Property(property="session", type="string"),
 *         @OA\Property(property="count", type="integer"),
 *         @OA\Property(property="statuses", type="array", @OA\Items(
 *             type="object",
 *             @OA\Property(property="id", type="string"),
 *             @OA\Property(property="timestamp", type="integer", description="Unix seconds"),
 *             @OA\Property(property="expiresAt", type="integer", description="Unix seconds"),
 *             @OA\Property(property="type", type="string"),
 *             @OA\Property(property="text", type="string", nullable=true),
 *             @OA\Property(property="caption", type="string", nullable=true),
 *             @OA\Property(property="source", type="string", enum={"api","sync"}),
 *             @OA\Property(property="fromMe", type="boolean")
 *         ))
 *     )),
 *     @OA\Response(response=404, description="Session not owned or not found")
 * )
 *
 * @OA\Get(
 *     path="/api/v1/whatsapp-sessions/{id}/statuses/all",
 *     tags={"Status"},
 *     summary="List all current statuses observed by this session",
 *     description="Includes this account's statuses and contact statuses captured by the linked session in the last 24 hours.",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="Current statuses", @OA\JsonContent(
 *         @OA\Property(property="session", type="string"),
 *         @OA\Property(property="count", type="integer"),
 *         @OA\Property(property="statuses", type="array", @OA\Items(type="object",
 *             @OA\Property(property="id", type="string"),
 *             @OA\Property(property="fromMe", type="boolean"),
 *             @OA\Property(property="sender", type="string", nullable=true),
 *             @OA\Property(property="senderName", type="string", nullable=true)
 *         ))
 *     )),
 *     @OA\Response(response=404, description="Session not owned or not found")
 * )
 *
 * @OA\Delete(
 *     path="/api/v1/whatsapp-sessions/{id}",
 *     tags={"WhatsApp Sessions"},
 *     summary="Delete an owned WhatsApp session and its credentials",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"), example=1),
 *     @OA\Response(response=200, description="Deleted"),
 *     @OA\Response(response=401, description="Unauthenticated"),
 *     @OA\Response(response=404, description="Session not found")
 * )
 *
 * @OA\Post(
 *     path="/api/v1/whatsapp-sessions/{id}/start",
 *     tags={"WhatsApp Sessions"},
 *     summary="Connect or recreate a WhatsApp session",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"), example=1),
 *     @OA\Response(response=200, description="Started", @OA\JsonContent(ref="#/components/schemas/GatewaySession")),
 *     @OA\Response(response=201, description="Started", @OA\JsonContent(ref="#/components/schemas/GatewaySession")),
 *     @OA\Response(response=401, description="Unauthenticated")
 * )
 *
 * @OA\Post(
 *     path="/api/v1/whatsapp-sessions/{id}/stop",
 *     tags={"WhatsApp Sessions"},
 *     summary="Unavailable with the current gateway; use logout",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"), example=1),
 *     @OA\Response(response=409, description="Use logout"),
 *     @OA\Response(response=401, description="Unauthenticated")
 * )
 *
 * @OA\Post(
 *     path="/api/v1/whatsapp-sessions/{id}/kill",
 *     tags={"WhatsApp Sessions"},
 *     summary="Unavailable with the current gateway; use logout",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"), example=1),
 *     @OA\Response(response=409, description="Use logout"),
 *     @OA\Response(response=401, description="Unauthenticated")
 * )
 *
 * @OA\Post(
 *     path="/api/v1/whatsapp-sessions/{id}/logout",
 *     tags={"WhatsApp Sessions"},
 *     summary="Unlink WhatsApp while keeping the local session record",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"), example=1),
 *     @OA\Response(response=200, description="Logged out/deleted"),
 *     @OA\Response(response=401, description="Unauthenticated")
 * )
 *
 * @OA\Get(
 *     path="/api/v1/whatsapp-sessions/{id}/qr",
 *     tags={"WhatsApp Linking"},
 *     summary="Get QR code for linking a WhatsApp session",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"), example=1),
 *     @OA\Response(response=200, description="QR code ready", @OA\JsonContent(@OA\Property(property="qr", type="string"), @OA\Property(property="qrDataUrl", type="string", example="data:image/png;base64,..."))),
 *     @OA\Response(response=202, description="QR not ready yet", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
 *     @OA\Response(response=409, description="Already linked", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
 *     @OA\Response(response=401, description="Unauthenticated")
 * )
 *
 * @OA\Post(
 *     path="/api/v1/whatsapp-sessions/{id}/pairing-code",
 *     tags={"WhatsApp Linking"},
 *     summary="Generate a WhatsApp pairing code",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"), example=1),
 *     @OA\RequestBody(
 *         required=false,
 *         @OA\JsonContent(
 *             @OA\Property(property="phoneNumber", type="string", example="201234567890"),
 *             @OA\Property(property="phone_number", type="string", example="201234567890")
 *         )
 *     ),
 *     @OA\Response(response=200, description="Pairing code generated", @OA\JsonContent(@OA\Property(property="code", type="string", example="ABCD1234"))),
 *     @OA\Response(response=400, description="Session not ready for pairing"),
 *     @OA\Response(response=401, description="Unauthenticated")
 * )
 *
 * @OA\Post(
 *     path="/api/v1/whatsapp-sessions/{id}/status/send-text",
 *     tags={"Status"},
 *     summary="Post a text WhatsApp status",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"), example=1),
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"text"},
 *             @OA\Property(property="text", type="string", example="Subhan Allah"),
 *             @OA\Property(property="backgroundColor", type="string", example="#111827"),
 *             @OA\Property(property="font", type="integer", example=1)
 *         )
 *     ),
 *     @OA\Response(response=201, description="Status posted", @OA\JsonContent(ref="#/components/schemas/StatusResult")),
 *     @OA\Response(response=401, description="Unauthenticated")
 * )
 *
 * @OA\Post(
 *     path="/api/v1/whatsapp-sessions/{id}/status/send-image",
 *     tags={"Status"},
 *     summary="Post an image WhatsApp status",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"), example=1),
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"content_id"},
 *             @OA\Property(property="content_id", type="integer", example=10, description="ID of an uploaded image in the content library")
 *         )
 *     ),
 *     @OA\Response(response=201, description="Status posted", @OA\JsonContent(ref="#/components/schemas/StatusResult")),
 *     @OA\Response(response=401, description="Unauthenticated")
 * )
 *
 * @OA\Post(
 *     path="/api/v1/whatsapp-sessions/{id}/status/send-video",
 *     tags={"Status"},
 *     summary="Post a video WhatsApp status",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"), example=1),
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"content_id"},
 *             @OA\Property(property="content_id", type="integer", example=11, description="ID of an uploaded video in the content library")
 *         )
 *     ),
 *     @OA\Response(response=201, description="Status posted", @OA\JsonContent(ref="#/components/schemas/StatusResult")),
 *     @OA\Response(response=401, description="Unauthenticated")
 * )
 *
 * @OA\Post(
 *     path="/api/v1/whatsapp-sessions/{id}/status/send-voice",
 *     tags={"Status"},
 *     summary="Post an uploaded voice status",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\RequestBody(required=true, @OA\JsonContent(
 *         required={"content_id"},
 *         @OA\Property(property="content_id", type="integer", example=12, description="ID of an uploaded audio item in the content library"),
 *         @OA\Property(property="backgroundColor", type="string", example="#1B4332", description="Optional voice status background color; defaults to the saved content color")
 *     )),
 *     @OA\Response(response=201, description="Voice status posted", @OA\JsonContent(ref="#/components/schemas/StatusResult"))
 * )
 *
 * @OA\Get(
 *     path="/api/v1/whatsapp-sessions/{id}/status/stories",
 *     tags={"Status"},
 *     summary="Legacy alias for current account statuses",
 *     description="Returns the same response as GET /api/v1/whatsapp-sessions/{id}/statuses.",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"), example=1),
 *     @OA\Response(
 *         response=200,
 *         description="Story list",
 *         @OA\JsonContent(
 *             @OA\Property(
 *                 property="statuses",
 *                 type="array",
 *                 @OA\Items(
 *                     type="object",
 *                     @OA\Property(property="id", type="string", example="3EB0ABCDEF"),
 *                     @OA\Property(property="type", type="string", enum={"text","image","video"}, example="image"),
 *                     @OA\Property(property="timestamp", type="integer", example=1797370000),
 *                     @OA\Property(property="expiresAt", type="integer", example=1797456400)
 *                 )
 *             )
 *         )
 *     ),
 *     @OA\Response(response=401, description="Unauthenticated"),
 *     @OA\Response(response=404, description="Session not found")
 * )
 *
 * @OA\Delete(
 *     path="/api/v1/whatsapp-sessions/{id}/status/{status}",
 *     tags={"Status"},
 *     summary="Delete a current status published by this account (legacy alias)",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"), example=1),
 *     @OA\Parameter(name="status", in="path", required=true, @OA\Schema(type="string"), example="3EB0ABCDEF"),
 *     @OA\Response(response=200, description="Status deleted"),
 *     @OA\Response(response=400, description="Status belongs to a contact"),
 *     @OA\Response(response=404, description="Status not found"),
 *     @OA\Response(response=401, description="Unauthenticated")
 * )
 *
 * @OA\Delete(
 *     path="/api/v1/whatsapp-sessions/{id}/statuses/{status}",
 *     tags={"Status"},
 *     summary="Delete a current status published by this account",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer"), example=1),
 *     @OA\Parameter(name="status", in="path", required=true, @OA\Schema(type="string"), example="3EB0ABCDEF"),
 *     @OA\Response(response=200, description="Status deleted", @OA\JsonContent(
 *         @OA\Property(property="ok", type="boolean"),
 *         @OA\Property(property="id", type="string")
 *     )),
 *     @OA\Response(response=400, description="Status belongs to a contact"),
 *     @OA\Response(response=404, description="Status or session not found"),
 *     @OA\Response(response=401, description="Unauthenticated")
 * )
 */
class ApiDocumentation
{
}

