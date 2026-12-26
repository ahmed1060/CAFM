import { formatDateTime } from "@/core/utils/dateTime";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Box, HStack, Icon, Text, VStack } from "@chakra-ui/react";
import { LuCalendar } from "react-icons/lu";
import type { SiteType } from "../../types/sites.types";
import { useTranslation } from "react-i18next";

export default function SiteInformation({ site }: { site?: SiteType }) {
  const { t } = useTranslation("sites");
  return (
    <BaseCard title={t("overview.site_information")}>
      <VStack alignItems="stretch" pt="4">
        <HStack>
          <Box>
            <Icon as={LuCalendar} color="gray.500" />
          </Box>
          <VStack alignItems="stretch" gap="1">
            <Text color="gray.500" fontSize="sm">
              {t("overview.created")}
            </Text>
            <Text fontWeight="medium">
              {site?.created_at
                ? formatDateTime(site.created_at, "YYYY-MM-DD")
                : t("overview.not_available")}
            </Text>
          </VStack>
        </HStack>
        <HStack>
          <Box>
            <Icon as={LuCalendar} color="gray.500" />
          </Box>
          <VStack alignItems="stretch" gap="1">
            <Text color="gray.500" fontSize="sm">
              {t("overview.last_inspection")}
            </Text>
            <Text fontWeight="medium">20/2/2026</Text>
          </VStack>
        </HStack>
      </VStack>
    </BaseCard>
  );
}
