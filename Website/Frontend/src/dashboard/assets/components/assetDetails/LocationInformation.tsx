import BaseCard from "@/core/components/ui/cards/BaseCard";
import { HStack, Icon, Text, VStack } from "@chakra-ui/react";
import { LuBuilding2, LuMapPin } from "react-icons/lu";
import type { AssetsType } from "../../types/assets.types";
import { useTranslation } from "react-i18next";

export default function LocationInformation({ asset }: { asset: AssetsType }) {
  const { t, i18n } = useTranslation("assets");
  const currentLang = (i18n.language || "en") as "en" | "ar";
  return (
    <BaseCard
      titleProps={{
        display: "flex",
        alignItems: "center",
        gap: "2",
      }}
      title={
        <>
          <LuMapPin /> {t("details.location_information")}
        </>
      }>
      <VStack alignItems="stretch" gap="4" pt="4">
        <VStack alignItems="stretch">
          <Text fontSize="xs" fontWeight="bold" color="gray.500">
            {t("details.company")}
          </Text>
          <HStack bg="gray.50" p="3" rounded="md" color="gray.800">
            <LuBuilding2 />{" "}
            <Text fontWeight="medium" fontSize="sm">
              {asset?.site?.company?.name || "- - -"}
            </Text>
          </HStack>
        </VStack>
        <VStack alignItems="stretch">
          <Text fontSize="xs" fontWeight="bold" color="gray.500">
            {t("details.site")}
          </Text>
          <HStack bg="gray.50" p="3" rounded="md" color="gray.800">
            <LuBuilding2 />{" "}
            <Text fontWeight="medium" fontSize="sm">
              {asset?.site?.name?.[currentLang] ||
                asset?.site?.name?.en ||
                "- - -"}
            </Text>
          </HStack>
        </VStack>
        <VStack alignItems="stretch">
          <Text fontSize="xs" fontWeight="bold" color="gray.500">
            {t("details.specific_location") || "- - -"}
          </Text>
          <HStack bg="blue.50" p="3" rounded="md" color="gray.800">
            <Icon color="blue.500">
              <LuMapPin />{" "}
            </Icon>
            <Text fontWeight="medium" fontSize="sm">
              {asset?.location_details || "- - -"}
            </Text>
          </HStack>
        </VStack>
      </VStack>
    </BaseCard>
  );
}
