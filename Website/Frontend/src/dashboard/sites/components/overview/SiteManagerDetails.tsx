import BaseCard from "@/core/components/ui/cards/BaseCard";
import { SimpleGrid, Text, VStack } from "@chakra-ui/react";
import type { SiteType } from "../../types/sites.types";
import { useTranslation } from "react-i18next";

export default function SiteManagerDetails({ site }: { site?: SiteType }) {
  const { t } = useTranslation("sites");
  const siteManager = [
    {
      label: t("overview.site_manager"),
      value: site?.manager?.full_name || t("overview.not_available"),
    },
    {
      label: t("overview.phone"),
      value: site?.manager?.phone || t("overview.not_available"),
    },
    {
      label: t("overview.email"),
      value: site?.manager?.email || t("overview.not_available"),
    },
  ];
  return (
    <BaseCard title={t("overview.manager_contact")}>
      <SimpleGrid columns={{ base: 1, md: 3 }} alignItems="stretch">
        {siteManager.map((item) => (
          <VStack
            key={item.label}
            alignItems="stretch"
            justifyContent="space-between"
            gap="1"
          >
            <Text fontSize="sm" color="gray.500">
              {item.label}
            </Text>
            <Text fontSize="sm" fontWeight="medium">
              <bdi>{item.value}</bdi>
            </Text>
          </VStack>
        ))}
      </SimpleGrid>
    </BaseCard>
  );
}
