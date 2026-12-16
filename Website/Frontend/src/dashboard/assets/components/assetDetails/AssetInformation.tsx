import BaseCard from "@/core/components/ui/cards/BaseCard";
import { GridItem, SimpleGrid, Text, VStack } from "@chakra-ui/react";
import { LuPackage } from "react-icons/lu";
import type { AssetsType } from "../../types/assets.types";
import { useTranslation } from "react-i18next";

export default function AssetInformation({ asset }: { asset: AssetsType }) {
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
          <LuPackage /> {t("details.asset_information")}
        </>
      }>
      <VStack alignItems="stretch" gap="4" pt="4">
        <SimpleGrid columns={2} gap="4">
          <GridItem>
            <Text fontSize="xs" color="gray.500" fontWeight="bold">
              {t("details.category")}
            </Text>
            <Text>
              {asset?.category_hierarchy?.category?.name?.[currentLang] ||
                asset?.category_hierarchy?.category?.name?.en ||
                " - - -"}
            </Text>
          </GridItem>
          <GridItem>
            <Text fontSize="xs" color="gray.500" fontWeight="bold">
              {t("details.subcategory")}
            </Text>
            <Text>
              {asset?.category_hierarchy?.sub_category?.name?.[currentLang] ||
                asset?.category_hierarchy?.sub_category?.name?.en ||
                " - - -"}
            </Text>
          </GridItem>
          <GridItem>
            <Text fontSize="xs" color="gray.500" fontWeight="bold">
              {t("details.type")}
            </Text>
            <Text>
              {asset?.category_hierarchy?.type?.name?.[currentLang] ||
                asset?.category_hierarchy?.type?.name?.en ||
                " - - -"}
            </Text>
          </GridItem>
          <GridItem>
            <Text fontSize="xs" color="gray.500" fontWeight="bold">
              {t("details.serial_number")}
            </Text>
            <Text>{asset?.serial_number || " - - -"}</Text>
          </GridItem>
        </SimpleGrid>
        <hr />
        <SimpleGrid columns={2} gap="4">
          <GridItem>
            <Text fontSize="xs" color="gray.500" fontWeight="bold">
              {t("details.manufacturer")}
            </Text>
            <Text>{asset?.manufacturer || " - - -"}</Text>
          </GridItem>
          <GridItem>
            <Text fontSize="xs" color="gray.500" fontWeight="bold">
              {t("details.model")}
            </Text>
            <Text>{asset?.model || "- - -"}</Text>
          </GridItem>
        </SimpleGrid>
        {asset?.notes && (
          <>
            <hr />
            <VStack align="stretch" gap={1}>
              <Text fontSize="xs" color="gray.500" fontWeight="bold">
                {t("modals.form.notes")}
              </Text>
              <Text whiteSpace="pre-wrap">{asset.notes}</Text>
            </VStack>
          </>
        )}
      </VStack>
    </BaseCard>
  );
}
