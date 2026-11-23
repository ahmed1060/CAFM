import BaseCard from "@/core/components/ui/cards/BaseCard";
import { SimpleGrid, Text, VStack } from "@chakra-ui/react";
import type { SiteType } from "../../types/sites.types";
import { useTranslation } from "react-i18next";

export default function SiteStructure({ site }: { site?: SiteType }) {
  const { t } = useTranslation("sites");
  return (
    <BaseCard title={t("overview.site_structure")}>
      <SimpleGrid pt="4" columns={{ base: 1, md: 4 }}>
        <VStack alignItems="stretch" gap="1">
          <Text color="gray.500" fontSize="sm">
            {t("overview.zones")}
          </Text>
          <Text fontWeight="medium" fontSize="xl">
            {site?.zones_count || 0}
          </Text>
        </VStack>
        <VStack alignItems="stretch" gap="1">
          <Text color="gray.500" fontSize="sm">
            {t("overview.buildings")}
          </Text>
          <Text fontWeight="medium" fontSize="xl">
            {site?.building_count || 0}
          </Text>
        </VStack>
        <VStack alignItems="stretch" gap="1">
          <Text color="gray.500" fontSize="sm">
            {t("overview.total_assets")}
          </Text>
          <Text fontWeight="medium" fontSize="xl">
            {site?.assets_count || 0}
          </Text>
        </VStack>
        <VStack alignItems="stretch" gap="1">
          <Text color="gray.500" fontSize="sm">
            {t("overview.active_assets")}
          </Text>
          <Text fontWeight="medium" fontSize="xl">
            {site?.active_assets_count || 0}
          </Text>
        </VStack>
      </SimpleGrid>
    </BaseCard>
  );
}
