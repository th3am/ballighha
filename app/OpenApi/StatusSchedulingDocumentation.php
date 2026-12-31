<?php

namespace App\OpenApi;

use OpenApi\Annotations as OA;

/**
 * @OA\Schema(
 *     schema="StatusCategory",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="user_id", type="integer", nullable=true, description="Null for shared admin folders; otherwise the owning user"),
 *     @OA\Property(property="parent_id", type="integer", nullable=true, example=null),
 *     @OA\Property(property="name", type="string", example="Azkar"),
 *     @OA\Property(property="slug", type="string", example="azkar"),
 *     @OA\Property(property="is_active", type="boolean", example=true),
 *     @OA\Property(property="children", type="array", nullable=true, @OA\Items(ref="#/components/schemas/StatusCategory"))
 * )
 *
 * @OA\Schema(
 *     schema="StatusContent",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=10),
 *     @OA\Property(property="user_id", type="integer", nullable=true),
 *     @OA\Property(property="status_category_id", type="integer", nullable=true),
 *     @OA\Property(property="religious_source_id", type="integer", nullable=true, description="Reviewed original used for a religious image"),
 *     @OA\Property(property="visibility", type="string", enum={"public","private"}, example="private"),
 *     @OA\Property(property="type", type="string", enum={"text","image","video","audio"}, example="image"),
 *     @OA\Property(property="title", type="string", nullable=true, example="Morning Azkar"),
 *     @OA\Property(property="body", type="string", nullable=true, example="Subhan Allah"),
 *     @OA\Property(property="caption", type="string", nullable=true, example="Remember Allah"),
 *     @OA\Property(property="file_url", type="string", nullable=true, example="https://wha-story.metaphilia.com/storage/status-contents/file.jpg"),
 *     @OA\Property(property="mime_type", type="string", nullable=true, example="image/jpeg"),
 *     @OA\Property(property="size_bytes", type="integer", nullable=true, example=102400),
 *     @OA\Property(property="is_active", type="boolean", example=true),
 *     @OA\Property(property="metadata", type="object", nullable=true, description="For audio, backgroundColor is a #RRGGBB color used behind the voice status")
 * )
 *
 * @OA\Schema(
 *     schema="StatusSchedule",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="whatsapp_session_id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", example="Daily Islamic Status"),
 *     @OA\Property(property="timezone", type="string", example="Africa/Cairo"),
 *     @OA\Property(property="is_active", type="boolean", example=true),
 *     @OA\Property(property="max_posts_per_day", type="integer", nullable=true, example=3)
 * )
 *
 * @OA\Schema(
 *     schema="StatusScheduleRule",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="status_schedule_id", type="integer", example=1),
 *     @OA\Property(property="name", type="string", nullable=true, example="Friday video"),
 *     @OA\Property(property="days", type="array", @OA\Items(type="string", enum={"saturday","sunday","monday","tuesday","wednesday","thursday","friday"})),
 *     @OA\Property(property="time", type="string", example="13:30"),
 *     @OA\Property(property="content_type", type="string", enum={"auto","text","image","video","audio"}, example="video"),
 *     @OA\Property(property="selection_mode", type="string", enum={"random","manual","sequence"}, example="random"),
 *     @OA\Property(property="content_source", type="string", enum={"admin","user","both"}, example="both"),
 *     @OA\Property(property="content_ids", type="array", nullable=true, @OA\Items(type="integer")),
 *     @OA\Property(property="allow_fallback", type="boolean", example=true),
 *     @OA\Property(property="prevent_repeat_days", type="integer", example=7),
 *     @OA\Property(property="is_active", type="boolean", example=true)
 * )
 *
 * @OA\Schema(
 *     schema="SimpleScheduleInput",
 *     type="object",
 *     required={"whatsapp_session_id","category_id","days","time","order"},
 *     @OA\Property(property="name", type="string", minLength=3, maxLength=120, example="Morning remembrance", description="Optional label for this schedule; defaults to the folder name when omitted"),
 *     @OA\Property(property="whatsapp_session_id", type="integer", example=1),
 *     @OA\Property(property="category_id", type="integer", example=2),
 *     @OA\Property(property="content_ids", type="array", description="Empty or omitted means every active item in the folder and child folders", @OA\Items(type="integer")),
 *     @OA\Property(property="days", type="array", @OA\Items(type="string", enum={"saturday","sunday","monday","tuesday","wednesday","thursday","friday"})),
 *     @OA\Property(property="time", type="string", example="09:00"),
 *     @OA\Property(property="timezone", type="string", example="Africa/Cairo", description="Defaults to the user's saved timezone when omitted"),
 *     @OA\Property(property="order", type="string", enum={"random","sequence"}, example="random")
 * )
 *
 * @OA\Schema(
 *     schema="StatusPost",
 *     type="object",
 *     @OA\Property(property="id", type="integer", example=100),
 *     @OA\Property(property="type", type="string", example="image"),
 *     @OA\Property(property="scheduled_for", type="string", format="date-time"),
 *     @OA\Property(property="published_at", type="string", format="date-time", nullable=true),
 *     @OA\Property(property="status", type="string", enum={"pending","processing","published","failed","skipped"}, example="published"),
 *     @OA\Property(property="gateway_status_id", type="string", nullable=true),
 *     @OA\Property(property="error", type="string", nullable=true),
 *     @OA\Property(property="attempts", type="integer", example=1)
 * )
 *
 * @OA\Get(
 *     path="/api/v1/status-categories",
 *     tags={"Status Scheduling"},
 *     summary="List active status content categories",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="parent_id", in="query", required=false, @OA\Schema(type="integer", nullable=true)),
 *     @OA\Parameter(name="include_counts", in="query", required=false, @OA\Schema(type="boolean")),
 *     @OA\Response(response=200, description="Category list", @OA\JsonContent(@OA\Property(property="categories", type="array", @OA\Items(ref="#/components/schemas/StatusCategory"))))
 * )
 *
 * @OA\Get(
 *     path="/api/v1/status-categories/tree",
 *     tags={"Status Scheduling"},
 *     summary="List active categories as a folder tree",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="include_counts", in="query", required=false, @OA\Schema(type="boolean")),
 *     @OA\Response(response=200, description="Category tree", @OA\JsonContent(@OA\Property(property="categories", type="array", @OA\Items(ref="#/components/schemas/StatusCategory"))))
 * )
 *
 * @OA\Get(
 *     path="/api/v1/status-categories/{id}/contents",
 *     tags={"Status Content"},
 *     summary="Open a category folder and list its accessible contents",
 *     description="By default this includes content inside the selected category and all child folders.",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="include_descendants", in="query", required=false, @OA\Schema(type="boolean", default=true)),
 *     @OA\Parameter(name="type", in="query", required=false, @OA\Schema(type="string", enum={"text","image","video","audio"})),
 *     @OA\Parameter(name="visibility", in="query", required=false, @OA\Schema(type="string", enum={"public","private"})),
 *     @OA\Response(response=200, description="Paginated category content list")
 * )
 *
 * @OA\Post(
 *     path="/api/v1/status-categories",
 *     tags={"Status Scheduling"},
 *     summary="Create a folder (personal for users, shared for admins)",
 *     security={{"sanctum":{}}},
 *     @OA\RequestBody(required=true, @OA\JsonContent(required={"name"}, @OA\Property(property="parent_id", type="integer", nullable=true, example=null), @OA\Property(property="name", type="string", example="Azkar"), @OA\Property(property="slug", type="string", example="azkar"))),
 *     @OA\Response(response=201, description="Category created", @OA\JsonContent(@OA\Property(property="category", ref="#/components/schemas/StatusCategory"))),
 *     @OA\Response(response=422, description="Parent folder must have the same ownership")
 * )
 *
 * @OA\Patch(
 *     path="/api/v1/status-categories/{id}",
 *     tags={"Status Scheduling"},
 *     summary="Rename or move an owned folder",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\RequestBody(required=true, @OA\JsonContent(@OA\Property(property="parent_id", type="integer", nullable=true, example=null), @OA\Property(property="name", type="string", example="Quran"), @OA\Property(property="slug", type="string", example="quran"), @OA\Property(property="is_active", type="boolean", example=true))),
 *     @OA\Response(response=200, description="Category updated", @OA\JsonContent(@OA\Property(property="category", ref="#/components/schemas/StatusCategory"))),
 *     @OA\Response(response=404, description="Folder is not owned by this user"),
 *     @OA\Response(response=422, description="Invalid parent or move would create a cycle")
 * )
 *
 * @OA\Delete(
 *     path="/api/v1/status-categories/{id}",
 *     tags={"Status Scheduling"},
 *     summary="Delete an empty owned folder",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="Deleted"),
 *     @OA\Response(response=404, description="Folder is not owned by this user"),
 *     @OA\Response(response=422, description="Move its contents, subfolders, and schedules first")
 * )
 *
 * @OA\Get(
 *     path="/api/v1/status-contents",
 *     tags={"Status Content"},
 *     summary="List public and owned private status content",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="type", in="query", required=false, @OA\Schema(type="string", enum={"text","image","video","audio"})),
 *     @OA\Parameter(name="visibility", in="query", required=false, @OA\Schema(type="string", enum={"public","private"})),
 *     @OA\Parameter(name="category_id", in="query", required=false, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="include_descendants", in="query", required=false, @OA\Schema(type="boolean", default=true)),
 *     @OA\Response(response=200, description="Paginated content list")
 * )
 *
 * @OA\Post(
 *     path="/api/v1/status-contents",
 *     tags={"Status Content"},
 *     summary="Upload or create status content",
 *     description="Normal users create private content. Admin users may create public content. For a reviewed religious_source_id, admins can create either text (server builds canonical body with citation) or an uploaded image in any accessible folder. Upload JPG/PNG/WebP images up to 10 MB, MP4/MOV/WebM videos up to 100 MB, or audio up to 10 MB. Audio is converted to mono 48 kHz OGG/Opus and requires ffmpeg and ffprobe on the server. Remote media URL input is not accepted.",
 *     security={{"sanctum":{}}},
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\MediaType(
 *             mediaType="multipart/form-data",
 *             @OA\Schema(
 *                 required={"type"},
 *                 @OA\Property(property="type", type="string", enum={"text","image","video","audio"}, example="image"),
 *                 @OA\Property(property="category_id", type="integer", nullable=true, example=1),
 *                 @OA\Property(property="religious_source_id", type="integer", nullable=true, description="Admin only; links text or image to a saved reviewed hadith or Quran verse range"),
 *                 @OA\Property(property="visibility", type="string", enum={"public","private"}, example="private"),
 *                 @OA\Property(property="title", type="string", example="Morning image"),
 *                 @OA\Property(property="body", type="string", nullable=true, example="Subhan Allah"),
 *                 @OA\Property(property="caption", type="string", nullable=true, example="Daily reminder"),
 *                 @OA\Property(property="recorded", type="boolean", description="Set true for an in-browser microphone recording. It receives an additional audio normalization pass."),
 *                 @OA\Property(property="file", type="string", format="binary", description="Upload an image, video or audio file.")
 *             )
 *         )
 *     ),
 *     @OA\Response(response=201, description="Content created", @OA\JsonContent(@OA\Property(property="content", ref="#/components/schemas/StatusContent")))
 * )
 *
 * @OA\Post(
 *     path="/api/v1/status-contents/religious-pair",
 *     tags={"Status Content"},
 *     summary="Save a reviewed religious source as image and text together (admin only)",
 *     description="Creates two library items linked to the same reviewed source in one database transaction. Caption is optional and defaults to null; when provided it applies to both items. It may be the source title, its reference, or custom text. The text status body is derived server-side from the original and its citation; its caption is library metadata, not a separate WhatsApp text-status caption. The image must be uploaded and passes normal validation.",
 *     security={{"sanctum":{}}},
 *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="multipart/form-data", @OA\Schema(
 *         required={"religious_source_id","file"},
 *         @OA\Property(property="religious_source_id", type="integer"),
 *         @OA\Property(property="category_id", type="integer", nullable=true),
 *         @OA\Property(property="visibility", type="string", enum={"public","private"}),
 *         @OA\Property(property="caption", type="string", maxLength=1024, example="عنوان الحديث من المصدر"),
 *         @OA\Property(property="file", type="string", format="binary"),
 *         @OA\Property(property="metadata[template_key]", type="string", example="quran-noor")
 *     ))),
 *     @OA\Response(response=201, description="Image and text created", @OA\JsonContent(
 *         @OA\Property(property="image", ref="#/components/schemas/StatusContent"),
 *         @OA\Property(property="text", ref="#/components/schemas/StatusContent")
 *     )),
 *     @OA\Response(response=403, description="Admin only"),
 *     @OA\Response(response=422, description="Invalid image or source too long for one text status")
 * )
 *
 * @OA\Get(
 *     path="/api/v1/status-contents/{id}",
 *     tags={"Status Content"},
 *     summary="Show one accessible content item",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="Content details", @OA\JsonContent(@OA\Property(property="content", ref="#/components/schemas/StatusContent"))),
 *     @OA\Response(response=404, description="Content not found")
 * )
 *
 * @OA\Delete(
 *     path="/api/v1/status-contents/{id}",
 *     tags={"Status Content"},
 *     summary="Delete owned content. Admins may delete public content",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="Deleted")
 * )
 *
 * @OA\Patch(
 *     path="/api/v1/status-contents/{id}",
 *     tags={"Status Content"},
 *     summary="Update owned content. Admins may update public content",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\RequestBody(required=true, @OA\JsonContent(@OA\Property(property="title", type="string", example="Updated title"), @OA\Property(property="caption", type="string", example="Updated caption"), @OA\Property(property="body", type="string", example="Updated text"), @OA\Property(property="category_id", type="integer", nullable=true, description="Destination folder; null moves the item to the root"), @OA\Property(property="is_active", type="boolean", example=true))),
 *     @OA\Response(response=200, description="Content updated", @OA\JsonContent(@OA\Property(property="content", ref="#/components/schemas/StatusContent")))
 * )
 *
 * @OA\Post(
 *     path="/api/v1/whatsapp-sessions/{id}/status/send-test-media",
 *     tags={"WhatsApp Status"},
 *     summary="Publish a temporary test image, video, or voice status without saving it in the content library",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\RequestBody(required=true, @OA\MediaType(mediaType="multipart/form-data", @OA\Schema(
 *         required={"type","file"},
 *         @OA\Property(property="type", type="string", enum={"image","video","audio"}),
 *         @OA\Property(property="file", type="string", format="binary"),
 *         @OA\Property(property="caption", type="string", nullable=true),
 *         @OA\Property(property="backgroundColor", type="string", example="#1B4332"),
 *         @OA\Property(property="recorded", type="boolean", description="True for in-browser microphone recordings")
 *     ))),
 *     @OA\Response(response=201, description="Status published; temporary file removed"),
 *     @OA\Response(response=422, description="Invalid media upload"),
 *     @OA\Response(response=503, description="Gateway unavailable")
 * )
 *
 * @OA\Get(
 *     path="/api/v1/status-schedules",
 *     tags={"Status Scheduling"},
 *     summary="List owned status schedules",
 *     security={{"sanctum":{}}},
 *     @OA\Response(response=200, description="Schedule list", @OA\JsonContent(@OA\Property(property="schedules", type="array", @OA\Items(ref="#/components/schemas/StatusSchedule"))))
 * )
 *
 * @OA\Post(
 *     path="/api/v1/status-schedules",
 *     tags={"Status Scheduling"},
 *     summary="Create a status schedule plan",
 *     security={{"sanctum":{}}},
 *     @OA\RequestBody(required=true, @OA\JsonContent(required={"whatsapp_session_id","name"}, @OA\Property(property="whatsapp_session_id", type="integer", example=1), @OA\Property(property="name", type="string", example="Daily Islamic Status"), @OA\Property(property="timezone", type="string", example="Africa/Cairo"), @OA\Property(property="max_posts_per_day", type="integer", example=3))),
 *     @OA\Response(response=201, description="Schedule created", @OA\JsonContent(@OA\Property(property="schedule", ref="#/components/schemas/StatusSchedule")))
 * )
 *
 * @OA\Post(
 *     path="/api/v1/status-schedules/simple",
 *     tags={"Status Scheduling"},
 *     summary="Create a folder-based recurring schedule in one request",
 *     description="Publishes one status at the chosen time on each selected day. Content is picked from the folder and its child folders, or only content_ids when provided.",
 *     security={{"sanctum":{}}},
 *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/SimpleScheduleInput")),
 *     @OA\Response(response=201, description="Schedule and rule created atomically", @OA\JsonContent(@OA\Property(property="schedule", ref="#/components/schemas/StatusSchedule"))),
 *     @OA\Response(response=422, description="Invalid folder or unavailable content")
 * )
 *
 * @OA\Patch(
 *     path="/api/v1/status-schedules/{id}/simple",
 *     tags={"Status Scheduling"},
 *     summary="Update a folder-based schedule with one rule",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\RequestBody(required=true, @OA\JsonContent(ref="#/components/schemas/SimpleScheduleInput")),
 *     @OA\Response(response=200, description="Schedule updated"),
 *     @OA\Response(response=422, description="Invalid input or schedule has multiple rules")
 * )
 *
 * @OA\Get(
 *     path="/api/v1/status-schedules/{id}",
 *     tags={"Status Scheduling"},
 *     summary="Show one owned schedule",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="Schedule details", @OA\JsonContent(@OA\Property(property="schedule", ref="#/components/schemas/StatusSchedule"))),
 *     @OA\Response(response=404, description="Schedule not found")
 * )
 *
 * @OA\Patch(
 *     path="/api/v1/status-schedules/{id}",
 *     tags={"Status Scheduling"},
 *     summary="Update one owned schedule",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\RequestBody(required=true, @OA\JsonContent(@OA\Property(property="name", type="string", example="Updated plan"), @OA\Property(property="timezone", type="string", example="Africa/Cairo"), @OA\Property(property="is_active", type="boolean", example=true), @OA\Property(property="max_posts_per_day", type="integer", example=3))),
 *     @OA\Response(response=200, description="Schedule updated", @OA\JsonContent(@OA\Property(property="schedule", ref="#/components/schemas/StatusSchedule")))
 * )
 *
 * @OA\Delete(
 *     path="/api/v1/status-schedules/{id}",
 *     tags={"Status Scheduling"},
 *     summary="Delete one owned schedule",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="Deleted")
 * )
 *
 * @OA\Get(
 *     path="/api/v1/status-schedules/{id}/preview",
 *     tags={"Status Scheduling"},
 *     summary="Preview upcoming scheduled statuses",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="days", in="query", required=false, @OA\Schema(type="integer", minimum=1, maximum=31)),
 *     @OA\Response(response=200, description="Upcoming preview")
 * )
 *
 * @OA\Post(
 *     path="/api/v1/status-schedules/{id}/pause",
 *     tags={"Status Scheduling"},
 *     summary="Pause a schedule",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="Paused")
 * )
 *
 * @OA\Post(
 *     path="/api/v1/status-schedules/{id}/resume",
 *     tags={"Status Scheduling"},
 *     summary="Resume a schedule",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="Resumed")
 * )
 *
 * @OA\Post(
 *     path="/api/v1/status-schedules/{id}/rules",
 *     tags={"Status Scheduling"},
 *     summary="Create a schedule rule",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"days","time"},
 *             @OA\Property(property="name", type="string", example="Friday videos"),
 *             @OA\Property(property="days", type="array", @OA\Items(type="string"), example={"friday"}),
 *             @OA\Property(property="time", type="string", example="13:30"),
 *             @OA\Property(property="content_type", type="string", enum={"auto","text","image","video","audio"}, example="video"),
 *             @OA\Property(property="selection_mode", type="string", enum={"random","manual","sequence"}, example="random"),
 *             @OA\Property(property="content_source", type="string", enum={"admin","user","both"}, example="both"),
 *             @OA\Property(property="category_id", type="integer", nullable=true, example=1),
 *             @OA\Property(property="content_ids", type="array", nullable=true, @OA\Items(type="integer")),
 *             @OA\Property(property="allow_fallback", type="boolean", example=true),
 *             @OA\Property(property="prevent_repeat_days", type="integer", example=7)
 *         )
 *     ),
 *     @OA\Response(response=201, description="Rule created", @OA\JsonContent(@OA\Property(property="rule", ref="#/components/schemas/StatusScheduleRule")))
 * )
 *
 * @OA\Patch(
 *     path="/api/v1/status-schedules/{id}/rules/{rule}",
 *     tags={"Status Scheduling"},
 *     summary="Update a schedule rule",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="rule", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\RequestBody(required=true, @OA\JsonContent(@OA\Property(property="days", type="array", @OA\Items(type="string"), example={"sunday","tuesday"}), @OA\Property(property="time", type="string", example="20:00"), @OA\Property(property="content_type", type="string", enum={"auto","text","image","video","audio"}, example="image"), @OA\Property(property="selection_mode", type="string", enum={"random","manual","sequence"}, example="sequence"), @OA\Property(property="is_active", type="boolean", example=true))),
 *     @OA\Response(response=200, description="Rule updated", @OA\JsonContent(@OA\Property(property="rule", ref="#/components/schemas/StatusScheduleRule")))
 * )
 *
 * @OA\Delete(
 *     path="/api/v1/status-schedules/{id}/rules/{rule}",
 *     tags={"Status Scheduling"},
 *     summary="Delete a schedule rule",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="rule", in="path", required=true, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="Deleted")
 * )
 *
 * @OA\Get(
 *     path="/api/v1/status-posts",
 *     tags={"Status Scheduling"},
 *     summary="List status publishing history",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="status", in="query", required=false, @OA\Schema(type="string", enum={"pending","processing","published","failed","skipped"})),
 *     @OA\Parameter(name="schedule_id", in="query", required=false, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="whatsapp_session_id", in="query", required=false, @OA\Schema(type="integer")),
 *     @OA\Response(response=200, description="Paginated history")
 * )
 *
 * @OA\Get(
 *     path="/api/v1/status-posts/published",
 *     tags={"Status Scheduling"},
 *     summary="List statuses published through Laravel",
 *     description="This is the durable local history. It includes manually sent and scheduled statuses even when the gateway returns an empty statusId.",
 *     security={{"sanctum":{}}},
 *     @OA\Parameter(name="schedule_id", in="query", required=false, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="whatsapp_session_id", in="query", required=false, @OA\Schema(type="integer")),
 *     @OA\Parameter(name="from", in="query", required=false, @OA\Schema(type="string", format="date")),
 *     @OA\Parameter(name="to", in="query", required=false, @OA\Schema(type="string", format="date")),
 *     @OA\Response(response=200, description="Paginated published status history")
 * )
 */
class StatusSchedulingDocumentation
{
}
