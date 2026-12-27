<?php

namespace App\Http\Controllers\Dashboard\Sites;

use App\Http\Controllers\Controller;
use App\Http\Resources\Dashboard\SiteResource;
use App\Models\Site;
use App\Models\User;
use App\Services\SiteArchiveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * P1-27: the archive of deleted sites. Only the super admin sees it (owner decision, 15 Dec).
 *
 * GET    sites/archived                list archived sites
 * GET    sites/archived/{id}           one archived site, read-only
 * POST   sites/archived/{id}/restore   bring it back
 * DELETE sites/archived/{id}           delete it and everything under it
 */
class SiteArchiveController extends Controller
{
    public function __construct(private SiteArchiveService $siteArchiveService)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->ensureSuperAdmin($request);

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);

        $sites = SiteArchiveService::archivedQuery()
            ->with(['company', 'archivedBy'])
            ->orderByDesc('archived_at')
            ->paginate($perPage);

        return SiteResource::collection($sites);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->ensureSuperAdmin($request);

        $site = $this->findArchived($id);
        if (! $site) {
            return $this->showMessage('Archived site not found', 404);
        }

        return $this->responseResource(SiteResource::make($site->load(['company', 'manager'])));
    }

    public function restore(Request $request, string $id): JsonResponse
    {
        $this->ensureSuperAdmin($request);

        $site = $this->findArchived($id);
        if (! $site) {
            return $this->showMessage('Archived site not found', 404);
        }

        $site = $this->siteArchiveService->restore($site, $this->actor($request));

        return $this->responseResource(SiteResource::make($site), ['message' => 'Site restored successfully']);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->ensureSuperAdmin($request);

        $site = $this->findArchived($id);
        if (! $site) {
            return $this->showMessage('Archived site not found', 404);
        }

        $this->siteArchiveService->delete($site, $this->actor($request));

        return $this->showMessage('Site deleted successfully');
    }

    private function findArchived(string $id): ?Site
    {
        if (! ctype_digit($id)) {
            return null;
        }

        return SiteArchiveService::archivedQuery()->whereKey((int) $id)->first();
    }

    private function ensureSuperAdmin(Request $request): void
    {
        $user = $request->user();

        abort_unless($user instanceof User && $user->isSuperAdmin(), 403);
    }

    private function actor(Request $request): ?User
    {
        $user = $request->user();

        return $user instanceof User ? $user : null;
    }
}
