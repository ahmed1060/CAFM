import BaseCard from "@/core/components/ui/cards/BaseCard";
import { Box, Card, HStack, Icon, Text, VStack } from "@chakra-ui/react";
import { LuUser, LuCalendar, LuClock } from "react-icons/lu";
import { useTranslation } from "react-i18next";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { ppmStatus } from "../../utils/ppms.constants";
import { useGetOpenPPM } from "../../hooks/ppmsQueries";
import { useParams } from "react-router";
import moment from "moment";
import { lastDueDay } from "../../utils/dueDays";

export default function ScheduleInformation() {
  const { t } = useTranslation("ppms");
  const { id } = useParams();

  const { data: ppmData, isLoading: isLoadingPPM } = useGetOpenPPM(Number(id));
  const ppmDetails = ppmData?.data.data;

  const schedule = ppmDetails?.schedule;
  const assigned_to_user = ppmDetails?.assigned_to_user;
  const ppmIsOverdue = ppmStatus.find(
    (status) => status.value === ppmDetails?.status,
  );

  return (
    <Box spaceY={4}>
      <BaseCard title={t("view.schedule_information")} rounded={"xl"}>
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
                {t("view.open_date")}
              </Text>
              <HStack fontSize={"sm"} gap={1}>
                <Icon as={LuCalendar} color={"gray.500"} />{" "}
                {moment(schedule?.opened_date).format("YYYY-MM-DD , h:mm A") ||
                  " - - - "}
              </HStack>{" "}
            </VStack>
            <VStack
              alignItems="start"
              w="full"
              gap={0}
              borderBottom="1px solid #E5E7EB"
              pb={4}
            >
              <Text fontSize="xs" color="gray.500" fontWeight="semibold">
                {t("view.due_by_date")}
              </Text>
              <VStack gap={1} color={`${ppmIsOverdue?.color}.500`}>
                <HStack fontSize={"md"} fontWeight={"semibold"}>
                  <Icon as={LuClock} />{" "}
                  {lastDueDay(schedule?.due_by_date, "YYYY-MM-DD")}
                </HStack>
                {ppmDetails?.is_overdue && (
                  <Card.Root
                    w="full"
                    size="sm"
                    bg="red.100"
                    border="1px solid"
                    borderColor="red.300"
                    color="red.500"
                  >
                    <Card.Body p={2}>
                      <Text fontSize="xs">
                        {t("view.this_ppm_is_overdue")}
                      </Text>
                      {schedule?.is_assignment_expired && !assigned_to_user && (
                        <Text fontSize="xs">{t("view.late_assign_locked")}</Text>
                      )}
                    </Card.Body>
                  </Card.Root>
                )}
              </VStack>
            </VStack>
            <VStack alignItems="start" w="full" gap={0}>
              <Text fontSize="xs" color="gray.500" fontWeight="semibold">
                {t("view.assigned_to")}
              </Text>
              <HStack fontSize="sm" gap={1} textTransform="capitalize">
                <Icon as={LuUser} color="gray.500" />{" "}
                {assigned_to_user?.full_name || ` - - - `}
              </HStack>
            </VStack>
          </VStack>
        )}
      </BaseCard>

      {/* description card */}
      <BaseCard title={t("view.description")} rounded="xl">
        {isLoadingPPM ? (
          <BaseLoader />
        ) : (
          <Text fontSize="sm" color="gray.800">
            {ppmDetails?.description || t("view.no_description")}
          </Text>
        )}
      </BaseCard>
    </Box>
  );
}
