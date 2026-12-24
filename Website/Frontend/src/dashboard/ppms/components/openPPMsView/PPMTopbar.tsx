import { HStack, Text, VStack, Badge, SkeletonText } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { ppmFrequency, ppmStatus } from "../../utils/ppms.constants";
import { useGetOpenPPM } from "../../hooks/ppmsQueries";
import { useParams } from "react-router";
import { useEnumOptions } from "@/core/hooks/useEnumLabels";

export default function PPMTopbar() {
  const { i18n } = useTranslation();
  const statuses = useEnumOptions(ppmStatus);
  const frequencies = useEnumOptions(ppmFrequency);
  const lang = i18n.language as "en" | "ar";
  const { id } = useParams();

  const { data: ppmData, isLoading: isLoadingPPM } = useGetOpenPPM(Number(id));
  const ppmDetails = ppmData?.data.data;
  return isLoadingPPM ? (
    <SkeletonText noOfLines={3} gap="1" w="200px" my={2} />
  ) : (
    <VStack w={"full"} alignItems={{ base: "end", xl: "start" }} py={4} gap={1}>
      <HStack
        justify={"space-between"}
        w={"full"}
        alignItems={"start"}
        flexDirection={{ base: "column", xl: "row" }}
      >
        <HStack gap={3} alignItems={{ base: "start", xl: "center" }}>
          <Text fontSize={"2xl"} fontWeight={"medium"}>
            PPM-{ppmDetails?.wo_number}
          </Text>
          <Badge
            px={2}
            colorPalette={
              statuses.find((s) => s.value === ppmDetails?.status)?.color ||
              "gray"
            }
          >
            {statuses.find((s) => s.value === ppmDetails?.status)?.status ||
              "N/A"}
          </Badge>
          <Badge
            px={2}
            colorPalette={
              frequencies.find(
                (f) => f.value === ppmDetails?.ppm_plan?.frequency,
              )?.color || "gray"
            }
          >
            {frequencies.find(
              (f) => f.value === ppmDetails?.ppm_plan?.frequency,
            )?.label || "N/A"}
          </Badge>
        </HStack>

        {/* <Button
          variant="solid"
          bg="green.600"
          size="sm"
          alignItems="center"
          disabled={!isAllRequiredCompleted}
        >
          <Icon as={LuSend} />
          <Text>{t("view.complete_ppm")}</Text>
        </Button> */}
      </HStack>
      <Text fontSize={"lg"} fontWeight={"medium"}>
        {ppmDetails?.ppm_plan?.name[lang]}
      </Text>
      <Text fontSize={"sm"} color={"gray.500"}>
        {ppmDetails?.asset?.name[lang]}
      </Text>
    </VStack>
  );
}
