import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseProgressBar from "@/core/components/ui/progress/BaseProgressBar";
import { Badge, HStack, Text, VStack } from "@chakra-ui/react";
import type { SiteType } from "../../types/sites.types";
import { useTranslation } from "react-i18next";

/** "3/10", or just "3" when the company has no limit. */
const usage = (count = 0, limit?: number | null) =>
  limit ? `${count}/${limit}` : `${count}`;

const percentage = (count = 0, limit: number) =>
  Math.min((count / limit) * 100, 100);

export default function SiteLimits({ site }: { site?: SiteType }) {
  const { t } = useTranslation("sites");
  const maxUsers = site?.company?.max_users;
  const maxAssets = site?.company?.max_assets;
  return (
    <BaseCard title={t("overview.site_limits")}>
      <VStack alignItems="stretch">
        <VStack alignItems="stretch">
          <HStack justifyContent="space-between">
            <Text>{t("overview.user_accounts")}</Text>
            <Text>{usage(site?.users_count, maxUsers)}</Text>
          </HStack>
          {maxUsers ? (
            <BaseProgressBar
              colorPalette="orange"
              value={percentage(site?.users_count, maxUsers)}
            />
          ) : null}
        </VStack>
        <VStack alignItems="stretch">
          <HStack justifyContent="space-between">
            <Text>{t("overview.asset_registrations")}</Text>
            <HStack>
              <Badge colorPalette="green">{t("overview.active")} {site?.active_assets_count}</Badge>
              <Text>{usage(site?.assets_count, maxAssets)}</Text>
            </HStack>
          </HStack>
          {maxAssets ? (
            <BaseProgressBar
              colorPalette="green"
              value={percentage(site?.assets_count, maxAssets)}
            />
          ) : null}
        </VStack>
      </VStack>
    </BaseCard>
  );
}
