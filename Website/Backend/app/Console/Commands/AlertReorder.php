<?php

namespace App\Console\Commands;

use App\Enums\PermissionEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use App\Events\NotificationEvent;
use App\Models\Site;
use App\Models\SparePart;
use App\Models\SparePartStock;
use App\Models\User;
use App\Services\Industrial\ReorderList;
use App\Support\SiteNotificationRecipients;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as Users;
use Illuminate\Support\Collection;

/**
 * Warehouse, part 3 (step 5.1, decision Q5): tells the store keeper and the site manager once when
 * a part must be reordered, and again only after it was filled up and fell again. Runs every hour
 * and sends one notice per site for all its new parts, so a parts file or a busy day is one notice.
 *
 * It goes to the site's people who can see the warehouse (warehouse.view), the super admins left
 * out. A site with nobody to tell is tried again the next hour, so its first keeper hears about it.
 */
class AlertReorder extends Command
{
    /** Part numbers named in the notice; the rest are counted. */
    private const NAMED = 3;

    /** The web app reads this English title to open the site's reorder list (notificationLink.ts). */
    public const TITLE = 'Spare parts to reorder';

    protected $signature = 'warehouse:alert-reorder';

    protected $description = 'Tell the store keeper and the site manager once when spare parts must be reordered';

    public function handle(ReorderList $list): int
    {
        $needed = $list->stocks()->get();
        $told = SparePartStock::query()->whereNotNull('reorder_notified_at')->pluck('id');

        // Filled up since: the next fall is news again.
        $told->diff($needed->pluck('id'))->chunk(1000)
            ->each(fn (Collection $ids) => $this->mark($ids, null));

        $sent = 0;
        foreach ($needed->whereNotIn('id', $told->all())->groupBy('site_id') as $siteId => $stocks) {
            $site = Site::query()->find($siteId);
            $receivers = $site ? $this->receivers((int) $siteId) : new Users();
            if ($receivers->isEmpty()) {
                continue;
            }
            // Marked first, so a run that stops half way never tells the same thing twice.
            $stocks->pluck('id')->chunk(1000)->each(fn (Collection $ids) => $this->mark($ids, now()));
            $sent += $this->tell($site, $receivers, $stocks);
        }

        $this->info("Reorder notices sent: {$sent}");

        return self::SUCCESS;
    }

    /** Not through the model: telling someone doesn't change the stock, nor its `updated_at`. */
    private function mark(Collection $ids, ?\DateTimeInterface $at): void
    {
        SparePartStock::query()->whereIn('id', $ids->all())->toBase()->update(['reorder_notified_at' => $at]);
    }

    /** @return Users<int, User> */
    private function receivers(int $siteId): Users
    {
        return SiteNotificationRecipients::withPermission(User::query(), PermissionEnum::WAREHOUSE_VIEW)
            ->where('users.status', UserStatusEnum::ACTIVE)
            ->where('users.is_system', false)
            ->whereDoesntHave('roles', fn ($r) => $r->where('name', UserRoleEnum::SUPER_ADMIN))
            ->where(fn (Builder $q) => $q
                ->where('users.current_site_id', $siteId)
                ->orWhereHas('assignedSites', fn ($s) => $s->where('sites.id', $siteId)))
            ->get();
    }

    /** @param  Users<int, User>  $receivers */
    private function tell(Site $site, Users $receivers, Collection $stocks): int
    {
        $count = $stocks->count();
        $first = $stocks->sortBy('available')->take(self::NAMED)->pluck('spare_part_id');
        $numbers = SparePart::query()->whereIn('id', $first)->pluck('part_number', 'id');
        $names = $first->map(fn ($id) => $numbers[$id] ?? null)->filter();
        $more = $count - $names->count();
        $siteName = $site->getTranslation('name', 'en') ?: (string) $site->id;
        $siteNameAr = $site->getTranslation('name', 'ar') ?: $siteName;
        $sender = User::query()->findOrFail(User::systemAccountId());

        foreach ($receivers as $receiver) {
            event(new NotificationEvent(
                receiver: $receiver,
                sender: $sender,
                title: ['en' => self::TITLE, 'ar' => 'قطع غيار محتاجة طلب'],
                content: [
                    'en' => sprintf(
                        '%d spare part%s at %s must be reordered: %s%s.',
                        $count,
                        $count === 1 ? '' : 's',
                        $siteName,
                        $names->implode(', '),
                        $more > 0 ? " and {$more} more" : '',
                    ),
                    'ar' => sprintf(
                        'قطع غيار لازم تتطلب تاني في %s، عددها %d: %s%s.',
                        $siteNameAr,
                        $count,
                        $names->implode('، '),
                        $more > 0 ? " و{$more} كمان" : '',
                    ),
                ],
                reference: $site,
            ));
        }

        return $receivers->count();
    }
}
