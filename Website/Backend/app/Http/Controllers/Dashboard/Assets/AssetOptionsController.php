<?php

namespace App\Http\Controllers\Dashboard\Assets;

use App\Enums\PermissionEnum;
use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Services\Industrial\AssetMaintenanceState;
use App\Services\Industrial\MachineOnRequestGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * V7 / CAFM Industrial, S2 (fix plan 2.C step 2a, decision M1): the machine on a request.
 *
 * Every role that can create or edit a request may search and scan machines, without the
 * assets.view_* permissions (R10 stays as it is), and only sees machines at its own site.
 */
class AssetOptionsController extends Controller
{
    private const MAX_LIMIT = 500;

    public function __construct(private MachineOnRequestGuard $guard, private AssetMaintenanceState $state)
    {
        // CLS-05: who may report or edit an incident picks its machine from here too.
        $this->middleware('permission:'.implode('|', [
            PermissionEnum::CORRECTIVE_CREATE,
            PermissionEnum::CORRECTIVE_EDIT,
            PermissionEnum::INCIDENTS_CREATE,
            PermissionEnum::INCIDENTS_EDIT,
        ]));
    }

    /**
     * GET /assets/options?search=&limit=&site_id=&for=incident
     * Assets at the actor's site, for the request form's machine picker. for=incident lists only
     * Industrial machines, the only ones an incident can point at (CLS-05).
     */
    public function options(Request $request): JsonResponse
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_LIMIT],
            'site_id' => ['nullable', 'integer'],
            'for' => ['nullable', 'string'],
        ]);
        $siteId = $this->siteFor($request);

        // IC-11 (owner, 24 Dec): a client user sees only the site's Industrial machines.
        $industrialOnly = $this->industrialOnly($request);

        $query = Asset::query()
            ->where('site_id', $siteId)
            ->when($industrialOnly, fn (Builder $q) => $q->where('asset_domain', \App\Enums\AssetDomainEnum::INDUSTRIAL))
            ->with('parent:id,name,serial_number,industrial_level,parent_id', 'parent.parent:id,name,serial_number')
            ->orderBy('serial_number');

        if (! empty($data['search'])) {
            $term = '%'.addcslashes($data['search'], '%_\\').'%';
            $query->where(function (Builder $q) use ($term) {
                $q->where('serial_number', 'like', $term)
                    ->orWhere('name->en', 'like', $term)
                    ->orWhere('name->ar', 'like', $term);
            });
        }

        $assets = $query->limit($data['limit'] ?? 20)->get();
        // Merge decision (Dec 22): an Industrial machine with work In progress or On hold carries
        // that order, so the form can warn before a new request; null otherwise.
        $open = $this->state->openWorkFor($assets->pluck('id')->all());

        return response()->json([
            'data' => $assets->map(fn (Asset $a) => $this->guard->brief($a) + [
                'open_work_order' => $open[$a->id] ?? null,
            ])->values(),
            // The request form needs this without a site permission (decision M2).
            'meta' => [
                'require_machine_scan' => (bool) \App\Models\Site::query()->whereKey($siteId)->value('require_machine_scan'),
                // Owner decision #11 (Dec 22): the form asks Facility or Industrial only on a Both site with no asset.
                'site_domain' => app(\App\Services\Industrial\SiteDomainGuard::class)->siteDomain($siteId !== null ? (int) $siteId : null),
                // IC-11: the list holds Industrial machines only; on a Facility site the form shows no picker.
                'industrial_only' => $industrialOnly,
            ],
        ]);
    }

    /**
     * GET /assets/lookup?id=&site_id=&for=incident
     * The asset a scanned QR sticker points to, if it is at the actor's site; 404 otherwise, so
     * an id from another site or company tells nothing. The answer carries a short-lived scan
     * token the request form sends back, which proves the machine was scanned (M2, part 3).
     */
    public function lookup(Request $request): JsonResponse
    {
        $data = $request->validate([
            'id' => ['required', 'integer'],
            'site_id' => ['nullable', 'integer'],
        ]);
        $siteId = $this->siteFor($request);

        $asset = Asset::query()
            ->where('site_id', $siteId)
            // IC-11: a client user finds only Industrial machines; any other sticker says nothing.
            ->when($this->industrialOnly($request), fn (Builder $q) => $q->where('asset_domain', \App\Enums\AssetDomainEnum::INDUSTRIAL))
            ->with('parent:id,name,serial_number,industrial_level,parent_id', 'parent.parent:id,name,serial_number')
            ->find($data['id']);

        if (! $asset) {
            return response()->json(['message' => 'No such asset at your site.'], 404);
        }

        return response()->json(['data' => $this->guard->brief($asset) + [
            'open_work_order' => $this->state->openWorkFor([$asset->id])[$asset->id] ?? null,
            'scan_token' => $this->guard->scanToken($asset, $request->user()),
        ]]);
    }

    /**
     * Industrial machines only: for a client user (IC-11), for an incident, and for someone who may
     * report incidents but not requests, who gets nothing more than an incident needs.
     */
    private function industrialOnly(Request $request): bool
    {
        $user = $request->user();

        return $request->input('for') === 'incident'
            || $this->guard->industrialOnly($user)
            || ! $user->canAny([PermissionEnum::CORRECTIVE_CREATE, PermissionEnum::CORRECTIVE_EDIT]);
    }

    /**
     * The site to search: the user's current site, or a site_id the user may access
     * (required for the super admin, who has no single site).
     */
    private function siteFor(Request $request): int
    {
        $user = $request->user();
        $requested = $request->input('site_id');

        if ($requested !== null && $requested !== '') {
            if (! $user->isSuperAdmin()) {
                Gate::authorize('access-site', (int) $requested);
            }

            return (int) $requested;
        }

        if ($user->current_site_id === null) {
            throw ValidationException::withMessages(['site_id' => 'Choose the site.']);
        }

        return (int) $user->current_site_id;
    }
}
