import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Box, HStack, Icon, Text, VStack } from "@chakra-ui/react";
import { LuGrid3X3, LuMapPin, LuQrCode } from "react-icons/lu";
import type { SiteType } from "../../types/sites.types";
import { useTranslation } from "react-i18next";

export default function LocationDetails({ site }: { site?: SiteType }) {
  const { t, i18n } = useTranslation("sites");
  const currentLang = i18n.language as "en" | "ar";
  return (
    <BaseCard title={t("overview.location_details")}>
      <VStack alignItems="stretch" pt="4" gap="3">
        <HStack alignItems="start">
          <Box>
            <Icon as={LuMapPin} color="gray.500" />
          </Box>
          <VStack alignItems="stretch" gap="1">
            <Text color="gray.500" fontSize="sm">
              {t("overview.full_address")}
            </Text>
            <Text fontWeight="medium">{site?.address?.[currentLang] || t("overview.not_available")}</Text>
          </VStack>
        </HStack>
        <HStack alignItems="start">
          <Box>
            <Icon as={LuGrid3X3} color="gray.500" />
          </Box>
          <VStack alignItems="stretch" gap="1">
            <Text color="gray.500" fontSize="sm">
              {t("overview.coordinates")}
            </Text>
            <Text fontWeight="medium">
              {site?.latitude || t("overview.not_available")}, {site?.longitude || t("overview.not_available")}
            </Text>
          </VStack>
        </HStack>
        <HStack alignItems="start">
          <Box>
            <Icon as={LuQrCode} color="gray.500" />
          </Box>
          <VStack alignItems="stretch" gap="1">
            <Text color="gray.500" fontSize="sm">
              {t("settings.qr_scan_radius_meters")}
            </Text>
            <Text fontWeight="medium">
              {site?.qr_scan_radius_meters != null
                ? `${site.qr_scan_radius_meters} m`
                : t("overview.not_available")}
            </Text>
          </VStack>
        </HStack>
      </VStack>
    </BaseCard>
  );
}
