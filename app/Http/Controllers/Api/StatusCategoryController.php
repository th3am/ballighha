<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\StatusCategory;
use App\Models\StatusContent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StatusCategoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:status_categories,id'],
            'include_counts' => ['nullable', 'boolean'],
        ]);

        $query = StatusCategory::query()
            ->availableForUser($request->user())
            ->with('parent:id,name,parent_id')
            ->where('is_active', true)
            ->when(array_key_exists('parent_id', $data), fn ($query) => $query->where('parent_id', $data['parent_id']))
            ->orderBy('name');

        if ($request->boolean('include_counts')) {
            $query->withCount(['contents' => fn ($query) => $query->availableForUser($request->user())->where('is_active', true)]);
        }

        return response()->json([
            'categories' => $query->get(),
        ]);
    }

    public function tree(Request $request): JsonResponse
    {
        $request->validate([
            'include_counts' => ['nullable', 'boolean'],
        ]);

        $query = StatusCategory::query()
            ->availableForUser($request->user())
            ->where('is_active', true)
            ->orderBy('name');

        if ($request->boolean('include_counts')) {
            $query->withCount(['contents' => fn ($query) => $query->availableForUser($request->user())->where('is_active', true)]);
        }

        $categories = $query->get();

        return response()->json([
            'categories' => $this->buildTree($categories),
        ]);
    }

    public function contents(Request $request, StatusCategory $statusCategory): JsonResponse
    {
        $this->ensureVisible($request, $statusCategory);
        $data = $request->validate([
            'type' => ['nullable', Rule::in([StatusContent::TYPE_TEXT, StatusContent::TYPE_IMAGE, StatusContent::TYPE_VIDEO, StatusContent::TYPE_AUDIO])],
            'visibility' => ['nullable', Rule::in([StatusContent::VISIBILITY_PUBLIC, StatusContent::VISIBILITY_PRIVATE])],
            'active' => ['nullable', 'boolean'],
            'include_descendants' => ['nullable', 'boolean'],
        ]);

        $categoryIds = $request->boolean('include_descendants', true)
            ? $statusCategory->descendantsAndSelfIds()
            : [$statusCategory->id];

        $contents = StatusContent::query()
            ->with('category:id,parent_id,user_id,name,slug')
            ->availableForUser($request->user())
            ->whereIn('status_category_id', $categoryIds)
            ->when($data['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($data['visibility'] ?? null, fn ($query, $visibility) => $query->where('visibility', $visibility))
            ->when(array_key_exists('active', $data), fn ($query) => $query->where('is_active', $data['active']))
            ->latest()
            ->paginate((int) $request->query('per_page', 20));

        return response()->json([
            'category' => $statusCategory,
            'category_ids' => $categoryIds,
            'contents' => $contents,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'parent_id' => ['nullable', 'integer', 'exists:status_categories,id'],
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:status_categories,slug'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $ownerId = $request->user()->isAdmin() ? null : $request->user()->id;
        $this->ensureAllowedParent($request, $data['parent_id'] ?? null, $ownerId);

        $category = StatusCategory::query()->create([
            'user_id' => $ownerId,
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $data['name'],
            'slug' => $data['slug'] ?? $this->uniqueSlug($data['name']),
            'is_active' => $data['is_active'] ?? true,
        ]);

        return response()->json(['category' => $category->load('parent:id,name,parent_id')], 201);
    }

    public function update(Request $request, StatusCategory $statusCategory): JsonResponse
    {
        $this->ensureCanManage($request, $statusCategory);

        $data = $request->validate([
            'parent_id' => ['sometimes', 'nullable', 'integer', 'exists:status_categories,id'],
            'name' => ['sometimes', 'string', 'max:120'],
            'slug' => ['sometimes', 'string', 'max:120', Rule::unique('status_categories', 'slug')->ignore($statusCategory->id)],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('parent_id', $data)) {
            $this->ensureAllowedParent($request, $data['parent_id'], $statusCategory->user_id);
            $this->ensureValidParent($statusCategory, $data['parent_id']);
        }

        if (isset($data['name']) && !array_key_exists('slug', $data)) {
            $data['slug'] = $this->uniqueSlug($data['name'], $statusCategory->id);
        }

        $statusCategory->update($data);

        return response()->json(['category' => $statusCategory->fresh()->load('parent:id,name,parent_id')]);
    }

    public function destroy(Request $request, StatusCategory $statusCategory): JsonResponse
    {
        $this->ensureCanManage($request, $statusCategory);

        if ($statusCategory->children()->exists() || $statusCategory->contents()->exists()
            || $statusCategory->scheduleRules()->exists()) {
            throw ValidationException::withMessages([
                'category' => ['انقل أو احذف محتوى الفولدر وفولدراته الفرعية والجداول المرتبطة به أولاً.'],
            ]);
        }

        $statusCategory->delete();

        return response()->json(['message' => 'Category deleted successfully.']);
    }

    private function ensureVisible(Request $request, StatusCategory $category): void
    {
        abort_unless($category->user_id === null || $category->user_id === $request->user()->id, 404);
    }

    private function ensureCanManage(Request $request, StatusCategory $category): void
    {
        abort_unless($category->canManage($request->user()), 404);
    }

    private function ensureAllowedParent(Request $request, ?int $parentId, ?int $ownerId): void
    {
        if ($parentId === null) return;

        $parent = StatusCategory::query()->availableForUser($request->user())->where('is_active', true)->findOrFail($parentId);
        if ($parent->user_id !== $ownerId) {
            throw ValidationException::withMessages(['parent_id' => ['اختر فولدرًا من نفس نوع الملكية؛ لا يمكن دمج فولدراتك الشخصية مع فولدرات الأدمن المشتركة.']]);
        }
    }

    private function buildTree(Collection $categories, ?int $parentId = null): array
    {
        return $categories
            ->where('parent_id', $parentId)
            ->values()
            ->map(function (StatusCategory $category) use ($categories) {
                $node = $category->toArray();
                $node['children'] = $this->buildTree($categories, $category->id);

                return $node;
            })
            ->all();
    }

    private function ensureValidParent(StatusCategory $category, ?int $parentId): void
    {
        if (!$parentId) {
            return;
        }

        if ($parentId === $category->id || in_array($parentId, $category->descendantsAndSelfIds(), true)) {
            throw ValidationException::withMessages([
                'parent_id' => ['A category cannot be moved inside itself or one of its children.'],
            ]);
        }
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $counter = 2;

        while (StatusCategory::query()
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->where('slug', $slug)
            ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
