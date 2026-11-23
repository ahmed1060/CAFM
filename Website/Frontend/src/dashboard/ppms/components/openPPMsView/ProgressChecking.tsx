import BaseCard from "@/core/components/ui/cards/BaseCard";
import { HStack, Icon, Progress, Text, VStack } from "@chakra-ui/react";
import { LuInfo } from "react-icons/lu";
import { progressChangeValues } from "../../utils/ppms.constants";
import { useTranslation } from "react-i18next";
import { useGetOpenPPM } from "../../hooks/ppmsQueries";
import { useParams } from "react-router";

export default function ProgressChecking() {
  const { t } = useTranslation("ppms");
  const getProgressColor = (progress: number) => {
    const match = progressChangeValues.find((item) => progress >= item.value);
    return match?.color || "gray";
  };
  const { id } = useParams();
  const { data: ppmData } = useGetOpenPPM(Number(id));
  const ppmDetails = ppmData?.data.data;
  const checklist_progress = ppmDetails?.checklist_progress;

  const total_items = checklist_progress?.total_items || 0;
  const completed_items = checklist_progress?.completed_items || 0;
  const required_items = checklist_progress?.required_items || 0;
  const required_completed = checklist_progress?.required_completed || 0;
  const progress = Math.round((completed_items / total_items) * 100) || 0;

  const color = getProgressColor(progress);
  return (
    <BaseCard w="full" rounded={"xl"}>
      <VStack w="full" alignItems={"start"} gap={0}>
        <Text fontSize={"sm"} color={"gray.600"} fontWeight={"medium"}>
          {t("view.checklist_progress")}
        </Text>
        <HStack
          w="full"
          justifyContent={"space-between"}
          fontSize={"2xl"}
          fontWeight={"bold"}
        >
          <Text>
            {t("view.items_completed", {
              count: completed_items || 0,
              total: total_items || 0,
            })}
          </Text>
          <Text fontSize={"3xl"} color={`${color}.600`}>
            {progress || 0}%
          </Text>
        </HStack>
        <Text fontSize={"sm"} pb={2} color={"gray.600"}>
          {t("view.required_items", {
            count: required_completed || 0,
            total: required_items || 0,
          })}
        </Text>
        <Progress.Root w="full" rounded={"full"} value={progress}>
          <Progress.Track rounded={"full"} height={"12px"} bg={"gray.200"}>
            <Progress.Range rounded={"full"} bg={`${color}.600`} />
          </Progress.Track>
          {required_completed !== required_items && (
            <Progress.Label mt="2" fontWeight={"normal"} color={"red.600"}>
              <Icon as={LuInfo} />{" "}
              {t("view.all_required_items_must_be_completed")}
            </Progress.Label>
          )}
        </Progress.Root>
      </VStack>
    </BaseCard>
  );
}
