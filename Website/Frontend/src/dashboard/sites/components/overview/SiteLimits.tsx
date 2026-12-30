import BaseCard from "@/core/components/ui/cards/BaseCard";
import BaseProgressBar from "@/core/components/ui/progress/BaseProgressBar";
import { Badge, HStack, Text, VStack } from "@chakra-ui/react";
import type { SiteType } from "../../types/sites.types";
import { useTranslation } from "react-i18next";

export default function SiteLimits({ site }: { site?: SiteType }) {
  const { t } = useTranslation("sites");
  return (
    <BaseCard title={t("overview.site_limits")}>
      <VStack alignItems="stretch">
        <VStack alignItems="stretch">
          <HStack justifyContent="space-between">
            <Text>{t("overview.user_accounts")}</Text>
            <Text>
              {site?.users_count || 0}/{site?.company?.max_users}
            </Text>
          </HStack>
          <BaseProgressBar
            colorPalette="orange"
            value={
              ((site?.users_count || 0) / (site?.company?.max_users || 0)) * 100
            }
          />
        </VStack>
        <VStack alignItems="stretch">
          <HStack justifyContent="space-between">
            <Text>{t("overview.asset_registrations")}</Text>
            <HStack>
              <Badge colorPalette="green">{t("overview.active")} {site?.active_assets_count}</Badge>
              <Text>
                {site?.assets_count || 0}/{site?.company?.max_assets}
              </Text>
            </HStack>
          </HStack>
          <BaseProgressBar
            colorPalette="green"
            value={
              ((site?.assets_count || 0) /
                (site?.company?.max_assets || 0)) *
              100
            }
          />
        </VStack>
      </VStack>
    </BaseCard>
  );
}
