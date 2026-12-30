import BaseCard from "@/core/components/ui/cards/BaseCard";
import { HStack, Icon, Text, VStack } from "@chakra-ui/react";
import { LuBuilding } from "react-icons/lu";
import { useTranslation } from "react-i18next";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { useGetOpenPPM } from "../../hooks/ppmsQueries";
import { useParams } from "react-router";

export default function AssetInformation() {
  const { t, i18n } = useTranslation("ppms");
  const lang = i18n.language as "en" | "ar";
  const { id } = useParams();

  const { data: ppmData, isLoading: isLoadingPPM } = useGetOpenPPM(Number(id));
  const ppmDetails = ppmData?.data.data;

  const asset = ppmDetails?.asset;

  return (
    <BaseCard title={t("view.asset_information")} rounded={"xl"}>
      {isLoadingPPM ? (
        <BaseLoader />
      ) : (
        <VStack gap={4} pt={4}>
          <VStack
            alignItems={"start"}
            w={"full"}
            gap={0}
            borderBottom={"1.5px solid #E5E7EB"}
            pb={4}
          >
            <Text fontSize={"xs"} color={"gray.500"} fontWeight={"semibold"}>
              {t("view.asset_name")}
            </Text>
            <Text fontWeight={"medium"}>{asset?.name?.[lang]}</Text>
          </VStack>
          <VStack
            alignItems={"start"}
            w={"full"}
            gap={0}
            borderBottom={"1px solid #E5E7EB"}
            pb={4}
          >
            <Text fontSize={"xs"} color={"gray.500"} fontWeight={"semibold"}>
              {t("view.serial_number")}
            </Text>
            <Text fontSize={"sm"}>{asset?.serial_number || "- - -"}</Text>
          </VStack>
          <VStack alignItems={"start"} w={"full"} gap={0}>
            <Text fontSize={"xs"} color={"gray.500"} fontWeight={"semibold"}>
              {t("view.site_location")}
            </Text>
            <HStack fontSize={"sm"} gap={1}>
              <Icon as={LuBuilding} color={"gray.500"} />{" "}
              {asset?.location_details || "- - -"}
            </HStack>
          </VStack>
        </VStack>
      )}
    </BaseCard>
  );
}
